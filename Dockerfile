# Use official PHP image with Apache
FROM php:8.2-apache

# Set working directory
WORKDIR /var/www/html

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libicu-dev \
    zip \
    unzip \
    tesseract-ocr \
    tesseract-ocr-eng \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libwebp-dev \
    libxpm-dev \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions (install GD first with all its dependencies)
RUN docker-php-ext-configure gd --enable-gd --with-freetype --with-jpeg --with-webp --with-xpm \
    && docker-php-ext-install -j$(nproc) gd

# Install other PHP extensions
RUN docker-php-ext-install -j$(nproc) pdo pdo_mysql mysqli mbstring exif pcntl bcmath zip intl opcache

# Configure OPcache for maximum performance
RUN echo 'opcache.enable=1\n\
opcache.memory_consumption=256\n\
opcache.interned_strings_buffer=16\n\
opcache.max_accelerated_files=10000\n\
opcache.revalidate_freq=0\n\
opcache.validate_timestamps=0\n\
opcache.save_comments=1\n\
opcache.fast_shutdown=1\n\
opcache.enable_cli=1' > /usr/local/etc/php/conf.d/opcache.ini

# Configure PHP for production performance
RUN echo 'memory_limit=256M\n\
max_execution_time=60\n\
upload_max_filesize=50M\n\
post_max_size=50M\n\
realpath_cache_size=4096K\n\
realpath_cache_ttl=600\n\
expose_php=Off\n\
error_reporting=E_ALL & ~E_DEPRECATED & ~E_STRICT\n\
display_errors=Off\n\
log_errors=On\n\
error_log=/var/log/php_errors.log' > /usr/local/etc/php/conf.d/production.ini

# Enable Apache modules (rewrite + headers for CORS)
RUN a2enmod rewrite headers

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copy application files
COPY . /var/www/html

# Set proper permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 777 /var/www/html/writable

# Install PHP dependencies (allow running as root, increase memory)
# Note: If this fails, run 'composer install' locally before building
ENV COMPOSER_ALLOW_SUPERUSER=1
ENV COMPOSER_MEMORY_LIMIT=-1
RUN if [ -f "composer.lock" ]; then \
        composer install --no-dev --optimize-autoloader --no-interaction || \
        echo "Composer install failed, using existing vendor directory"; \
    fi

# Configure Apache with CORS headers (fully open for any host deployment)
RUN echo '<VirtualHost *:80>\n\
    DocumentRoot /var/www/html/public\n\
    <Directory /var/www/html/public>\n\
        AllowOverride All\n\
        Require all granted\n\
    </Directory>\n\
    # CORS Headers - Allow all origins for dynamic deployment\n\
    Header always set Access-Control-Allow-Origin "*"\n\
    Header always set Access-Control-Allow-Methods "GET, POST, PUT, DELETE, PATCH, OPTIONS"\n\
    Header always set Access-Control-Allow-Headers "*"\n\
    Header always set Access-Control-Expose-Headers "*"\n\
    Header always set Access-Control-Max-Age "86400"\n\
    ErrorLog ${APACHE_LOG_DIR}/error.log\n\
    CustomLog ${APACHE_LOG_DIR}/access.log combined\n\
</VirtualHost>' > /etc/apache2/sites-available/000-default.conf



# Expose port 80
EXPOSE 80

# Start Apache
CMD ["apache2-foreground"]
