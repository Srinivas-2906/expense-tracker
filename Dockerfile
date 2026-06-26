FROM php:8.3-apache-bookworm

RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite headers

RUN sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html

EXPOSE 8080
CMD ["apache2-foreground"]
