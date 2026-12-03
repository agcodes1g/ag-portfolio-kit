# AG Portfolio: PHP 8.3 + Apache (dev image; pin an exact patch tag before shipping)
FROM php:8.3-apache

# System libraries and PHP extensions (gd/exif for images, zip for exports, intl/bcmath for formatting and maths)
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev libjpeg-dev libfreetype6-dev libwebp-dev libzip-dev libicu-dev \
        git unzip curl ca-certificates gnupg \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd zip pdo pdo_mysql opcache exif bcmath intl pcntl \
    && rm -rf /var/lib/apt/lists/*

# Node 20 (Vite + Tailwind build runs inside the container)
RUN mkdir -p /etc/apt/keyrings \
    && curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key | gpg --dearmor -o /etc/apt/keyrings/nodesource.gpg \
    && echo "deb [signed-by=/etc/apt/keyrings/nodesource.gpg] https://deb.nodesource.com/node_20.x nodistro main" > /etc/apt/sources.list.d/nodesource.list \
    && apt-get update && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

# PHP settings: OPcache with live reload for development, upload limits
RUN { \
      echo "opcache.enable=1"; \
      echo "opcache.memory_consumption=128"; \
      echo "opcache.max_accelerated_files=10000"; \
      echo "opcache.validate_timestamps=1"; \
      echo "opcache.revalidate_freq=2"; \
    } > /usr/local/etc/php/conf.d/zz-opcache.ini \
    && { \
      echo "upload_max_filesize=64M"; \
      echo "post_max_size=128M"; \
      echo "memory_limit=256M"; \
      echo "expose_php=Off"; \
    } > /usr/local/etc/php/conf.d/zz-app.ini

# Apache: mod_rewrite for Laravel, mod_headers for security headers, mod_remoteip for the reverse proxy
RUN a2enmod rewrite headers remoteip

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

COPY ./docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY ./docker/entrypoint.sh /usr/local/bin/agportfolio-entrypoint
RUN chmod +x /usr/local/bin/agportfolio-entrypoint

# The application code is bind-mounted from ./app (see docker-compose.yml), not copied into the image.
EXPOSE 80

ENTRYPOINT ["agportfolio-entrypoint"]
CMD ["apache2-foreground"]
