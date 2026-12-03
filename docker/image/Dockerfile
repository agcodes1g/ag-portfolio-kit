# Ready-to-run image for trying the app: code and PHP packages are inside. (docker/Dockerfile is the one for development.)
#   docker build -f docker/image/Dockerfile -t portfolio-trial .
FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev libjpeg-dev libfreetype6-dev libwebp-dev libzip-dev libicu-dev unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd zip pdo pdo_mysql opcache exif bcmath intl pcntl \
    && rm -rf /var/lib/apt/lists/*

RUN { \
      echo "opcache.enable=1"; \
      echo "opcache.memory_consumption=128"; \
      echo "opcache.max_accelerated_files=10000"; \
    } > /usr/local/etc/php/conf.d/zz-opcache.ini \
    && { \
      echo "upload_max_filesize=64M"; \
      echo "post_max_size=128M"; \
      echo "memory_limit=256M"; \
      echo "expose_php=Off"; \
    } > /usr/local/etc/php/conf.d/zz-app.ini \
    && a2enmod rewrite headers remoteip

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/image/entrypoint.sh /usr/local/bin/portfolio-start
RUN sed -i 's/\r$//' /usr/local/bin/portfolio-start && chmod +x /usr/local/bin/portfolio-start

WORKDIR /var/www/html
COPY app/composer.json app/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# .dockerignore keeps .env files, local storage content and tests out.
COPY app/ ./
RUN mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --optimize --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80
ENTRYPOINT ["portfolio-start"]
CMD ["apache2-foreground"]
