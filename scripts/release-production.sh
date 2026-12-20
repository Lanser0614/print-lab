#!/usr/bin/env bash
# Root-owned forced command. Read three lines, never execute input as shell code.
set -Eeuo pipefail
umask 077
cd /opt/printlab-vps
exec 9>/run/lock/printlab-vps.lock
flock -w 60 9
read -t 30 -r sha
read -t 30 -r actor
read -t 30 -r token
exec </dev/null
[[ $sha =~ ^[a-f0-9]{40}$ && $actor =~ ^[a-zA-Z0-9][a-zA-Z0-9_.-]*(\[bot\])?$ && -n $token ]]
grep -Fxq 'HTTP_PORT=127.0.0.1:8082' .env
grep -Fxq 'APP_URL=https://printlab.uz' .env

export DOCKER_CONFIG
DOCKER_CONFIG=$(mktemp -d)
release=$(mktemp .deploy.env.XXXXXX)
trap 'rm -rf "$DOCKER_CONFIG"; rm -f "$release"' EXIT
printf '%s\n' "$token" | docker login ghcr.io -u "$actor" --password-stdin
unset token
registry=ghcr.io/lanser0614/print-lab
printf 'PRINTLAB_APP_IMAGE=%s/app:%s\nPRINTLAB_NGINX_IMAGE=%s/nginx:%s\n' \
    "$registry" "$sha" "$registry" "$sha" > "$release"

compose() {
    docker compose -p printlab_vps --env-file .env --env-file "$release" -f compose.yml "$@"
}
check() {
    local code
    code=$(curl --silent --show-error --fail --retry 6 --retry-all-errors --retry-delay 3 \
        --max-time 12 --output /dev/null --write-out '%{http_code}' "$@") || return 1
    [[ $code == 200 ]]
}
compose config --quiet
compose pull app nginx
compose up -d --wait --wait-timeout 180 mysql redis
compose run --rm -T --user root --no-deps --entrypoint sh app -ec '
    mkdir -p storage/app/public storage/app/private storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs
    chown www-data:www-data storage storage/app storage/app/public storage/app/private \
        storage/framework storage/framework/cache storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs
    chmod 755 storage/app/public
'
compose run --rm -T --no-deps app php artisan migrate --force
if [[ -f .first-catalog ]]; then
    compose run --rm -T --no-deps app php artisan db:seed --force
    mv .first-catalog .seeded
fi

# Restore the previous container images on failed startup, never reverse database migrations.
restore() {
    trap - ERR
    if [[ -s .deploy.env ]]; then
        echo "Restoring previous PrintLab images" >&2
        docker compose -p printlab_vps --env-file .env --env-file .deploy.env -f compose.yml \
            up -d --no-deps --force-recreate app queue nginx || echo "Recovery failed" >&2
    fi
    exit 1
}
trap restore ERR
compose up -d --no-deps --force-recreate app queue nginx
compose exec -T app php artisan config:cache
compose exec -T app php artisan route:cache
compose exec -T app php artisan view:cache
check -H 'Host: printlab.uz' -H 'X-Forwarded-Proto: https' http://127.0.0.1:8082/ru
check --resolve printlab.uz:443:127.0.0.1 https://printlab.uz/up
for svc in app nginx queue; do
    compose ps --services --status running | grep -Fx "$svc"
done
if grep -q '^TELEGRAM_BOT_TOKEN=.' .env; then
    compose exec -T app php artisan telegram:webhook:set
fi
trap - ERR
if [[ -s .deploy.env ]]; then cp .deploy.env .deploy.env.previous; fi
mv "$release" .deploy.env
echo "PrintLab $sha is healthy."
