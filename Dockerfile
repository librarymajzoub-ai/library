FROM node:22-alpine AS frontend

WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY vite.config.js ./
RUN npm run build

FROM php:8.3-apache-bookworm

ENV APP_HOME=/var/www/html \
    PATH="/opt/book-importer-venv/bin:${PATH}"

RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libpq-dev \
        libzip-dev \
        poppler-utils \
        python3 \
        python3-pip \
        python3-tk \
        python3-venv \
        tesseract-ocr \
        tesseract-ocr-ara \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" bcmath exif gd intl opcache pcntl pdo_mysql pdo_pgsql zip \
    && a2enmod expires headers rewrite \
    && python3 -m venv /opt/book-importer-venv \
    && pip install --no-cache-dir openpyxl pdf2image pdfplumber pypdf pytesseract \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR ${APP_HOME}
COPY . .
COPY --from=frontend /app/public/build ./public/build
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php-production.ini /usr/local/etc/php/conf.d/production.ini
COPY docker/entrypoint.sh /usr/local/bin/render-entrypoint

RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader \
    && chmod +x /usr/local/bin/render-entrypoint \
    && mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 10000

ENTRYPOINT ["render-entrypoint"]
CMD ["apache2-foreground"]
