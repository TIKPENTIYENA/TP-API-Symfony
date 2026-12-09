FROM php:8.3-cli-alpine

RUN apk add --no-cache git unzip libzip-dev \
    && docker-php-ext-install pdo_mysql zip