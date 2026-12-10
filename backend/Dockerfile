# ---------- Stage 1: instal dependency PHP ----------
# Versi image dasar dikunci persis (bukan latest).
FROM composer:2.8.8 AS vendor

WORKDIR /app

# composer.json dan composer.lock disalin lebih dulu, lalu dependency diinstal,
# SEBELUM kode aplikasi disalin => cache layer tetap efektif saat kode berubah.
COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --prefer-dist

# ---------- Stage 2: runtime PHP-FPM ----------
# Alternatif php-fpm (docker-compose memakai Dockerfile.frankenphp).
# Versi dikunci persis + varian alpine (image kecil).
FROM php:8.3.27-fpm-alpine3.22

# Ekstensi yang dipakai aplikasi + curl untuk healthcheck.
RUN apk add --no-cache curl libzip-dev icu-dev oniguruma-dev \
    && docker-php-ext-install pdo_mysql opcache intl zip \
    && rm -rf /var/cache/apk/*

WORKDIR /var/www/html

# Salin dependency hasil stage 1. File .env tidak pernah disalin ke image.
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor

# Salin kode aplikasi.
COPY --chown=www-data:www-data . .

# Kepemilikan folder ditetapkan lewat --chown di atas; RUN ini hanya
# memastikan direktori runtime ada dan dapat ditulis www-data.
RUN mkdir -p storage/framework/cache/data storage/framework/sessions \
             storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data /var/www/html

# Nilai default. Kredensial asli SELALU berasal dari docker-compose / env,
# bukan dari Dockerfile.
ENV APP_ENV=production \
    APP_DEBUG=false \
    DB_CONNECTION=mysql \
    CACHE_STORE=file \
    SESSION_DRIVER=file \
    QUEUE_CONNECTION=sync

# Container berjalan sebagai pengguna tanpa hak root.
USER www-data

EXPOSE 9000

CMD ["php-fpm", "-F"]
