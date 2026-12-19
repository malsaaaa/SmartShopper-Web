#!/bin/sh
# Starts the demo site: prepares a fresh SQLite database, seeds demo data, then runs Apache.
set -e
cd /var/www/html

# Render tells the container which port to listen on
PORT="${PORT:-10000}"
sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Use SQLite on the container's disk. It is rebuilt on every start, which is fine for a demo.
export DB_CONNECTION=sqlite
export DB_DATABASE=/var/www/html/database/demo.sqlite
rm -f "$DB_DATABASE" && touch "$DB_DATABASE" && chown www-data:www-data "$DB_DATABASE"

# A key is needed to run. Set APP_KEY in the dashboard to keep logins across restarts.
if [ -z "$APP_KEY" ]; then
    export APP_KEY="$(php artisan key:generate --show)"
fi
export APP_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"
export DEMO_MODE="${DEMO_MODE:-true}"
export SESSION_DRIVER=file CACHE_DRIVER=file QUEUE_CONNECTION=sync MAIL_MAILER=log

php artisan package:discover --ansi
php artisan migrate --force
php artisan db:seed --force
chown -R www-data:www-data storage bootstrap/cache database

exec apache2-foreground
