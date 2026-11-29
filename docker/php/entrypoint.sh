#!/bin/sh
set -e

READY_FLAG=/tmp/app-ready

# Only the main "app" container prepares the application; the queue worker
# reuses the same image and waits (healthcheck) until it is ready.
if [ "${APP_BOOTSTRAP:-false}" = "true" ]; then
  rm -f "$READY_FLAG"
  [ -f .env ] || cp .env.example .env
  [ -f vendor/autoload.php ] || composer install --no-interaction --prefer-dist
  grep -q '^APP_KEY=base64' .env || php artisan key:generate --force
  php artisan migrate --force
  php artisan db:seed --force   # idempotent: only seeds an empty database
  touch "$READY_FLAG"
fi

exec "$@"
