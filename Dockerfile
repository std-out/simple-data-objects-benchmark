FROM php:8.5-cli-alpine

RUN apk add --no-cache git unzip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# php:*-cli-alpine ships opcache disabled for the CLI SAPI and JIT off by
# default — without this, the benchmark measures the Zend interpreter, not
# the compiled/OPcache-warmed path the article's numbers describe.
RUN { \
    echo 'opcache.enable=1'; \
    echo 'opcache.enable_cli=1'; \
    echo 'opcache.jit=tracing'; \
    echo 'opcache.jit_buffer_size=64M'; \
    echo 'opcache.file_update_protection=0'; \
    } > /usr/local/etc/php/conf.d/opcache-cli.ini

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

ARG SDO_PREVIOUS=3.7.1
ENV SDO_PREVIOUS=${SDO_PREVIOUS}
RUN git clone --quiet --depth 1 --branch v${SDO_PREVIOUS} https://github.com/std-out/simple-data-objects /opt/sdo-previous

COPY . .
RUN composer dump-autoload \
    && php artisan csv:sample storage/users.csv --rows=100000 \
    && php artisan xml:sample storage/offers.xml --nodes=100000 \
    && chmod -R a+rwX storage bootstrap/cache

CMD ["php", "artisan", "list", "benchmark"]
