FROM php:8.4-cli-alpine

# Installation des dépendances système
RUN apk add --no-cache $PHPIZE_DEPS git unzip

# Installation de Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Configuration de PHP pour le développement
RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# Installation de Xdebug pour la couverture de code
RUN apk add --no-cache $PHPIZE_DEPS linux-headers \
    && git clone https://github.com/xdebug/xdebug.git /tmp/xdebug \
    && cd /tmp/xdebug \
    && phpize \
    && ./configure \
    && make \
    && make install \
    && docker-php-ext-enable xdebug \
    && rm -rf /tmp/xdebug
#RUN pecl install xdebug \
#    && docker-php-ext-enable xdebug

# Configuration de Xdebug
RUN echo "xdebug.mode=coverage,develop,debug" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini \
    && echo "xdebug.client_host=host.docker.internal" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini \
    && echo "xdebug.start_with_request=yes" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini

# Création du répertoire de travail
WORKDIR /app

# Copie des fichiers de dépendances
COPY composer.json composer.lock* ./

# Installation des dépendances
RUN composer install --no-scripts --no-autoloader

# Copie du reste des fichiers du projet
COPY . .

# Génération de l'autoloader avec les chemins corrects
RUN composer dump-autoload --optimize

# Définition du point d'entrée par défaut
CMD ["php", "-a"] 