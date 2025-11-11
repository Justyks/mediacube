FROM php:8.3-cli

WORKDIR /var/www/html

RUN apt-get update && apt-get install -y \
    libpq-dev \
    supervisor \
    git \
    unzip \
    zip \
    libjpeg-dev \
    libpng-dev \
    libfreetype6-dev \
    libwebp-dev \
    imagemagick \
    libmagickwand-dev \
    libmagickcore-dev \
    ghostscript \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure gd \
    --with-jpeg \
    --with-freetype \
    --with-webp \
    && docker-php-ext-install gd pdo_pgsql pgsql

RUN pecl install imagick \
    && docker-php-ext-enable imagick

    RUN pecl install redis \
    && docker-php-ext-enable redis

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/supervisord.conf"]
