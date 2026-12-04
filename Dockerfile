FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    libpng-dev libjpeg-dev libfreetype6-dev libwebp-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) mysqli pdo pdo_mysql gd \
    && a2enmod rewrite \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Allow .htaccess overrides
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# PHP config for Render/Linux parity
COPY docker-php.ini /usr/local/etc/php/conf.d/custom.ini

WORKDIR /var/www/html
COPY . /var/www/html/

# Permisos para uploads (img/) y cache de API
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && mkdir -p /var/www/html/cache \
    && mkdir -p /var/www/html/img \
    && chown -R www-data:www-data /var/www/html/cache /var/www/html/img \
    && chmod -R 775 /var/www/html/cache /var/www/html/img

EXPOSE 80

CMD ["apache2-foreground"]
