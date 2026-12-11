#!/bin/sh
set -e

PORT="${PORT:-10000}"

# Apache must listen on the port Render provides.
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Prepare the storage tree. storage/app may be a mounted Render disk, so this
# runs at start-up (not only at build) and takes ownership after the mount.
mkdir -p \
  storage/app/public \
  storage/app/backups \
  storage/framework/cache/data \
  storage/framework/sessions \
  storage/framework/views \
  storage/logs \
  bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Expose public files (uploads) through public/storage.
php artisan storage:link --force >/dev/null 2>&1 || true

# Run the Laravel scheduler in the background on the service that owns the
# storage disk. Render cron jobs cannot attach a disk, so the web service does it.
if [ "${RUN_SCHEDULER:-false}" = "true" ]; then
  echo "Starting Laravel scheduler." >&2
  (
    while true; do
      php artisan schedule:work --no-interaction >&2
      echo "Scheduler exited; restarting in 5 seconds." >&2
      sleep 5
    done
  ) &
fi

# Run migrations only for the service that owns them (the web service).
# Retry while the database is still starting, then fail the deploy.
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
  attempt=0
  until php artisan migrate --force; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 10 ]; then
      echo "Migrations failed after ${attempt} attempts." >&2
      exit 1
    fi
    echo "Database not ready; retrying in 5s (attempt ${attempt})." >&2
    sleep 5
  done
fi

exec "$@"
