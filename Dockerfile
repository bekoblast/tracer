# syntax=docker/dockerfile:1

# Tracer — production image.
# FrankenPHP bundles a PHP runtime + Caddy web server with automatic HTTPS,
# so a single container serves the app over TLS for the configured domain.
FROM dunglas/frankenphp:1-php8.2

# PHP extensions Laravel + Filament need (intl is required by Filament).
RUN install-php-extensions \
        intl \
        pdo_mysql \
        bcmath \
        gd \
        zip \
        opcache

WORKDIR /app

# Composer binary
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install PHP dependencies first for better layer caching.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# Application code
COPY . .

# Finish autoloader, publish Filament assets (uses a throwaway .env for APP_KEY).
RUN composer dump-autoload --optimize --no-dev \
 && cp .env.example .env \
 && php artisan key:generate \
 && php artisan filament:assets \
 && rm .env

# Web server config + entrypoint
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
RUN chmod +x /usr/local/bin/app-entrypoint \
 && chown -R www-data:www-data storage bootstrap/cache

# FrankenPHP serves HTTP + HTTPS
EXPOSE 80 443 443/udp

ENTRYPOINT ["app-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
