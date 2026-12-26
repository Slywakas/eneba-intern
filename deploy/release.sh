#!/usr/bin/env bash
# Runs on the server: installs the uploaded release and switches the site to it.
set -euo pipefail
data=/srv/raktas/shared
release=/srv/raktas/releases/$(date +%Y%m%d%H%M%S)

mkdir -p "$release"
tar -xzf "$1" -C "$release"
rm -rf "$release/backend/storage"
ln -s "$data/storage" "$release/backend/storage"
ln -s "$data/.env" "$release/backend/.env"
chown -R www-data:www-data "$release"

cd "$release/backend"
as_app() { sudo -u www-data HOME=/tmp "$@"; }
as_app composer install --no-dev --no-interaction --no-progress --optimize-autoloader

# The demo catalogue is added only once, so accounts and orders are never overwritten.
seed=
if [ ! -f "$data/database/database.sqlite" ]; then
    as_app touch "$data/database/database.sqlite"
    seed=--seed
fi
if ! as_app php artisan migrate --force $seed; then
    # Do not leave a half-filled database behind on the first release.
    if [ -n "$seed" ]; then rm -f "$data"/database/database.sqlite*; fi
    exit 1
fi
as_app php artisan config:cache
as_app php artisan route:cache

ln -sfn "$release" /srv/raktas/current.new
mv -T /srv/raktas/current.new /srv/raktas/current
systemctl reload php8.3-fpm

# Keep the three newest releases.
ls -1d /srv/raktas/releases/* | head -n -3 | xargs -r rm -rf
rm -f "$1"
