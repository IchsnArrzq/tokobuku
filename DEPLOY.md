# Deploy tokobuku (Sudut Baca) ke VPS — https://sudutbaca.my.id

```
internet ─443─> reverse-proxy-nginx ─> tokobuku-nginx-prod ─> tokobuku-prod (php-fpm) ─> tokobuku-db-prod (MariaDB)
              (server-infra, SSL)       (docker/nginx)          (docker/php)               └─ tokobuku-db-backup-prod
```

Reverse proxy dan sertifikat Let's Encrypt milik repo `server-infra`
(`/opt/infra` di VPS). Aplikasi ini hanya mendukung MySQL, jadi database-nya
(MariaDB 11.4) ada di compose ini sendiri, di network privat
`tokobuku-internal` — tidak terbuka ke internet maupun ke aplikasi lain.

| Di VPS                          | Isi                                      |
| ------------------------------- | ---------------------------------------- |
| `/opt/app/tokobuku`             | kode + `.env` (chmod 600)                |
| `/opt/data/tokobuku/mysql`      | data MariaDB                             |
| `/opt/data/tokobuku/storage`    | log aplikasi dan sesi login (UID 82)     |
| `/opt/data/backups/tokobuku`    | dump harian `<YYYYmmdd-HHMMSS>.sql.gz`, 14 hari |

## 1. DNS

Di pengelola DNS domain `sudutbaca.my.id`, buat:

| Record | Nama  | Isi        |
| ------ | ----- | ---------- |
| A      | `@`   | IP VPS     |
| A      | `www` | IP VPS (opsional, dialihkan ke `sudutbaca.my.id`) |

Tunggu sampai terjawab dari luar sebelum lanjut — Let's Encrypt menolak
domain yang belum mengarah ke VPS:

```bash
nslookup sudutbaca.my.id 8.8.8.8
nslookup www.sudutbaca.my.id 8.8.8.8
```

## 2. Kode di VPS

Lewat git (kalau project ini sudah di-push ke GitHub sebagai `tokobuku`),
`14-tokobuku.sh` meng-clone-nya sendiri. Kalau tidak, salin manual dari
komputer development — **tanpa** `config/config.local.php` (konfigurasi lokal
berisi password XAMPP) dan `.git`:

```bash
rsync -av --exclude .git --exclude config/config.local.php --exclude 'storage/' \
  ./ root@IP-VPS:/opt/app/tokobuku/
```

## 3. Pemasangan pertama (sekali)

Di VPS, sebagai root:

```bash
cd /opt/infra && git pull        # membawa conf.d/tokobuku.conf dan scripts/14-tokobuku.sh
bash scripts/14-tokobuku.sh      # SEGERA setelah pull: sertifikat dulu, baru reload proxy
bash scripts/12-periksa.sh       # https://sudutbaca.my.id/login.php harus 200
```

Script itu menerbitkan sertifikat SSL `sudutbaca.my.id` (+ `www` kalau
DNS-nya ada), me-reload reverse proxy, membuat folder data, mengisi `.env`
(password MariaDB acak, disimpan juga di `/root/vps-secrets`), build dan
menjalankan container, lalu — hanya bila belum ada user — membuat akun Admin
pertama dan mencetak password-nya sekali (disimpan di
`/root/vps-secrets/tokobuku-admin.pw`). Login, lalu ganti password-nya dari
menu **Manajemen User**.

Saat pertama kali menyala, MariaDB mengimpor `database/schema.sql` (tabel,
role, permission) dan `database/seed.sql` (data contoh: kategori, penulis,
penerbit, 30 buku, 5 pelanggan). Impor ini hanya terjadi kalau
`/opt/data/tokobuku/mysql` masih kosong; database yang sudah berisi tidak
pernah ditimpa.

Sertifikat diperpanjang otomatis oleh container `reverse-proxy-certbot`.

## 4. Update

```bash
cd /opt/app/tokobuku
git pull                         # atau rsync ulang seperti langkah 2
bash deploy.sh                   # build ulang, up -d
```

Perubahan skema **tidak** dijalankan otomatis (aplikasi ini tidak punya
migrasi). Backup dulu, lalu jalankan SQL-nya sendiri:

```bash
docker compose exec backup sh /usr/local/bin/backup.sh now
docker compose exec -T db sh -c 'mariadb -u root -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' < perubahan.sql
```

## Password database

`DB_PASSWORD` dan `DB_ROOT_PASSWORD` di `.env` hanya dipakai MariaDB saat data
directory dibuat. Mengubahnya di `.env` setelah itu membuat aplikasi tidak bisa
login ke database. Untuk mengganti password user aplikasi:

```bash
docker compose exec db sh -c 'mariadb -u root -p"$MARIADB_ROOT_PASSWORD" -e "ALTER USER '\''tokobuku'\''@'\''%'\'' IDENTIFIED BY '\''PASSWORD-BARU'\''"'
# lalu samakan DB_PASSWORD di .env dan /root/vps-secrets/db-tokobuku.pw
docker compose up -d
```

## Backup dan pemulihan

Container `tokobuku-db-backup-prod` men-dump database tiap hari pukul
`BACKUP_AT` (default 02:30). Salin rutin ke luar server; backup di disk yang
sama tidak menolong kalau server hilang.

```bash
cd /opt/app/tokobuku
docker compose exec backup sh /usr/local/bin/backup.sh now   # paksa sekarang
docker compose logs backup
ls -lh /opt/data/backups/tokobuku

# Pulihkan (menimpa isi database tokobuku):
gunzip -c /opt/data/backups/tokobuku/20261210-023000.sql.gz \
  | docker compose exec -T db sh -c 'mariadb -u root -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"'
```

## Perintah berguna

```bash
cd /opt/app/tokobuku
docker compose ps
docker compose logs -f --tail=100 app web db
tail -f /opt/data/tokobuku/storage/logs/app.log
docker compose exec db sh -c 'mariadb -u root -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"'
```
