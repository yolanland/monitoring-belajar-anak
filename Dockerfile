# =============================================================================
# Dockerfile — Backend CodeIgniter 4 (PHP 8.2 + Apache) untuk Render
# Sistem Monitoring Perkembangan Anak & SPK SAW — TKA PAUDQU Nurul Yaqin
# =============================================================================
FROM php:8.2-apache

# Install system dependencies, CA certificates (wajib untuk TLS/SSL TiDB Cloud),
# dan ekstensi PHP yang dibutuhkan CodeIgniter 4.7 + MySQLi + Dompdf 3.1
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    git \
    unzip \
    libicu-dev \
    libonig-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    libxml2-dev \
    && update-ca-certificates \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        intl \
        mbstring \
        mysqli \
        pdo_mysql \
        gd \
        zip \
        opcache \
    && a2enmod rewrite headers \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install Composer 2
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Konfigurasi Apache VirtualHost & PHP production
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php-render.ini /usr/local/etc/php/conf.d/99-render.ini

# Copy file composer terlebih dahulu agar memanfaatkan Docker layer cache
COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# Copy seluruh source backend CodeIgniter 4 (folder frontend, .env, .sql diabaikan oleh .dockerignore)
COPY app ./app
COPY public ./public
COPY spark ./spark

# Siapkan direktori writable & upload beserta izin akses untuk www-data
RUN mkdir -p \
        writable/cache \
        writable/logs \
        writable/session \
        writable/uploads \
        public/assets/img/anak \
        public/assets/uploads/laporan \
    && chown -R www-data:www-data writable public/assets \
    && chmod -R 775 writable public/assets

# Entrypoint dinamis untuk mengikuti $PORT dari Render (konversi CRLF -> LF otomatis)
COPY docker/render-entrypoint.sh /usr/local/bin/render-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/render-entrypoint.sh \
    && chmod +x /usr/local/bin/render-entrypoint.sh

ENV PORT=10000
EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/render-entrypoint.sh"]
