FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev && docker-php-ext-install pdo_pgsql && a2enmod rewrite headers && rm -rf /var/lib/apt/lists/*
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf
COPY . /var/www/html
RUN printf '<Directory /var/www/html/public>\nOptions -Indexes\nAllowOverride All\nRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/app-root.conf && a2enconf app-root && chown -R www-data:www-data /var/www/html
EXPOSE 80
