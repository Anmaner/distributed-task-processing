FROM php:8.4-cli

# Розширення: amqp (RabbitMQ), redis (кеш і блокування), pdo_pgsql (PostgreSQL), pcntl (коректна зупинка воркерів)
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip librabbitmq-dev libpq-dev \
    && printf "\n" | pecl install amqp redis \
    && docker-php-ext-enable amqp redis \
    && docker-php-ext-install pdo_pgsql pcntl opcache \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini

WORKDIR /app

COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-interaction --no-scripts --prefer-dist

COPY . .
RUN composer dump-autoload --optimize \
    && mkdir -p var && APP_ENV=prod APP_DEBUG=0 php bin/console cache:warmup \
    && chmod -R 777 var

EXPOSE 8000
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]
