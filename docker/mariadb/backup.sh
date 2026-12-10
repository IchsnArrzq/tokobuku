#!/bin/sh
# Dump database tokobuku tiap hari pukul $BACKUP_AT ke
# /backups/<YYYYmmdd-HHMMSS>.sql.gz dan simpan $BACKUP_KEEP_DAYS hari.
# `sh backup.sh now` menjalankan satu kali lalu keluar.
#
# Berkas baru diberi nama akhir setelah dump berhasil; yang gagal dihapus.

set -u

BACKUP_AT="${BACKUP_AT:-02:30}"
BACKUP_KEEP_DAYS="${BACKUP_KEEP_DAYS:-14}"
ROOT=/backups

umask 077

# Kredensial lewat berkas opsi, bukan argumen: tidak terlihat di daftar proses.
CNF=$(mktemp)
trap 'rm -f "$CNF"' EXIT
printf '[client]\nhost=%s\nuser=%s\npassword=%s\n' "$DB_HOST" "$DB_USERNAME" "$DB_PASSWORD" > "$CNF"

backup_once() {
    stamp=$(date +%Y%m%d-%H%M%S)
    part="$ROOT/.$stamp.sql"

    if ! mariadb-dump --defaults-extra-file="$CNF" --single-transaction --triggers \
            "$DB_DATABASE" > "$part"; then
        echo "backup $stamp GAGAL: mariadb-dump" >&2
        rm -f "$part"
        return 1
    fi
    if ! gzip "$part"; then
        echo "backup $stamp GAGAL: gzip" >&2
        rm -f "$part" "$part.gz"
        return 1
    fi

    mv "$part.gz" "$ROOT/$stamp.sql.gz"
    find "$ROOT" -mindepth 1 -maxdepth 1 -type f -name '20*.sql.gz' -mtime +"$BACKUP_KEEP_DAYS" -delete
    find "$ROOT" -mindepth 1 -maxdepth 1 -type f -name '.*' -mtime +1 -delete

    echo "backup $stamp selesai -> $ROOT/$stamp.sql.gz ($(du -h "$ROOT/$stamp.sql.gz" | cut -f1))"
}

seconds_until_next() {
    now=$(date +%s)
    next=$(date -d "today $BACKUP_AT" +%s)
    [ "$next" -gt "$now" ] || next=$(date -d "tomorrow $BACKUP_AT" +%s)
    echo $((next - now))
}

if [ "${1:-}" = "now" ]; then
    backup_once
    exit $?
fi

trap 'exit 0' TERM INT
echo "backup terjadwal tiap hari pukul $BACKUP_AT, disimpan $BACKUP_KEEP_DAYS hari di $ROOT"
while :; do
    sleep "$(seconds_until_next)" &
    wait $!
    backup_once || true
done
