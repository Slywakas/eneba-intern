#!/usr/bin/env bash
# Prepares a fresh Ubuntu 24.04 server. Usage: sudo bash setup-server.sh <host name>
# Safe to run again: existing settings and data are kept.
set -euo pipefail
host=$1
data=/srv/raktas/shared

export DEBIAN_FRONTEND=noninteractive
apt-get update -q
apt-get install -yq caddy composer unzip sqlite3 \
    php8.3-fpm php8.3-cli php8.3-sqlite3 php8.3-mbstring php8.3-xml php8.3-curl php8.3-intl php8.3-bcmath

# The smallest server has 1 GB of memory; swap keeps Composer from running out.
if [ ! -f /swapfile ]; then
    fallocate -l 1G /swapfile
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

# Everything that must survive a new release lives here.
mkdir -p "$data"/storage/{app/private,app/public,logs,framework/{cache/data,sessions,views}} "$data/database" /srv/raktas/releases

if [ ! -f "$data/.env" ]; then
    cat > "$data/.env" <<ENV
APP_NAME="Eneba Marketplace"
APP_ENV=production
APP_KEY=base64:$(openssl rand -base64 32)
APP_DEBUG=false
APP_URL=https://$host
LOG_CHANNEL=daily
LOG_LEVEL=warning
DB_CONNECTION=sqlite
DB_DATABASE=$data/database/database.sqlite
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
MAIL_MAILER=log
ENV
fi
chown -R www-data:www-data "$data"
chmod 640 "$data/.env"

sed "s/^SITE_HOST/$host/" "$(dirname "$0")/Caddyfile" > /etc/caddy/Caddyfile
systemctl enable -q caddy php8.3-fpm
systemctl reload-or-restart caddy
