FROM php:8.4-cli

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    ghostscript \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    && docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
    && docker-php-ext-install \
        gd \
        zip \
        pdo_mysql

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# Copy only composer files first for better caching
COPY composer.json composer.lock ./

# Copy the rest of the app (so artisan exists for Composer's post-autoload scripts)
COPY . .

# Install PHP dependencies (vendor di-mount dari host, ini fallback jika tidak ada)
ENV COMPOSER_HTTP_TIMEOUT=300
ENV COMPOSER_DISABLE_HTTP2=1
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN if [ ! -d vendor ]; then \
        composer config --global github-protocols https && \
        composer install --no-interaction --no-progress --prefer-dist --optimize-autoloader; \
    fi

# Ensure writable dirs
RUN chown -R www-data:www-data storage bootstrap/cache || true

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
