#!/bin/sh
set -e

if [ ! -f .env ]; then
    cp .env.example .env
fi

if ! grep -q "^APP_KEY=base64" .env; then
    php artisan key:generate --ansi --force
fi

echo "Waiting for database at ${DB_HOST:-db}:${DB_PORT:-3306}..."
until php artisan migrate --force > /dev/null 2>&1; do
    sleep 2
done
echo "Database ready, migrations applied."

php artisan storage:link > /dev/null 2>&1 || true

exec "$@"
