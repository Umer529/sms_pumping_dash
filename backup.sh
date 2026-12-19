#!/usr/bin/env bash
# Nightly dump. Writes /srv/backups/zenix-<stamp>.dump plus .sha256,
# copies offsite when BACKUP_REMOTE is set, prunes at 14 days.
set -euo pipefail

BACKUP_DIR="${BACKUP_DIR:-/srv/backups}"
RETAIN_DAYS="${RETAIN_DAYS:-14}"

: "${DB_DATABASE:=zenix}"
: "${DB_USERNAME:=zenix}"
: "${DB_HOST:=pg}"
: "${DB_PORT:=5432}"

mkdir -p "$BACKUP_DIR"

STAMP="$(date -u +%Y%m%dT%H%M%SZ)"
DUMP="${BACKUP_DIR}/zenix-${STAMP}.dump"

echo "[backup] dumping ${DB_DATABASE} -> ${DUMP}"
pg_dump -Fc \
    -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" -d "$DB_DATABASE" \
    -f "$DUMP"

if [ ! -s "$DUMP" ]; then
    echo "[backup] dump is empty, aborting" >&2
    exit 1
fi

sha256sum "$DUMP" > "${DUMP}.sha256"
echo "[backup] wrote $(stat -c %s "$DUMP") bytes and checksum"

if [ -n "${BACKUP_REMOTE:-}" ]; then
    echo "[backup] copying offsite to ${BACKUP_REMOTE}"
    if command -v rclone >/dev/null 2>&1; then
        rclone copy "$DUMP" "$BACKUP_REMOTE"
        rclone copy "${DUMP}.sha256" "$BACKUP_REMOTE"
    else
        scp "$DUMP" "${DUMP}.sha256" "$BACKUP_REMOTE"
    fi
fi

echo "[backup] pruning dumps older than ${RETAIN_DAYS} days"
find "$BACKUP_DIR" -name 'zenix-*.dump' -mtime "+${RETAIN_DAYS}" -delete
find "$BACKUP_DIR" -name 'zenix-*.dump.sha256' -mtime "+${RETAIN_DAYS}" -delete

echo "[backup] ok ${DUMP}"
