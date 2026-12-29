#!/usr/bin/env bash
set -e

PORT_TO_USE="${PORT:-80}"
sed -ri "s/Listen 80/Listen ${PORT_TO_USE}/g" /etc/apache2/ports.conf
sed -ri "s/:80/:${PORT_TO_USE}/g" /etc/apache2/sites-available/*.conf

php artisan config:cache
php artisan route:cache
php artisan migrate --force

exec apache2-foreground
