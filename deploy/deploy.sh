#!/usr/bin/env bash
# Deploy the latest code from GitHub to the live 800byPD site.
# Run on the server as root:  /var/www/800bypd/deploy/deploy.sh
# It never seeds or resets the database: it only runs new migrations.
set -euo pipefail

APP_DIR=/var/www/800bypd
APP_USER=bypd
BRANCH=main

cd "$APP_DIR"
as_app() { sudo -u "$APP_USER" -H bash -c "cd $APP_DIR && $*"; }

echo "==> Fetching $BRANCH"
as_app "git fetch --quiet origin $BRANCH && git reset --hard --quiet origin/$BRANCH"
git -C "$APP_DIR" log -1 --oneline

echo "==> Installing PHP dependencies"
as_app "/usr/local/bin/composer install --no-dev --optimize-autoloader --no-interaction --no-progress --quiet"

echo "==> Database migrations"
as_app "php artisan migrate --force"

echo "==> Rebuilding caches"
as_app "php artisan storage:link >/dev/null 2>&1 || true"
as_app "mkdir -p storage/framework/{views,sessions,cache/data} storage/logs && php artisan optimize:clear >/dev/null && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache"

echo "==> Reloading PHP (clears OPcache)"
systemctl reload php-fpm

echo "==> Done"
