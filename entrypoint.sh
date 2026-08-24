#!/bin/bash
set -e

APP_DIR="/var/www/html"
cd "$APP_DIR"

if [ ! -f "composer.json" ]; then
    echo "No composer.json found in $APP_DIR, is the repo checked out correctly?"
    exit 1
fi

echo "Running composer install..."
composer install --no-interaction --prefer-dist

echo "Waiting for database..."
until mysqladmin ping -h"$DB_HOST" -u"$DB_USER" -p"$DB_PASSWORD" --skip-ssl --silent; do
    sleep 2
done
echo "Database is ready."

if [ -f "bin/console" ]; then
    php bin/console doctrine:migrations:migrate --no-interaction || true
fi

chown -R www-data:www-data "$APP_DIR"
export -p > /etc/container_env.sh
chmod 644 /etc/container_env.sh

echo "Starting cron..."
cron

exec "$@"
