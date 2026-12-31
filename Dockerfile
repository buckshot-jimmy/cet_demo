FROM dunglas/frankenphp:1.14.2-php8.4

RUN apt-get update && apt-get install -y --no-install-recommends \
      git \
      unzip \
      procps \
      default-mysql-client \
      && rm -rf /var/lib/apt/lists/*

RUN install-php-extensions \
      gd \
      pdo_mysql \
      intl \
      zip \
      opcache \
      amqp

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && echo "expose_php=Off" > /usr/local/etc/php/conf.d/security.ini

RUN sed -i 's/{\$SERVER_NAME} {/{\$SERVER_NAME} {\n\theader -Server/' /etc/frankenphp/Caddyfile

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

ENV APP_ENV=prod
ENV SERVER_NAME=:80

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --optimize-autoloader \
    --no-scripts

COPY . /app

RUN composer dump-autoload --optimize --no-dev --classmap-authoritative \
    && composer run-script post-install-cmd --no-interaction

RUN mkdir -p /app/var/cache \
    /app/var/log \
    /app/var/sessions \
    /app/tmp/mpdf \
    && chown -R www-data:www-data /app/var /app/tmp

RUN su -s /bin/sh www-data -c \
    "php bin/console cache:clear --env=prod"

EXPOSE 80
