#!/usr/bin/env bash
# Restores the newest dump into a scratch database and prints row counts.
# A restore that completes but loses rows is the failure worth catching.
set -euo pipefail

BACKUP_DIR="${BACKUP_DIR:-/srv/backups}"

: "${DB_DATABASE:=zenix}"
: "${DB_USERNAME:=zenix}"
: "${DB_HOST:=pg}"
: "${DB_PORT:=5432}"

SCRATCH="${DB_DATABASE}_verify_$$"

DUMP="$(ls -1t "${BACKUP_DIR}"/zenix-*.dump 2>/dev/null | head -n1 || true)"
if [ -z "$DUMP" ]; then
    echo "[verify] no dump found in ${BACKUP_DIR}" >&2
    exit 1
fi
echo "[verify] newest dump: ${DUMP}"

if [ -f "${DUMP}.sha256" ]; then
    echo "[verify] checking sha256"
    (cd "$(dirname "$DUMP")" && sha256sum -c "$(basename "$DUMP").sha256")
fi

psql_live() { psql -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" -d "$DB_DATABASE" -tAc "$1"; }
psql_scratch() { psql -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" -d "$SCRATCH" -tAc "$1"; }

cleanup() {
    psql -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" -d postgres \
        -c "drop database if exists ${SCRATCH}" >/dev/null 2>&1 || true
}
trap cleanup EXIT

echo "[verify] creating scratch database ${SCRATCH}"
psql -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" -d postgres \
    -c "create database ${SCRATCH}" >/dev/null

echo "[verify] restoring"
pg_restore -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" -d "$SCRATCH" \
    --no-owner --no-privileges "$DUMP" >/dev/null

STATUS=0
printf '%-28s %14s %14s\n' 'metric' 'live' 'restored'

for T in users numbers sms_messages; do
    LIVE="$(psql_live "select count(*) from ${T}")"
    REST="$(psql_scratch "select count(*) from ${T}")"
    printf '%-28s %14s %14s\n' "${T}.count" "$LIVE" "$REST"
    [ "$LIVE" = "$REST" ] || { echo "[verify] MISMATCH on ${T}" >&2; STATUS=1; }
done

LIVE="$(psql_live "select coalesce(sum(amount_cents),0) from ledger_entries")"
REST="$(psql_scratch "select coalesce(sum(amount_cents),0) from ledger_entries")"
printf '%-28s %14s %14s\n' 'ledger.sum_amount_cents' "$LIVE" "$REST"
[ "$LIVE" = "$REST" ] || { echo "[verify] MISMATCH on ledger sum" >&2; STATUS=1; }

if [ "$STATUS" -eq 0 ]; then
    echo "[verify] ok - all row counts match"
else
    echo "[verify] FAILED" >&2
fi
exit "$STATUS"
