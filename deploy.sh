#!/usr/bin/env bash
#
# Pull-based deployment for Fasilitas Kota.
# Run this on the server from the project root (or set APP_DIR).
#
#   ./deploy.sh
#
# Optional overrides:
#   APP_DIR=/var/www/fasilitas-kota PHP_BIN=php8.4 ./deploy.sh

set -euo pipefail

APP_DIR="${APP_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"

cd "$APP_DIR"

if [ ! -f .env ]; then
    echo "ERROR: .env not found. Copy .env.production.example to .env and configure it first." >&2
    exit 1
fi

echo "==> Enabling maintenance mode"
"$PHP_BIN" artisan down --retry=60 || true

restore() {
    echo "==> Bringing the application back up"
    "$PHP_BIN" artisan up || true
}
trap restore EXIT

echo "==> Pulling latest code"
git pull --ff-only

echo "==> Installing production dependencies"
"$COMPOSER_BIN" install --no-dev --no-interaction --prefer-dist --optimize-autoloader

echo "==> Running database migrations"
"$PHP_BIN" artisan migrate --force

echo "==> Linking the public storage directory"
"$PHP_BIN" artisan storage:link || true

echo "==> Rebuilding caches"
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan optimize

echo "==> Restarting queue workers"
"$PHP_BIN" artisan queue:restart || true

echo "Deployment finished successfully."
