FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql

COPY . /var/www/html/

RUN if [ -f /var/www/html/seed.php ]; then mv /var/www/html/seed.php /usr/local/bin/seed.php; fi \
    && chown -R www-data:www-data /var/www/html

EXPOSE 80

CMD ["sh", "-c", "php /usr/local/bin/seed.php && exec apache2-foreground"]
