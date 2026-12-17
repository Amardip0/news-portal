FROM php:8.3-apache

RUN apt-get update && apt-get install -y \
    libpng-dev libjpeg-dev libfreetype6-dev libonig-dev unzip git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) mysqli pdo_mysql mbstring gd \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . /var/www/html

# Ensure writable upload & runtime log directories
RUN mkdir -p /var/www/html/uploads/news /var/www/html/uploads/articles /var/www/html/uploads/profiles /var/www/html/uploads/authors /var/www/html/logs \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/logs

# Install Composer PHPMailer dependencies if vendor missing
RUN if [ ! -d "/var/www/html/vendor" ] && [ -f "/var/www/html/composer.json" ]; then \
      curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer && \
      composer install --no-dev --optimize-autoloader --no-interaction; \
    fi

# Bind Apache dynamically to cloud $PORT (Render / Railway)
CMD ["sh", "-c", "PORT_TO_USE=${PORT:-80}; sed -ri \"s/Listen 80/Listen ${PORT_TO_USE}/\" /etc/apache2/ports.conf; sed -ri \"s/:80/:${PORT_TO_USE}/\" /etc/apache2/sites-available/000-default.conf; apache2-foreground"]
