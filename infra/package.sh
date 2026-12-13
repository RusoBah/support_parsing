#!/usr/bin/env bash
set -euo pipefail
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT
git archive HEAD backend | tar -x -C "$stage"
docker build -t support-release infra
docker run --rm --user "$(id -u):$(id -g)" -v "$stage/backend:/app" support-release composer install --no-dev --no-interaction --no-scripts --optimize-autoloader
cp -r frontend/dist infra/beget.htaccess "$stage/"
sed 's|/\.\./|/../current/|g' backend/public/index.php > "$stage/index.php"
test ! -f "$stage/backend/.env"
tar -czf release.tar.gz -C "$stage" .
