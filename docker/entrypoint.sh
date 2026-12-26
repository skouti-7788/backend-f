#!/bin/sh
set -eu
. /etc/apache2/envvars

PORT="${PORT:-10000}"
case "$PORT" in
    ''|*[!0-9]*) echo "PORT must be a numeric port" >&2; exit 1 ;;
esac

sed -i "s/^Listen .*/Listen 0.0.0.0:${PORT}/" /etc/apache2/ports.conf
sed -i "s#<VirtualHost \\*:.*>#<VirtualHost *:${PORT}>#" /etc/apache2/sites-available/000-default.conf

mkdir -p \
    "$APACHE_RUN_DIR" \
    "$APACHE_LOCK_DIR" \
    "$APACHE_LOG_DIR" \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

chown -R www-data:www-data \
    "$APACHE_RUN_DIR" \
    "$APACHE_LOCK_DIR" \
    "$APACHE_LOG_DIR" \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache

chmod -R ug+rwX \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache

cd /var/www/html

gosu www-data:www-data php artisan package:discover --ansi
gosu www-data:www-data sh -c '
p="${MYSQL_ATTR_SSL_CA:-}"
if [ -z "$p" ]; then
  echo "SSL_CA_CHECK=unset"
elif [ ! -f "$p" ]; then
  echo "SSL_CA_CHECK=missing"
elif [ -r "$p" ]; then
  echo "SSL_CA_CHECK=readable"
else
  echo "SSL_CA_CHECK=unreadable"
fi
'
gosu www-data:www-data php artisan config:cache
gosu www-data:www-data php artisan route:cache
gosu www-data:www-data php artisan view:cache

exec apache2-foreground
