FROM php:8.3-apache

# Instal·lem l'extensió zip (per exportar/restaurar còpies completes .zip) i garantim pdo_sqlite
RUN apt-get update && apt-get install -y --no-install-recommends \
        libzip-dev \
    && docker-php-ext-install -j$(nproc) zip \
    && if ! php -m | grep -qi '^pdo_sqlite$'; then \
        apt-get install -y --no-install-recommends libsqlite3-dev \
        && docker-php-ext-install -j$(nproc) pdo_sqlite; \
    fi \
    && rm -rf /var/lib/apt/lists/*

# Apuntem el DocumentRoot d'Apache a /var/www/html/public (bona pràctica MVC: app/, config/ i data/ queden fora de la web)
RUN a2enmod rewrite \
    && echo 'ServerName localhost' > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername \
    && printf '%s\n' \
        '<VirtualHost *:80>' \
        '    ServerName localhost' \
        '    DocumentRoot /var/www/html/public' \
        '    <Directory /var/www/html/public>' \
        '        Options -Indexes +FollowSymLinks' \
        '        AllowOverride All' \
        '        Require all granted' \
        '    </Directory>' \
        '    ErrorLog ${APACHE_LOG_DIR}/error.log' \
        '    CustomLog ${APACHE_LOG_DIR}/access.log combined' \
        '</VirtualHost>' \
        > /etc/apache2/sites-available/000-default.conf

# Límits amplis de pujada i zona horària per a PHP
RUN { \
        echo 'upload_max_filesize = 64M'; \
        echo 'post_max_size = 70M'; \
        echo 'memory_limit = 256M'; \
        echo 'date.timezone = Europe/Madrid'; \
    } > /usr/local/etc/php/conf.d/neusiireads-uploads.ini

WORKDIR /var/www/html

# Copiem tot el projecte MVC
COPY . /var/www/html/

# Configurem l'script d'arrencada (netejant possibles salts de línia Windows CRLF)
COPY entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
