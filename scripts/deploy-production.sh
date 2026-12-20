#!/usr/bin/env bash
# GitHub runner. The server key can only invoke the fixed PrintLab release command.
set -euo pipefail
for key in PRINTLAB_VPS_HOST PRINTLAB_VPS_KEY PRINTLAB_KNOWN_HOSTS IMAGE_TAG GITHUB_ACTOR GHCR_TOKEN; do
    [[ -n ${!key:-} ]] || { echo "::error::Missing $key. Run the one-time VPS connection setup."; exit 1; }
done
[[ "$IMAGE_TAG" =~ ^[0-9a-f]{40}$ && "$PRINTLAB_VPS_HOST" =~ ^[a-zA-Z0-9][a-zA-Z0-9.-]*$ ]]
umask 077
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
printf '%s\n' "$PRINTLAB_VPS_KEY" > "$tmp/key"
printf '%s\n' "$PRINTLAB_KNOWN_HOSTS" > "$tmp/known_hosts"
unset PRINTLAB_VPS_KEY

# No credentials in ssh command arguments or shell tracing.
printf '%s\n' "$IMAGE_TAG" "$GITHUB_ACTOR" "$GHCR_TOKEN" |
    ssh -T -i "$tmp/key" -o IdentitiesOnly=yes -o BatchMode=yes \
        -o StrictHostKeyChecking=yes -o "UserKnownHostsFile=$tmp/known_hosts" \
        -o ConnectionAttempts=3 -o ConnectTimeout=20 -o ServerAliveInterval=30 \
        "printlab-deploy@$PRINTLAB_VPS_HOST" release
curl --fail --silent --show-error --retry 5 --retry-all-errors --max-time 12 \
    --output /dev/null --write-out '%{http_code}' https://printlab.uz/up | grep -qx 200
echo "Deployed $IMAGE_TAG, https://printlab.uz/up returned 200" >> "$GITHUB_STEP_SUMMARY"
