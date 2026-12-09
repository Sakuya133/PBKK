FROM php:8.1-apache

# Ekstensi yang dibutuhkan CodeIgniter 3 dan upload gambar
RUN apt-get update \
 && apt-get install -y --no-install-recommends libpng-dev libjpeg-dev libfreetype6-dev \
 && docker-php-ext-configure gd --with-jpeg --with-freetype \
 && docker-php-ext-install -j"$(nproc)" mysqli pdo_mysql gd \
 && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite headers

# Samakan UID www-data dengan pengguna host agar folder uploads/ dan logs/ bisa ditulis
ARG UID=1000
ARG GID=1000
RUN groupmod -o -g ${GID} www-data && usermod -o -u ${UID} -g ${GID} www-data

COPY vhost.conf /etc/apache2/sites-available/000-default.conf
COPY php.ini /usr/local/etc/php/conf.d/zz-app.ini
