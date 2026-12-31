# Match this to the PHP version composer.lock was made with.
ARG PHP_VERSION=8.4
FROM dunglas/frankenphp:1-php${PHP_VERSION}

# PHP 8.6 images don't include mbstring. On older versions this does nothing.
RUN install-php-extensions mbstring zip @composer
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /app

# Packages first, so changing your own code doesn't download them again.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY . .
RUN composer dump-autoload --no-dev --optimize

# Run as an ordinary user who can write only to storage and the web server's own folders.
RUN useradd --no-create-home app \
    && setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && mkdir -p storage /config/caddy /data/caddy \
    && chown -R app:app storage /config/caddy /data/caddy
USER app

CMD ["sh", "start.sh"]
