# PHP 8.3 CLI untuk CodeIgniter 4 (pengganti PHP lokal karena sudo tidak tersedia).
FROM php:8.3-cli
RUN apt-get update && apt-get install -y --no-install-recommends \
        libicu-dev libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libwebp-dev unzip git poppler-utils \
    && docker-php-ext-configure gd --with-jpeg --with-freetype --with-webp \
    && docker-php-ext-install -j"$(nproc)" intl mysqli pdo_mysql zip gd exif bcmath \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_HOME=/tmp/composer
# php -S dengan beberapa worker supaya simulator gateway bisa memanggil webhook di server yang sama
ENV PHP_CLI_SERVER_WORKERS=4
WORKDIR /app/tiketin
