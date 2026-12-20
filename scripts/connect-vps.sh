#!/usr/bin/env bash
# One-time pairing, run from a trusted checkout on the administrator's Mac.
set -euo pipefail
cd "$(dirname "$0")/.."
repo=Lanser0614/print-lab
target=${1:?Usage: bash scripts/connect-vps.sh vm-user@VPS_IPV4}
host=${target##*@}
[[ "$target" =~ ^[a-zA-Z0-9_-]+@[0-9.]+$ && "$target" != -* ]] || exit 1
gh auth status --hostname github.com >/dev/null
umask 077
tmp=$(mktemp -d /tmp/printlab.XXXXXXXX)
ssh_opts=(-o StrictHostKeyChecking=yes -o ControlMaster=auto -o "ControlPath=$tmp/ssh" -o ControlPersist=90)
cleanup() {
    if [[ ${remote:-} =~ ^/tmp/printlab-setup\.[[:alnum:]]+$ ]]; then
        ssh "${ssh_opts[@]}" -o BatchMode=yes "$target" "rm -rf -- '$remote'" || true
    fi
    ssh "${ssh_opts[@]}" -O exit "$target" 2>/dev/null || true
    rm -rf "$tmp"
}
trap cleanup EXIT
remote=$(ssh "${ssh_opts[@]}" "$target" 'mktemp -d /tmp/printlab-setup.XXXXXXXXXX')
[[ "$remote" =~ ^/tmp/printlab-setup\.[[:alnum:]]+$ ]]
ssh "${ssh_opts[@]}" "$target" 'cat /etc/ssh/ssh_host_ed25519_key.pub' > "$tmp/host.pub"
ssh-keygen -lf "$tmp/host.pub"
awk -v host="$host" '{print host, $1, $2}' "$tmp/host.pub" > "$tmp/known_hosts"
ssh-keygen -q -t ed25519 -N '' -C printlab-actions -f "$tmp/id"

# Keep existing production rules intact. Limit a new environment to master.
env_api="repos/$repo/environments/production"
envs=$(gh api "repos/$repo/environments" --paginate --jq '.environments[].name')
if ! grep -Fxq production <<< "$envs"; then
    gh api -X PUT "$env_api" --input - --silent <<'JSON'
{"deployment_branch_policy":{"protected_branches":false,"custom_branch_policies":true}}
JSON
    gh api -X POST "$env_api/deployment-branch-policies" -f name=master -f type=branch --silent
fi

scp -q "${ssh_opts[@]}" "$tmp/id.pub" docker-compose.prod.yml scripts/setup-shared-vps.sh \
    scripts/release-production.sh "$target:$remote/"
ssh -t "${ssh_opts[@]}" "$target" "cd '$remote' && sudo bash setup-shared-vps.sh"

secret() { gh secret set "$1" --repo "$repo" --env production; }
printf '%s' "$host" | secret PRINTLAB_VPS_HOST
secret PRINTLAB_KNOWN_HOSTS < "$tmp/known_hosts"
secret PRINTLAB_VPS_KEY < "$tmp/id"
echo 'VPS connected. GitHub Actions will deploy successful master pushes.'
