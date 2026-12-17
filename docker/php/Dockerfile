FROM php:8.5-fpm

RUN apt-get update && apt-get install -y --no-install-recommends git unzip libzip-dev libicu-dev \
    && docker-php-ext-install pdo_mysql zip bcmath pcntl intl \
    && pecl install redis && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Dependências instaladas no build: a etapa fica em cache enquanto o composer.lock não mudar,
# e a gravação dos arquivos acontece no sistema de arquivos do Linux do Docker, que é rápido.
# Os scripts do Composer (package:discover) precisam do código e rodam no serviço setup.
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts \
    && rm composer.json composer.lock
