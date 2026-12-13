#!/usr/bin/env bash
set -euo pipefail
umask 077
mkdir -p ~/.ssh
printf '%s\n' "$DEPLOY_KEY" > ~/.ssh/beget
printf '%s\n' "$KNOWN_HOSTS" > ~/.ssh/known_hosts
trap 'rm -f ~/.ssh/beget' EXIT
[[ $SSH_HOST =~ ^[a-zA-Z0-9.-]+$ && $SSH_USER =~ ^[a-zA-Z0-9_-]+$ ]]
remote=(ssh -i ~/.ssh/beget -o IdentitiesOnly=yes -o BatchMode=yes -o StrictHostKeyChecking=yes "$SSH_USER@$SSH_HOST")
target=support.rusbahyd.beget.tech
url=${BEGET_URL:-http://$target}
url=${url%/}
if [[ $url != "http://$target" && ! $url =~ ^https://[a-zA-Z0-9.-]+$ ]]; then
  echo 'BEGET_URL: укажите HTTPS-адрес без пути' >&2
  exit 1
fi
"${remote[@]}" "cd $target && cat > deploy.sh" < infra/beget.sh
"${remote[@]}" "bash $target/deploy.sh $GITHUB_RUN_ID-$GITHUB_RUN_ATTEMPT" < release.tar.gz
curl -fsS --max-time 20 "$url/api/health" | grep -F '"status":"ok"'
curl -fsS --max-time 20 "$url/sites" | grep -F 'id="app"' >/dev/null
