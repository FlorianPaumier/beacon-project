ARG PHP_VERSION=8.5
FROM dunglas/frankenphp:php${PHP_VERSION}

# Compiles assets/src while developing the bundle. Nothing runs JavaScript on a server.
COPY --from=oven/bun:1 /usr/local/bin/bun /usr/local/bin/bun

# pcov (coverage) 1.0.12 does not compile on PHP 8.6.
RUN install-php-extensions intl mbstring zip @composer \
    && { php -r 'exit(PHP_VERSION_ID < 80600 ? 0 : 1);' && install-php-extensions pcov || php -r 'exit(PHP_VERSION_ID >= 80600 ? 0 : 1);'; } \
    && apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

ENV COMPOSER_HOME=/opt/composer COMPOSER_ALLOW_SUPERUSER=1
# Flex applies SYMFONY_REQUIRE to every Symfony component, as in CI.
RUN composer global config --no-plugins allow-plugins.symfony/flex true \
    && composer global require --no-interaction symfony/flex

WORKDIR /app

COPY --chmod=755 entrypoint.sh /usr/local/bin/beacon-entrypoint
