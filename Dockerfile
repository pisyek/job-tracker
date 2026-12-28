# PHP and its web server in one image (FrankenPHP)
FROM dunglas/frankenphp:1-php8.5

# Extra PHP extensions: MySQL, Redis, queues, Composer
RUN install-php-extensions pdo_mysql redis pcntl zip intl bcmath opcache gd exif sockets

# Composer, copied from its official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Plain HTTP on port 8000 inside the container
ENV SERVER_NAME=:8000

WORKDIR /app
