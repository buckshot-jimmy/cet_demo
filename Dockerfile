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

# Do not show PHP version in the response headers for security reasons
RUN echo "expose_php=Off" > /usr/local/etc/php/conf.d/security.ini

RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
    /etc/apache2/sites-available/*.conf \
    /etc/apache2/apache2.conf \
    /etc/apache2/conf-available/*.conf

RUN sed -i 's/^ServerTokens .*/ServerTokens Prod/' /etc/apache2/conf-available/security.conf \
 && sed -i 's/^ServerSignature .*/ServerSignature Off/' /etc/apache2/conf-available/security.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./

ENV APP_ENV=prod

RUN composer install --no-dev --no-interaction --no-scripts --prefer-dist

COPY . /var/www/html

RUN mkdir -p var/cache var/log var/sessions \
    && chown -R www-data:www-data /var/www/html

USER www-data

RUN composer dump-autoload --optimize \
    && php bin/console cache:clear --no-warmup \
    && php bin/console cache:warmup

EXPOSE 80
