# syntax=docker/dockerfile:1.7

# ==============================================================================
# Stage 1: PHP Dependencies (Composer — no dev packages, layer-cached)
# ==============================================================================
FROM composer:2.8 AS composer_deps

WORKDIR /app

COPY composer.json composer.lock ./

RUN --mount=type=cache,target=/tmp/cache \
    composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --no-scripts \
        --no-autoloader \
        --prefer-dist

COPY app ./app
COPY bootstrap ./bootstrap
COPY config ./config
COPY database ./database
COPY routes ./routes
COPY artisan ./artisan

RUN composer dump-autoload \
        --optimize \
        --classmap-authoritative \
        --no-dev \
        --no-scripts

# ==============================================================================
# Stage 2: Frontend Assets (Vite 8 + Tailwind CSS v4 + Alpine.js)
# ==============================================================================
FROM node:22-alpine AS frontend_build

WORKDIR /app

COPY package.json package-lock.json ./

RUN --mount=type=cache,target=/root/.npm \
    npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
# Required by @source directive in resources/css/app.css for Laravel pagination views
COPY --from=composer_deps /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views

RUN npm run build

# ==============================================================================
# Stage 3: Production / Development Runtime (Single Container PHP 8.3 + Apache)
# Host Nginx on AWS Lightsail proxies HTTP traffic to container port 8080.
# ==============================================================================
FROM php:8.3-apache-bookworm AS runtime

# Install runtime libs and compile only required PHP extensions in a single layer
RUN apt-get update && apt-get install -y --no-install-recommends \
        curl \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libpq-dev \
        libwebp-dev \
        libzip-dev \
        zip \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gd \
        intl \
        opcache \
        pdo_pgsql \
        pgsql \
        zip \
    && apt-get purge -y --auto-remove \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libpq-dev \
        libwebp-dev \
        libzip-dev \
    && apt-get install -y --no-install-recommends \
        libfreetype6 \
        libicu72 \
        libjpeg62-turbo \
        libpng16-16 \
        libpq5 \
        libwebp7 \
        libzip4 \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

# Configure Apache on unprivileged port 8080 (for non-root execution)
RUN a2enmod rewrite headers \
    && sed -ri 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf \
    && printf "ServerName localhost\nServerTokens Prod\nServerSignature Off\n" > /etc/apache2/conf-available/security-hris.conf \
    && a2enconf security-hris

COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php/hris.ini /usr/local/etc/php/conf.d/99-hris.ini
COPY docker/entrypoint.sh /usr/local/bin/hris-entrypoint

ENV PHP_OPCACHE_VALIDATE_TIMESTAMPS=0

WORKDIR /var/www/html

# Copy application source & artifacts from builder stages (no Composer/Node in final image)
COPY --chown=www-data:www-data app ./app
COPY --chown=www-data:www-data bootstrap ./bootstrap
COPY --chown=www-data:www-data config ./config
COPY --chown=www-data:www-data database ./database
COPY --chown=www-data:www-data public ./public
COPY --chown=www-data:www-data resources ./resources
COPY --chown=www-data:www-data routes ./routes
COPY --chown=www-data:www-data storage ./storage
COPY --chown=www-data:www-data artisan ./artisan
COPY --chown=www-data:www-data composer.json ./composer.json
COPY --chown=www-data:www-data --from=composer_deps /app/vendor ./vendor
COPY --chown=www-data:www-data --from=frontend_build /app/public/build ./public/build

# Ensure writable Laravel runtime directories and executable entrypoint
RUN mkdir -p \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
    && chmod -R ug+rwx storage bootstrap/cache \
    && sed -i 's/\r$//' /usr/local/bin/hris-entrypoint \
    && chmod +x /usr/local/bin/hris-entrypoint

USER www-data

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8080/up || exit 1

ENTRYPOINT ["/usr/local/bin/hris-entrypoint"]
CMD ["apache2-foreground"]
