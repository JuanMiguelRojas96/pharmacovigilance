#!/bin/sh
set -e

# Only the main "app" container prepares the application; the queue worker
# reuses the same image and skips straight to its command.
if [ "${APP_BOOTSTRAP:-false}" = "true" ]; then
  [ -f .env ] || cp .env.example .env
  [ -d vendor ] || composer install --no-interaction --prefer-dist
  grep -q '^APP_KEY=base64' .env || php artisan key:generate --force
  php artisan migrate --force
fi

exec "$@"
