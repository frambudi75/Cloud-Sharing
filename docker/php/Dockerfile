ARG PHP_VERSION=8.5
FROM php:${PHP_VERSION}-fpm-alpine

# Install build dependencies dan libraries yang dibutuhkan
RUN apk update && apk add --no-cache \
    freetype-dev \
    libjpeg-turbo-dev \
    libpng-dev \
    libwebp-dev \
    libzip-dev \
    zip \
    unzip \
    bash \
    $PHPIZE_DEPS

# Konfigurasi dan install PHP extensions (GD, PDO MySQL, Zip; OPcache sudah built-in di PHP 8.5)
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        gd \
        zip

# Install Redis extension via PECL
RUN pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS

# Salin custom konfigurasi php.ini dan PHP-FPM pool tuning
COPY ./docker/php/php.ini /usr/local/etc/php/conf.d/custom.ini
COPY ./docker/php/zz-pool.conf /usr/local/etc/php-fpm.d/zz-pool.conf

# Entrypoint script untuk memastikan ownership direktori storage
COPY ./docker/php/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

WORKDIR /var/www/html

EXPOSE 9000

ENTRYPOINT ["/entrypoint.sh"]
CMD ["php-fpm"]
