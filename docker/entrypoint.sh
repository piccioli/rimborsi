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

upload_max_mb="${RIMBORSI_UPLOAD_MAX_MB:-10}"
post_max_mb=$((upload_max_mb + 2))
cat > /usr/local/etc/php/conf.d/rimborsi-uploads.ini <<EOF
upload_max_filesize = ${upload_max_mb}M
post_max_size = ${post_max_mb}M
EOF

exec "$@"
