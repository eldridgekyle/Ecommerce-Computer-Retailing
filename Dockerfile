FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql

COPY . /var/www/html/
WORKDIR /var/www/html

RUN mkdir -p img/uploads/products \
    && chown -R www-data:www-data img/uploads \
    && chmod -R 775 img/uploads

EXPOSE 80
