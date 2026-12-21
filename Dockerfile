FROM php:8.4-fpm

# Install system dependencies & Nginx
RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx \
    git \
    unzip \
    ghostscript \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libwebp-dev \
    libfreetype6-dev \
    && docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
        --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        gd \
        zip \
        pdo_mysql \
        opcache \
    && rm -rf /var/lib/apt/lists/*

# PHP OPcache & FPM worker tuning
COPY docker/php-opcache.ini /usr/local/etc/php/conf.d/zz-bkk.ini
COPY docker/php-fpm-pool.conf /usr/local/etc/php-fpm.d/zz-bkk.conf

# Nginx config listening on 8001
COPY docker/nginx.conf /etc/nginx/sites-available/bkk.conf
RUN rm -f /etc/nginx/sites-enabled/default /etc/nginx/conf.d/default.conf \
    && ln -s /etc/nginx/sites-available/bkk.conf /etc/nginx/sites-enabled/bkk.conf

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# Copy only composer files first for better caching
COPY composer.json composer.lock ./

# Copy the rest of the app
COPY . .

# Install PHP dependencies if vendor is missing
ENV COMPOSER_HTTP_TIMEOUT=300
ENV COMPOSER_DISABLE_HTTP2=1
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN if [ ! -d vendor ]; then \
        composer config --global github-protocols https && \
        composer install --no-interaction --no-progress --prefer-dist --optimize-autoloader; \
    fi

# Ensure writable dirs
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache || true

EXPOSE 8001

CMD ["bash", "-lc", "php-fpm -D && exec nginx -g 'daemon off;'"]
