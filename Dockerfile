FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
      git \
      unzip \
      zip \
      libicu-dev \
      libonig-dev \
      libzip-dev \
      libpng-dev \
      libjpeg62-turbo-dev \
      libfreetype6-dev \
      libxml2-dev \
      libpq-dev \
      default-mysql-client \
      librabbitmq-dev \
      && docker-php-ext-configure gd \
          --with-freetype=/usr/include/ \
          --with-jpeg=/usr/include/ \
      && docker-php-ext-install -j$(nproc) \
          gd \
          pdo \
          pdo_mysql \
          intl \
          zip \
          opcache \
      && pecl install amqp \
      && docker-php-ext-enable amqp \
      && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

COPY apache-symfony.conf /etc/apache2/sites-available/000-default.conf
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

RUN echo "expose_php=Off" > /usr/local/etc/php/conf.d/security.ini

RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
    /etc/apache2/sites-available/*.conf \
    /etc/apache2/apache2.conf \
    /etc/apache2/conf-available/*.conf

RUN sed -i 's/^ServerTokens .*/ServerTokens Prod/' /etc/apache2/conf-available/security.conf \
    && sed -i 's/^ServerSignature .*/ServerSignature Off/' /etc/apache2/conf-available/security.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

ENV APP_ENV=prod

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --optimize-autoloader \
    --no-scripts

COPY . /var/www/html

RUN mkdir -p /var/www/html/var/cache/prod \
    /var/www/html/var/log \
    /var/www/html/var/sessions/prod \
    && chown -R www-data:www-data /var/www/html/var \
    && chmod -R 775 /var/www/html/var

RUN su -s /bin/sh www-data -c \
    "php bin/console cache:clear --env=prod"

EXPOSE 80
