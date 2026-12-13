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
"${remote[@]}" "cd $target && cat > deploy.sh" < infra/beget.sh
"${remote[@]}" "bash $target/deploy.sh $GITHUB_RUN_ID-$GITHUB_RUN_ATTEMPT" < release.tar.gz
curl -fsS --max-time 20 https://support.rusbahyd.beget.tech/api/health | grep -F '"status":"ok"'
curl -fsS --max-time 20 https://support.rusbahyd.beget.tech/sites | grep -q 'id="app"'
