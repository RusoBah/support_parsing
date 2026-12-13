#!/usr/bin/env bash
set -euo pipefail
umask 027
cd "$HOME/support.rusbahyd.beget.tech"
root=$PWD
php_bin=${PHP_BIN:-php8.5}
"$php_bin" -r 'exit(PHP_VERSION_ID >= 80500 && PHP_VERSION_ID < 80600 && extension_loaded("pdo_mysql") ? 0 : 1);'
test -d public_html
test ! -L public_html
mkdir -p releases shared
if [[ ${1:-} == init ]]; then
  umask 077
  if [[ ! -e shared/.env ]]; then
    read -rp 'MySQL host [localhost]: ' host
    read -rsp 'MySQL password: ' pass
    echo
    [[ -n $pass && $pass != *"'"* && $pass != *'\'* ]] || exit 1
    key=$("$php_bin" -r 'echo base64_encode(random_bytes(32));')
    cat > shared/.env <<ENV
APP_ENV=production
APP_NAME=SupportParsing
APP_DEBUG=false
APP_URL=https://support.rusbahyd.beget.tech
APP_KEY=base64:$key
DB_CONNECTION=mysql
DB_HOST=${host:-localhost}
DB_DATABASE=rusbahyd_support
DB_USERNAME=rusbahyd_support
DB_PASSWORD='$pass'
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
LOG_CHANNEL=daily
MAIL_MAILER=log
ENV
  fi
  exit 0
fi
test -s shared/.env
[[ $1 =~ ^[0-9]+-[0-9]+$ ]]
dir="$root/releases/$1"
mkdir "$dir"
tar -xzf - -C "$dir"
cd "$dir/backend"
ln -s "$root/shared/.env" .env
mkdir -p "$root/shared/storage"
cp -rn storage/. "$root/shared/storage/"
mv storage storage-template
ln -s "$root/shared/storage" storage
"$php_bin" artisan package:discover
"$php_bin" artisan migrate --force
cd "$root"
if [[ ! -e shared/original ]]; then
  mkdir shared/original
  for f in index.php index.html .htaccess; do
    if [[ -f public_html/$f ]]; then cp "public_html/$f" shared/original/; fi
  done
fi
cp -R "$dir/dist/." public_html/
cp "$dir/beget.htaccess" public_html/.htaccess
ln -s "$dir/backend" "next-$1"
mv -Tf "next-$1" current
cp "$dir/index.php" public_html/index.php
