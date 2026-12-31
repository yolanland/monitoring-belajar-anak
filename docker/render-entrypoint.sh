#!/usr/bin/env bash
set -e

# Render memberikan port dinamis melalui variabel lingkungan $PORT (default 10000)
LISTEN_PORT="${PORT:-10000}"

# Sesuaikan Apache ports.conf dan VirtualHost dengan $PORT
sed -ri "s/Listen [0-9]+/Listen ${LISTEN_PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${LISTEN_PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Pastikan direktori writable selalu siap tulis (termasuk jika memakai Render Persistent Disk)
mkdir -p \
    /var/www/html/writable/cache \
    /var/www/html/writable/logs \
    /var/www/html/writable/session \
    /var/www/html/writable/uploads \
    /var/www/html/public/assets/img/anak \
    /var/www/html/public/assets/uploads/laporan

chown -R www-data:www-data /var/www/html/writable /var/www/html/public/assets
chmod -R 775 /var/www/html/writable /var/www/html/public/assets

exec apache2-foreground
