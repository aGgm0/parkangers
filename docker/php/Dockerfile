# Image PHP officielle + l'extension pour parler à MySQL (PDO)
FROM php:8.3-fpm-alpine

RUN docker-php-ext-install pdo_mysql

# Réglages de sécurité PHP (voir php.ini juste à côté)
COPY php.ini /usr/local/etc/php/conf.d/parkangers.ini

WORKDIR /var/www/html

# Le cache doit être modifiable par l'utilisateur www-data (pas root)
RUN mkdir -p /var/www/html/storage/cache && chown -R www-data:www-data /var/www/html/storage
