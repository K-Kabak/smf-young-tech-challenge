FROM php:8.3-cli-bookworm

WORKDIR /var/www/html

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        sqlite3 \
        libsqlite3-dev \
        poppler-utils \
        tesseract-ocr \
        tesseract-ocr-eng \
        tesseract-ocr-pol \
    && docker-php-ext-install pdo pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json ./
RUN composer install --no-interaction --prefer-dist --no-scripts

COPY . .

RUN composer install --no-interaction --prefer-dist \
    && cp -n .env.example .env \
    && touch database/database.sqlite \
    && mkdir -p bootstrap/cache storage/app/private storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
    && chmod -R 775 bootstrap/cache storage database \
    && php artisan key:generate --ansi \
    && (php artisan storage:link || true)

EXPOSE 8000

CMD ["sh", "-c", "cp -n .env.example .env && touch database/database.sqlite && php artisan key:generate --ansi --force && php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=8000"]
