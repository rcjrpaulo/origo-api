# Development image: PHP 8.6 (CLI) + Composer, with the extensions Laravel needs.
FROM php:8.6-cli AS base

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libonig-dev \
    && docker-php-ext-install mbstring pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]

# Same image with the pcov extension, used only to measure test coverage:
#   docker build --target coverage -t origo-api-coverage .
FROM base AS coverage

# The latest published pcov (1.0.12) does not compile on PHP 8.6; this is the commit of the
# develop branch (1.0.13-dev) that does.
ARG PCOV_REF=3795c08561d69ca7f55f693492de59a65a6a182d

RUN apt-get update \
    && apt-get install -y --no-install-recommends $PHPIZE_DEPS \
    && git clone https://github.com/krakjoe/pcov.git /tmp/pcov \
    && cd /tmp/pcov && git checkout --quiet "$PCOV_REF" \
    && phpize && ./configure --enable-pcov && make -j"$(nproc)" && make install \
    && docker-php-ext-enable pcov \
    && rm -rf /tmp/pcov /var/lib/apt/lists/*

CMD ["composer", "test:coverage"]
