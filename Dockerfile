# Imagem de desenvolvimento: PHP 8.6 (CLI) + Composer, com as extensões que o Laravel precisa.
FROM php:8.6-cli AS base

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libonig-dev \
    && docker-php-ext-install mbstring pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]

# Mesma imagem com a extensão pcov, usada só para medir a cobertura dos testes:
#   docker build --target coverage -t origo-api-coverage .
FROM base AS coverage

# A última versão publicada do pcov (1.0.12) não compila no PHP 8.6; este é o commit do
# branch develop (1.0.13-dev) que compila.
ARG PCOV_REF=3795c08561d69ca7f55f693492de59a65a6a182d

RUN apt-get update \
    && apt-get install -y --no-install-recommends $PHPIZE_DEPS \
    && git clone https://github.com/krakjoe/pcov.git /tmp/pcov \
    && cd /tmp/pcov && git checkout --quiet "$PCOV_REF" \
    && phpize && ./configure --enable-pcov && make -j"$(nproc)" && make install \
    && docker-php-ext-enable pcov \
    && rm -rf /tmp/pcov /var/lib/apt/lists/*

CMD ["composer", "test:coverage"]
