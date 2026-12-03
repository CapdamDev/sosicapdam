# Production image: PHP + Apache serving Laravel from /var/www/html/public.
# The PHP version lives here, not on the host (the host only needs Docker).
FROM php:8.5-apache

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN install-php-extensions intl zip gd pdo_mysql opcache pcntl \
    && apt-get update \
    # iputils-ping powers the Ping / Escanear red features
    && apt-get install -y --no-install-recommends iputils-ping unzip \
    && rm -rf /var/lib/apt/lists/*

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf \
    && a2enmod rewrite headers \
    && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf && a2enconf servername \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-sosicapdam.ini"

WORKDIR /var/www/html

# Dependencies first so code changes don't invalidate this layer.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
# Runs package:discover and filament:upgrade (publishes Filament's CSS/JS).
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache

# Commit shown next to the version (docker/deploy.sh passes it; .git isn't copied).
ARG APP_COMMIT=""
ENV APP_COMMIT=${APP_COMMIT}

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

ENTRYPOINT ["entrypoint"]
CMD ["apache2-foreground"]
