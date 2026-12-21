#!/usr/bin/env bash
# One-time Ubuntu setup. Called by connect-vps.sh with a generated PUBLIC key.
set -euo pipefail
[[ $EUID == 0 ]]
base=/opt/printlab-vps
front=/etc/caddy/Caddyfile.printlab
unit=/etc/systemd/system/caddy.service.d/80-printlab.conf
entry=/usr/local/sbin/printlab-release
user=printlab-deploy
fail() { echo "PrintLab: $*" >&2; exit 1; }
exec 9>/run/lock/printlab-vps.lock
flock -w 60 9
systemctl is-active --quiet caddy || fail 'Caddy is not running'
[[ -r /etc/caddy/Caddyfile ]] || fail 'Expected Watch Ticket Caddyfile'
ssh-keygen -lf id.pub >/dev/null
[[ $(wc -l < id.pub) == 1 ]] && grep -Eq '^ssh-ed25519 [a-zA-Z0-9+/=]+ printlab-actions$' id.pub || fail 'Unexpected public key'
for path in "$base" "$front" "$unit"; do [[ ! -L $path ]] || fail "Unexpected symlink $path"; done
if [[ -e $base ]]; then
    [[ $(stat -c %u "$base") == 0 && ( -f $base/.actions || -f $base/.installed ) ]] || fail "$base already occupied"
else
    [[ -z $(ss -H -lnt 'sport = :8082') ]] || fail 'Port 8082 is occupied'
fi

if id "$user" >/dev/null 2>&1 && [[ ! -f "$base/.deploy-user" ]]; then
    fail "Existing account $user"
fi
if ! docker compose version >/dev/null 2>&1; then
    apt-get update
    if dpkg-query -W docker-ce-cli >/dev/null 2>&1; then
        apt-get install --no-remove -y docker-compose-plugin
    else
        apt-get install --no-remove -y docker.io docker-compose-v2
    fi
fi
docker info >/dev/null 2>&1 || systemctl start docker
if [[ ! -e $base ]]; then
    others=$(docker ps -aq --filter label=com.docker.compose.project=printlab_vps)
    [[ -z $others ]] || fail 'Compose project printlab_vps is already in use'
    install -d -m 700 "$base"
    touch "$base/.actions"
fi
umask 077
if [[ ! -e $base/.env ]]; then
    [[ ! -e $base/mysql-data && ! -e $base/.installed && ! -e $base/.deploy.env ]] || fail 'Missing .env for existing database'
    cat > "$base/.env.new" <<ENV
APP_NAME=PrintLab
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:$(openssl rand -base64 32)
APP_URL=https://printlab.uz
APP_LOCALE=ru
APP_FALLBACK_LOCALE=ru
LOG_CHANNEL=stderr
LOG_LEVEL=warning
REDESIGN_V2_ENABLED=true
CONSTRUCTOR_V2_ENABLED=true
AI_IMAGE_DRIVER=openai
DB_CONNECTION=mysql
DB_DATABASE=printlab
DB_USERNAME=printlab
DB_PASSWORD=$(openssl rand -hex 24)
MYSQL_ROOT_PASSWORD=$(openssl rand -hex 32)
SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
SESSION_COOKIE=printlab_session
CACHE_STORE=file
QUEUE_CONNECTION=database
TELEGRAM_AUTH_DRIVER=http
TELEGRAM_MINI_APP_ENABLED=false
TELEGRAM_MINI_APP_DEV_MODE=false
TELEGRAM_BOT_USERNAME=PrintLabUzBot
TELEGRAM_BOT_TOKEN=
TELEGRAM_WEBHOOK_SECRET=$(openssl rand -hex 32)
HTTP_PORT=127.0.0.1:8082
ENV
    touch "$base/.first-catalog"
    mv "$base/.env.new" "$base/.env"
fi
grep -Fxq 'HTTP_PORT=127.0.0.1:8082' "$base/.env" || fail 'Unexpected PrintLab port'
grep -Fxq 'APP_URL=https://printlab.uz' "$base/.env" || fail 'Unexpected PrintLab URL'
install -m 600 docker-compose.prod.yml "$base/compose.yml"
install -m 700 release-production.sh "$entry"

# Keep the Watch Ticket Caddyfile independent of PrintLab across future WT releases.
# www.printlab.uz has a DNS record too, so it gets a certificate and a permanent redirect.
cat > "$base/front.next" <<'CADDY'
# Managed by PrintLab
import /etc/caddy/Caddyfile

printlab.uz {
    encode zstd gzip
    reverse_proxy 127.0.0.1:8082 {
        header_up -X-Forwarded-Port
    }
}

www.printlab.uz {
    redir https://printlab.uz{uri} permanent
}
CADDY
if [[ ! -e $unit && ! -e $front ]]; then
    grep -Fq 'printlab.uz' /etc/caddy/Caddyfile && fail 'Existing PrintLab route'
    systemctl cat caddy.service > "$base/original-unit.txt"
    for op in ExecStart ExecReload; do
        line=$(grep "^$op=" "$base/original-unit.txt" || true)
        [[ $line == "$op=/usr/bin/caddy "* && $line == *"--config /etc/caddy/Caddyfile"* && $line != *$'\n'* && $line != *\\ ]] ||
            fail "Custom Caddy unit, check $op"
    done
    cp "$base/front.next" "$base/new-front"
    {
        printf '%s\n' '# Managed by PrintLab' '[Service]' 'ExecStart=' 'ExecReload='
        sed -nE '/^Exec(Start|Reload)=/s@/etc/caddy/Caddyfile@/etc/caddy/Caddyfile.printlab@p' "$base/original-unit.txt"
    } > "$base/new-unit"
    install -m 644 "$base/new-front" "$front"
    if ! (cd / && runuser -u caddy -- caddy validate --config "$front" --adapter caddyfile); then
        rm -f "$front"; fail 'Invalid Caddy configuration'
    fi
    install -D -m 644 "$base/new-unit" "$unit"
    if ! systemctl daemon-reload || ! systemctl reload caddy; then
        rm -f "$unit" "$front"
        systemctl daemon-reload
        systemctl reload caddy
        fail 'Caddy reload failed, original configuration restored'
    fi
else
    cmp -s "$base/new-unit" "$unit" && cmp -s "$base/new-front" "$front" || fail 'Unexpected Caddy override'
    # Upgrade a front file this script wrote earlier, keeping the old one on any failure.
    if ! cmp -s "$base/front.next" "$front"; then
        cp "$front" "$base/front.previous"
        install -m 644 "$base/front.next" "$front"
        if ! (cd / && runuser -u caddy -- caddy validate --config "$front" --adapter caddyfile) ||
            ! systemctl reload caddy; then
            install -m 644 "$base/front.previous" "$front"
            systemctl reload caddy
            fail 'Caddy update failed, previous PrintLab route restored'
        fi
        cp "$base/front.next" "$base/new-front"
    fi
fi

# The key cannot request a shell, an arbitrary sudo command or the Docker socket.
if ! id "$user" >/dev/null 2>&1; then
    useradd --create-home --shell /bin/bash "$user"
    touch "$base/.deploy-user"
fi
[[ -e $base/.deploy-user ]] || fail "Existing account $user"
home=$(getent passwd "$user" | cut -d: -f6)
[[ $home == "/home/$user" ]]
printf '%s ALL=(root) NOPASSWD: %s ""\n' "$user" "$entry" > "$base/sudoers"
visudo -cf "$base/sudoers"
install -m 440 "$base/sudoers" /etc/sudoers.d/printlab-release
install -d -o root -g root -m 755 "$home" "$home/.ssh"
printf 'restrict,command="sudo -n %s" %s\n' "$entry" "$(cat id.pub)" > "$base/authorized_keys"
install -m 644 "$base/authorized_keys" "$home/.ssh/authorized_keys"
touch "$base/.actions"
echo "PrintLab ready for GitHub Actions."
