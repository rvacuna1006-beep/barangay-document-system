#!/bin/sh
set -e

PORT="${PORT:-10000}"

# Apache must listen on the port Render provides.
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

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
