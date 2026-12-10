#!/usr/bin/env bash
# Deploy / update tokobuku (Sudut Baca) di VPS, di belakang reverse-proxy
# server-infra (https://sudutbaca.my.id).
#   bash deploy.sh                  build ulang image, jalankan container
#   bash deploy.sh --admin EMAIL    sama + buat akun Admin pertama (hanya kalau
#                                   belum ada user sama sekali); password acak
#                                   dicetak sekali
#
# Prasyarat dari server-infra: network app-network, reverse-proxy-nginx,
# sertifikat, dan conf.d/tokobuku.conf. Pemasangan pertama cukup lewat
# server-infra/scripts/14-tokobuku.sh, yang juga menjalankan script ini.
set -euo pipefail
cd "$(dirname "$0")"

COMPOSE="docker compose"

env_get() { { grep -E "^$1=" .env || true; } | tail -n1 | cut -d= -f2-; }

if [ ! -f .env ]; then
    cp .env.production.example .env
    chmod 600 .env
    echo ">> .env dibuat dari .env.production.example."
fi

MYSQL_DIR=$(env_get TOKOBUKU_MYSQL_DIR)
MYSQL_DIR=${MYSQL_DIR:-/opt/data/tokobuku/mysql}
STORAGE_DIR=$(env_get TOKOBUKU_STORAGE_DIR)
STORAGE_DIR=${STORAGE_DIR:-/opt/data/tokobuku/storage}

# Password MariaDB hanya berlaku saat data directory dibuat. Isi acak sekali,
# sebelum inisialisasi; setelah itu .env harus tetap sama dengan database.
for key in DB_PASSWORD DB_ROOT_PASSWORD; do
    val=$(env_get "$key")
    if [ -z "$val" ] || [[ $val == GANTI_* ]]; then
        if [ -n "$(ls -A "$MYSQL_DIR" 2>/dev/null)" ]; then
            echo ">> $key di .env kosong/contoh, tetapi database di $MYSQL_DIR sudah ada."
            echo ">> Isi $key dengan password yang dipakai saat database itu dibuat."
            exit 1
        fi
        sed -i "s|^$key=.*|$key=$(openssl rand -hex 24)|" .env
        echo ">> $key dibuat (acak)."
    fi
done

if ! docker network inspect app-network >/dev/null 2>&1; then
    echo ">> Network app-network belum ada. Pasang server-infra dulu (scripts/02-folder.sh)."
    exit 1
fi

if [ ! -d "$STORAGE_DIR" ]; then
    echo ">> $STORAGE_DIR belum ada. Buat: install -d -m 0755 -o 82 -g 82 $STORAGE_DIR"
    exit 1
fi

# Menunggu db healthy (depends_on) sebelum app dinyalakan. Pertama kali,
# MariaDB mengimpor schema.sql + seed.sql dulu (bisa ~1 menit).
$COMPOSE up -d --build --remove-orphans

if [ "${1:-}" = "--admin" ]; then
    email=${2:?pakai: bash deploy.sh --admin EMAIL}
    pw=$(openssl rand -hex 10)
    if printf '%s' "$pw" | $COMPOSE exec -T -e ADMIN_EMAIL="$email" app php /usr/local/lib/tokobuku/buat-admin.php; then
        echo ">> Login admin: $email / $pw"
        echo ">> Simpan sekarang (tidak ditampilkan lagi), lalu ganti dari menu Manajemen User setelah login."
    fi
fi

$COMPOSE ps
echo ">> Selesai. Buka $(env_get APP_URL)"
