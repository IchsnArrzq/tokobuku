# ---------------------------------------------------------------------------
# prod: PHP-FPM + pdo_mysql, kode aplikasi dibundel ke dalam image.
# Aplikasi PHP native: tanpa Composer dan tanpa build aset (Bootstrap dari CDN).
# ---------------------------------------------------------------------------
FROM php:8.4-fpm-alpine AS prod

RUN docker-php-ext-install -j"$(nproc)" opcache pdo_mysql

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/fpm-pool.conf /usr/local/etc/php-fpm.d/zz-app.conf

WORKDIR /var/www/html

# Daftar putih: hanya berkas yang dibutuhkan saat jalan. database/, docker/,
# .git, dan dokumentasi tidak pernah masuk image (root dokumen = root project).
COPY assets ./assets
COPY config ./config
COPY includes ./includes
COPY modules ./modules
COPY *.php ./

# Versi Docker config.local.php: DB_* dan APP_URL dari environment container.
# config.local.php milik komputer development dikecualikan .dockerignore.
COPY docker/php/config.local.php ./config/config.local.php

# Di luar root dokumen: tidak bisa dijangkau lewat web.
COPY docker/php/buat-admin.php /usr/local/lib/tokobuku/buat-admin.php
COPY docker/php/entrypoint.sh /usr/local/bin/app-entrypoint

# sed: berkas yang tersalin dari Windows (autocrlf) membawa CRLF, dan shebang
# "/bin/sh\r" tidak bisa dijalankan.
RUN sed -i 's/\r$//' /usr/local/bin/app-entrypoint \
    && chmod +x /usr/local/bin/app-entrypoint \
    && install -d -o www-data -g www-data storage

USER www-data

ENTRYPOINT ["app-entrypoint"]
CMD ["php-fpm"]

# ---------------------------------------------------------------------------
# web: Nginx. Butuh salinan pohon kode yang sama untuk aset statis dan untuk
# try_files (memastikan berkas .php ada sebelum diteruskan ke PHP-FPM).
# ---------------------------------------------------------------------------
FROM nginx:1.28-alpine AS web

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=prod /var/www/html /var/www/html
