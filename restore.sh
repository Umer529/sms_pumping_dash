#!/usr/bin/env bash
# Restores a dump over the live database. Destructive, so it demands
# CONFIRM=yes rather than trusting a stray invocation.
set -euo pipefail

BACKUP_DIR="${BACKUP_DIR:-/srv/backups}"

: "${DB_DATABASE:=zenix}"
: "${DB_USERNAME:=zenix}"
: "${DB_HOST:=pg}"
: "${DB_PORT:=5432}"

DUMP="${1:-}"
if [ -z "$DUMP" ]; then
    DUMP="$(ls -1t "${BACKUP_DIR}"/zenix-*.dump 2>/dev/null | head -n1 || true)"
fi

if [ -z "$DUMP" ] || [ ! -f "$DUMP" ]; then
    echo "usage: ./restore.sh [/srv/backups/zenix-<stamp>.dump]" >&2
    echo "[restore] no dump to restore" >&2
    exit 1
fi

if [ "${CONFIRM:-}" != "yes" ]; then
    echo "[restore] this overwrites database '${DB_DATABASE}' on ${DB_HOST}" >&2
    echo "[restore] re-run with CONFIRM=yes to proceed" >&2
    exit 1
fi

if [ -f "${DUMP}.sha256" ]; then
    echo "[restore] checking sha256"
    (cd "$(dirname "$DUMP")" && sha256sum -c "$(basename "$DUMP").sha256")
fi

echo "[restore] terminating live connections"
psql -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" -d postgres -c \
    "select pg_terminate_backend(pid) from pg_stat_activity
     where datname = '${DB_DATABASE}' and pid <> pg_backend_pid()" >/dev/null

echo "[restore] restoring ${DUMP} into ${DB_DATABASE}"
pg_restore -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" -d "$DB_DATABASE" \
    --clean --if-exists --no-owner --no-privileges "$DUMP"

echo "[restore] row counts after restore"
psql -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" -d "$DB_DATABASE" -c \
    "select 'users' as t, count(*) from users
     union all select 'numbers', count(*) from numbers
     union all select 'sms_messages', count(*) from sms_messages"

echo "[restore] ok"
