#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"
export APP_URL="${APP_URL:-http://localhost:${PORT:-3000}}"
export DB_CONNECTION="${DB_CONNECTION:-pgsql}"

if [ -n "${DATABASE_URL:-}" ] && [ -z "${DB_URL:-}" ]; then
    export DB_URL="${DATABASE_URL}"
fi

if [ -z "${APP_KEY:-}" ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
fi

if [ ! -d vendor ]; then
    composer install --no-interaction --prefer-dist
fi

php artisan config:clear >/dev/null 2>&1 || true
php artisan view:clear >/dev/null 2>&1 || true

attempt=0
until php artisan migrate --force; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 30 ]; then
        echo "Database was not reachable after 30 attempts." >&2
        exit 1
    fi
    sleep 1
done

php artisan db:seed --force

exec php artisan serve --host=0.0.0.0 --port="${PORT:-3000}"
