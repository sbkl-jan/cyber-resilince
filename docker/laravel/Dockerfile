FROM composer:2 AS vendor
WORKDIR /app
COPY laravel-api/composer.json laravel-api/composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts
COPY laravel-api ./
RUN rm -f bootstrap/cache/packages.php bootstrap/cache/services.php \
    && composer dump-autoload --no-dev --optimize --no-scripts

FROM php:8.3-cli AS runtime
RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev libicu-dev libpq-dev libzip-dev unzip \
    && docker-php-ext-install pdo_mysql mbstring intl zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY --from=vendor /app /var/www/html
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 8000
CMD ["sh", "-c", "rm -f bootstrap/cache/packages.php bootstrap/cache/services.php && sed -i 's/^DB_HOST=.*/DB_HOST=mysql/' .env 2>/dev/null || true && sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=mysql/' .env 2>/dev/null || true && sed -i 's/^CACHE_STORE=.*/CACHE_STORE=array/' .env 2>/dev/null || true && php artisan package:discover --ansi && php artisan config:clear && if [ -z \"$APP_KEY\" ]; then export APP_KEY=\"$(php artisan key:generate --show --no-ansi)\"; fi && php artisan migrate --force && exec php artisan serve --host=0.0.0.0 --port=8000"]
