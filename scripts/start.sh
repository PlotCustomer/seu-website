#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

if [ ! -f .env ]; then
    cp .env.example .env
fi

if [ -z "${APP_KEY:-}" ] && ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force --no-interaction
fi

attempt=1
until php artisan migrate --force --seed --no-interaction; do
    if [ "$attempt" -ge 20 ]; then
        echo "Database migration failed after ${attempt} attempts." >&2
        exit 1
    fi
    echo "Waiting for database (attempt ${attempt})..." >&2
    attempt=$((attempt + 1))
    sleep 2
done

HOST="${HOST:-0.0.0.0}"
PORT="${PORT:-3000}"

exec php artisan serve --host="$HOST" --port="$PORT" --no-reload
