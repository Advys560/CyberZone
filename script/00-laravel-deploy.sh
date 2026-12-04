#!/usr/bin/env bash
echo "Creando base de datos SQLite si no existe..."
mkdir -p /var/www/html/database
touch /var/www/html/database/database.sqlite
chown -R nginx:nginx /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database

echo "Optimizando Laravel y corriendo migraciones..."
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
php artisan db:seed --class=AdminSeeder --force
php artisan db:seed --class=ProductSeeder --force