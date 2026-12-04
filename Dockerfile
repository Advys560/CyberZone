FROM richarvey/nginx-php-fpm:latest

COPY . .

ENV SKIP_COMPOSER 0
ENV WEBROOT /var/www/html/public
ENV PHP_ERRORS_STDERR 1
ENV RUN_SCRIPTS 1
ENV REAL_IP_HEADER 1

# Instalar dependencias de PHP (vendor) y compilar frontend (Vite)
RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && apk add --no-cache nodejs npm \
    && npm install \
    && npm run build

CMD ["/start.sh"]