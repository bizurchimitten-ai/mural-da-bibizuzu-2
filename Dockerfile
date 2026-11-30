# syntax=docker/dockerfile:1
#
# Imagem de produção do Mural de Doações (Render).
#
# 3 etapas:
#   1. vendor  → instala as dependências PHP (composer)
#   2. assets  → compila CSS/JS com Vite (precisa do vendor por causa do Flux)
#   3. app     → imagem final: PHP 8.3 + FrankenPHP (servidor web) + código
#
# O banco SQLite NÃO fica na imagem: vive no disco persistente do Render
# (/var/data), que só existe com o container rodando.

ARG PHP_VERSION=8.3

# ---------------------------------------------------------------------------
# Base: FrankenPHP (Caddy + PHP num binário só) com as extensões necessárias
# ---------------------------------------------------------------------------
FROM dunglas/frankenphp:1-php${PHP_VERSION}-bookworm AS base

RUN install-php-extensions \
        bcmath \
        intl \
        opcache \
        pcntl \
        pdo_sqlite \
        zip

# A imagem oficial grava no binário a permissão de abrir portas < 1024
# (cap_net_bind_service). Plataformas como o Render rodam containers sem
# capabilities, e aí o binário nem executa ("Operation not permitted").
# Usamos a porta 10000, então essa permissão não é necessária.
RUN setcap -r /usr/local/bin/frankenphp

WORKDIR /app

# ---------------------------------------------------------------------------
# 1. Dependências PHP
# ---------------------------------------------------------------------------
FROM base AS vendor

# git/unzip: o Composer usa como alternativa se o download direto de um pacote falhar
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./

RUN composer install \
        --no-dev \
        --no-interaction \
        --no-scripts \
        --no-autoloader \
        --prefer-dist

# ---------------------------------------------------------------------------
# 2. Assets (Vite)
# ---------------------------------------------------------------------------
FROM node:22-bookworm-slim AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources
# app.css importa o CSS do Flux e varre views do vendor
COPY --from=vendor /app/vendor ./vendor

RUN npm run build

# ---------------------------------------------------------------------------
# 3. Imagem final
# ---------------------------------------------------------------------------
FROM base AS app

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/var/data/database.sqlite \
    UPLOADS_PATH=/var/data/uploads

# Configuração de produção do PHP + ajustes
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-app.ini"
COPY docker/Caddyfile /etc/caddy/Caddyfile

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build

RUN composer dump-autoload --optimize --classmap-authoritative --no-dev \
    && php artisan package:discover --ansi \
    && rm /usr/bin/composer \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod +x docker/start.sh

# O Render informa a porta pela variável PORT (padrão dele: 10000)
ENV PORT=10000
EXPOSE 10000

CMD ["docker/start.sh"]
