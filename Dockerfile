FROM php:8.2-apache

WORKDIR /var/www/html

COPY *.php ./

EXPOSE 80
