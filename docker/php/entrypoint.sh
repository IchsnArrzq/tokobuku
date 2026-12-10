#!/bin/sh
set -e

# storage/ di-bind mount dari host (TOKOBUKU_STORAGE_DIR, mis.
# /opt/data/tokobuku/storage) dan mulanya kosong. Folder host harus milik
# UID 82 (www-data image Alpine).
if ! mkdir -p storage/logs storage/sessions; then
    echo "storage/ tidak bisa ditulis oleh $(id -un) (UID $(id -u)). Di host: chown -R 82:82 <TOKOBUKU_STORAGE_DIR>" >&2
    exit 1
fi

exec "$@"
