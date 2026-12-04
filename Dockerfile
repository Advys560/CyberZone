FROM richarvey/nginx-php-fpm:latest

COPY . .

# Configuración de entorno para Laravel y Render
ENV SKIP_COMPOSER 0
ENV WEBROOT /var/www/html/public
ENV PHP_ERRORS_STDERR 1
ENV RUN_SCRIPTS 1
ENV REAL_IP_HEADER 1

# Instalar dependencias de frontend (Tailwind/Vite) y compilar
RUN apk add --no-cache nodejs npm \
    && npm install \
    && npm run build

CMD ["/start.sh"]