#!/bin/sh
set -e

: "${DB_HOST:=pg}"
: "${DB_PORT:=5432}"
: "${DB_USERNAME:=zenix}"
: "${RUN_MIGRATIONS:=0}"

echo "[entrypoint] waiting for postgres at ${DB_HOST}:${DB_PORT}"
i=0
until pg_isready -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" >/dev/null 2>&1; do
    i=$((i + 1))
    if [ "$i" -ge 60 ]; then
        echo "[entrypoint] postgres not ready after 60 attempts" >&2
        exit 1
    fi
    sleep 2
done
echo "[entrypoint] postgres is ready"

if [ "$RUN_MIGRATIONS" = "1" ]; then
    echo "[entrypoint] running migrations"
    php artisan migrate --force
    echo "[entrypoint] ensuring sms partitions 45 days ahead"
    php artisan sms:create-partitions --ahead=45 || true
fi

if [ "${APP_ENV}" = "production" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

exec "$@"
