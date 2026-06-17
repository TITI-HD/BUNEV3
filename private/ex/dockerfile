FROM php:8.4-apache

# Installe les dépendances nécessaires
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpng-dev libjpeg-dev libfreetype6-dev libonig-dev libxml2-dev libzip-dev libpq-dev libicu-dev zip unzip git iputils-ping vim-tiny \
    && a2enmod rewrite \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql mysqli pdo_pgsql pgsql mbstring exif pcntl bcmath gd zip intl \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Installe Composer
COPY --from=composer /usr/bin/composer /usr/local/bin/composer

# Configuration du répertoire racine Apache
ENV APACHE_DOCUMENT_ROOT=/var/www/html

# Configuration du répertoire racine Apache
RUN sed -ri 's!^/var/www/html(/)?$!${APACHE_DOCUMENT_ROOT}/!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!^/var/www/!${APACHE_DOCUMENT_ROOT}/!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Lancement du serveur Apache
CMD ["apache2-foreground"]