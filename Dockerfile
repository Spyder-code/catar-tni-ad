FROM php:8.5.12-cli AS vendor

WORKDIR /app

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libzip-dev \
    libcurl4-openssl-dev \
    libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j1 pdo_mysql mbstring exif bcmath gd zip curl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

# ─── Production stage ────────────────────────────────────────────────────────
FROM php:8.5.12-apache

WORKDIR /var/www/html

RUN apt-get update && apt-get install -y \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libzip-dev \
    libcurl4-openssl-dev \
    libonig-dev \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j1 pdo_mysql mbstring exif bcmath gd zip curl \
    && rm -rf /var/lib/apt/lists/*

# Enable rewrite + headers module
RUN a2enmod rewrite headers

# Limit PHP: import data pokok (~8.000 baris Excel) butuh memori lebih besar.
# Terukur: file 7.800 baris gagal di memory_limit 128M (PhpSpreadsheet memuat
# seluruh sheet), sedangkan dengan chunk reading 1.000 baris puncaknya ~82MB.
# upload_max_filesize 2M juga terlalu kecil untuk file Excel data pokok.
RUN { \
        echo 'memory_limit = 256M'; \
        echo 'upload_max_filesize = 20M'; \
        echo 'post_max_size = 32M'; \
        echo 'max_execution_time = 0'; \
        echo 'max_input_time = 300'; \
    } > /usr/local/etc/php/conf.d/zz-app-limits.ini

# Tulis virtual host config secara eksplisit (lebih reliable dari sed)
RUN echo '<VirtualHost *:80>\n\
    DocumentRoot /var/www/html/public\n\
    <Directory /var/www/html/public>\n\
        Options Indexes FollowSymLinks\n\
        AllowOverride All\n\
        Require all granted\n\
    </Directory>\n\
    ErrorLog ${APACHE_LOG_DIR}/error.log\n\
    CustomLog ${APACHE_LOG_DIR}/access.log combined\n\
</VirtualHost>' > /etc/apache2/sites-available/000-default.conf

# Salin aplikasi
COPY --from=vendor /app/vendor ./vendor
COPY . .

# Buat semua direktori yang dibutuhkan Laravel dan set permission
RUN mkdir -p storage/logs \
        storage/framework/views \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/testing \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 80

CMD ["apache2-foreground"]
