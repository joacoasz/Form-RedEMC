FROM php:8.3-apache

# Extensión para conectarse a MySQL con PDO.
RUN docker-php-ext-install pdo_mysql \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && echo "expose_php = Off" > "$PHP_INI_DIR/conf.d/security.ini"

# Oculta versiones y agrega cabeceras de seguridad a todas las respuestas.
COPY docker/apache/security.conf /etc/apache2/conf-available/zz-security.conf
RUN a2enmod headers && a2enconf zz-security

# Solo public/ queda expuesto por la web; src/ y database/ quedan fuera del alcance del navegador.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Railway indica en qué puerto escuchar mediante la variable PORT (por defecto 80 en local).
ENV PORT=80
RUN sed -ri -e 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
    && sed -ri -e 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf

COPY . /var/www/html/

CMD ["sh", "/var/www/html/docker/start.sh"]
