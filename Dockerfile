# «Ёлка в лицах»: Render (+ Supabase) или Railway (+ том для storage).
FROM php:8.4-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libfreetype6-dev unzip \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j"$(nproc)" gd exif pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

# Фото с телефона бывают по 5–10 МБ
RUN printf "upload_max_filesize=12M\npost_max_size=13M\nmemory_limit=256M\n" > /usr/local/etc/php/conf.d/yolka.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs

ENV PHP_CLI_SERVER_WORKERS=4

# storage может быть подключённым томом (Railway) — создаём папки, ссылку и файл SQLite при запуске;
# скомпилированные шаблоны на томе переживают деплой, поэтому сбрасываем их
CMD mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/public \
    && php artisan storage:link --force \
    && if [ "$DB_CONNECTION" = "sqlite" ] && [ -n "$DB_DATABASE" ]; then touch "$DB_DATABASE"; fi \
    && php artisan view:clear \
    && php artisan config:cache \
    && php artisan migrate --force \
    && php artisan serve --no-reload --host=0.0.0.0 --port="${PORT:-10000}"
