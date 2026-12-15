#!/bin/sh
# Startskript für app, worker und scheduler
set -e

# Ordner im storage-Volume anlegen und Rechte setzen (nur als root möglich)
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
if [ "$(id -u)" = "0" ]; then
  chown -R www-data:www-data storage bootstrap/cache
fi

# Datenbank-Migrationen nur im app-Container ausführen
if [ "$RUN_MIGRATIONS" = "true" ]; then
  php artisan migrate --force
  php artisan db:seed --force
fi

# Config-, Routen- und View-Caches für Produktion
php artisan optimize

exec "$@"
