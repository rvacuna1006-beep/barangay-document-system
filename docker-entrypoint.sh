#!/bin/sh
set -e

PORT="${PORT:-10000}"

# Configure Apache to listen on Render's port
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Run database migrations (safe to re-run)
php artisan migrate --force || true

exec "$@"
