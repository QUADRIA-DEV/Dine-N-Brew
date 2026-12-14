
FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libzip-dev unzip \
    && docker-php-ext-install pdo_pgsql pgsql zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock /var/www/html/
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

COPY . /var/www/html/

RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' \
        '<Directory /var/www/html>' \
        '    Require all denied' \
        '</Directory>' \
        '<Directory /var/www/html/public>' \
        '    Options -Indexes' \
        '    AllowOverride None' \
        '    Require all granted' \
        '</Directory>' \
        '<FilesMatch "^[.]">' \
        '    Require all denied' \
        '</FilesMatch>' \
        > /etc/apache2/conf-available/dnb-public.conf \
    && a2enconf dnb-public

RUN mkdir -p /var/www/html/storage /var/www/html/logs \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/logs

EXPOSE 80
