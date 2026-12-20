#!/usr/bin/env bash
# Run without a Docker daemon, root privileges or real credentials.
set -euo pipefail
for script in scripts/*.sh; do bash -n "$script"; done
dir=$(mktemp -d)
trap 'rm -rf "$dir"' EXIT
sed -e "s|^cd /opt/printlab-vps|cd $dir|" -e 's|/run/lock/printlab-vps.lock|test.lock|' \
    scripts/release-production.sh > "$dir/remote"
cd "$dir"
export PATH="$dir:$PATH"
cat > docker <<'MOCK'
#!/usr/bin/env bash
echo "$*" >> commands
if [[ $1 == login ]]; then cat >/dev/null; fi
if [[ "$*" == *" ps --services "* ]]; then printf 'app\nnginx\nqueue\n'; fi
MOCK
printf '%s\n' '#!/usr/bin/env bash' 'echo "${STATUS:-200}"' > curl
chmod +x docker curl
printf '%s\n' HTTP_PORT=127.0.0.1:8082 APP_URL=https://printlab.uz > .env
touch .first-catalog
run() { printf '%s\n' "$1" 'deployer' 'private-value' | bash remote; }
if run latest; then exit 1; fi
[[ ! -e commands ]]
first=$(printf '%040d' 1)
second=$(printf '%040d' 2)
run "$first"
grep -Fq "app:$first" .deploy.env
if STATUS=500 run "$second"; then exit 1; fi
grep -Fq "nginx:$first" .deploy.env
grep -Fq -- '--env-file .deploy.env -f compose.yml up' commands
run "$second"
grep -Fq "nginx:$second" .deploy.env
grep -Fq "app:$first" .deploy.env.previous
[[ $(grep -c 'db:seed' commands) == 1 ]]
if grep -Eq 'private-value|telegram:webhook:set|system prune|down -v' commands; then exit 1; fi
