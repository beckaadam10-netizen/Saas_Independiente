# syntax=docker/dockerfile:1
# Imagen de producción en etapas: dependencias PHP → compilación del frontend → runtime.

# 1) Dependencias PHP (sin las de desarrollo).
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --no-autoloader --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative

# 2) Frontend (Vite). Necesita vendor/ porque Ziggy se importa desde ahí.
FROM node:22-alpine AS assets
WORKDIR /app
COPY --from=vendor /app /app
RUN npm ci --no-audit --no-fund && npm run build && rm -rf node_modules

# 3) Runtime PHP-FPM.
FROM php:8.4-fpm-alpine AS app
RUN apk add --no-cache libpng libjpeg-turbo libwebp freetype icu-libs libzip mysql-client \
 && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS libpng-dev libjpeg-turbo-dev libwebp-dev freetype-dev icu-dev libzip-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql gd intl zip opcache bcmath pcntl \
 && pecl install redis && docker-php-ext-enable redis \
 && apk del .build-deps

WORKDIR /var/www/html
COPY --from=vendor --chown=www-data:www-data /app /var/www/html
COPY --from=assets --chown=www-data:www-data /app/public/build /var/www/html/public/build
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint

# Enlace público a storage/app/public (el volumen se monta también en el servidor web).
RUN chmod +x /usr/local/bin/entrypoint \
 && rm -f public/storage && ln -s ../storage/app/public public/storage \
 && rm -f public/hot .env \
 && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/public storage/app/private \
 && chown -R www-data:www-data storage bootstrap/cache

USER www-data
ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

# 4) Servidor web: Caddy con HTTPS automático y los archivos públicos ya compilados.
FROM caddy:2-alpine AS web
COPY --from=app /var/www/html/public /var/www/html/public
COPY docker/Caddyfile /etc/caddy/Caddyfile
