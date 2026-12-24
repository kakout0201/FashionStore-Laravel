FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --no-dev --no-scripts --optimize

FROM dunglas/frankenphp:1-php8.4-bookworm
RUN install-php-extensions pdo_mysql intl
WORKDIR /app
COPY --from=vendor /app /app
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
RUN chmod +x /usr/local/bin/app-entrypoint \
    && mkdir -p storage/fonts storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views \
    && php artisan package:discover \
    && chown -R www-data:www-data storage bootstrap/cache public/Content/img/products /data /config

USER www-data
ENTRYPOINT ["app-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
