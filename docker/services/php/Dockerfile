FROM php:8.5-apache

ARG NODE_MAJOR=22

WORKDIR /var/www/html

RUN apt-get update \
      && apt-get install -y --no-install-recommends \
          ca-certificates curl git gnupg libicu-dev libpq-dev unzip \
      && docker-php-ext-install intl pdo_pgsql \
      && a2enmod rewrite expires headers \
      && printf '%s\n' 'ServerName localhost' > /etc/apache2/conf-available/servername.conf \
      && a2enconf servername \
      && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf \
      && apt-get clean \
      && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
