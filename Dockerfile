FROM php:8.4-apache

WORKDIR /var/www/html
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN apt-get update && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && echo 'variables_order = "GPCS"' > "$PHP_INI_DIR/conf.d/tendertools.ini" \
    && a2enmod rewrite headers \
    && sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' '<Directory /var/www/html/public>' 'Options -Indexes' 'AllowOverride All' 'Require all granted' '</Directory>' \
        'Header always set X-Robots-Tag "noindex, nofollow"' > /etc/apache2/conf-enabled/tendertools.conf

ENV APP_NAME=TenderTools APP_ENV=production APP_DEBUG=false APP_LOCALE=ru APP_FALLBACK_LOCALE=ru \
    TENDER_DEMO=true DB_CONNECTION=sqlite DB_DATABASE=/var/www/html/database/database.sqlite \
    SESSION_DRIVER=file SESSION_SECURE_COOKIE=true CACHE_STORE=file QUEUE_CONNECTION=sync LOG_CHANNEL=stderr

COPY . .
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader \
    && composer check-platform-reqs --no-dev \
    && apache2ctl configtest

EXPOSE 10000
CMD ["sh", "deploy/start.sh"]
