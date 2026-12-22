#!/bin/sh
# Arranque de producción. Compose espera a que PostgreSQL esté sano antes de llamarlo.
set -e
cd /var/www/html

if [ -z "$APP_KEY" ]; then
    echo "Falta APP_KEY en el .env (ver docs/despliegue.md)." >&2
    exit 1
fi

mkdir -p storage/app/public storage/app/private storage/logs \
    storage/framework/cache/data storage/framework/sessions storage/framework/views
chown -R www-data:www-data storage bootstrap/cache

# Como www-data, para que Apache pueda escribir lo que se genere acá.
as_app() { setpriv --reuid=www-data --regid=www-data --init-groups "$@"; }

as_app php artisan package:discover --ansi
as_app php artisan migrate --force
as_app php artisan config:cache
as_app php artisan route:cache
as_app php artisan view:cache

exec docker-php-entrypoint "$@"
