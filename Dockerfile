# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# base: PHP runtime + extensions + Composer. Shared by every other stage.
# ---------------------------------------------------------------------------
FROM php:8.4-cli-bookworm AS base

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip sqlite3 libicu-dev libzip-dev $PHPIZE_DEPS \
    && docker-php-ext-install intl zip pcntl \
    && pecl install pcov \
    && docker-php-ext-enable pcov \
    && apt-get purge -y --auto-remove $PHPIZE_DEPS \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# The container runs as the host user (see compose.yaml), who has no home dir.
ENV HOME=/tmp \
    COMPOSER_HOME=/tmp/composer \
    npm_config_cache=/tmp/npm-cache

WORKDIR /app

# ---------------------------------------------------------------------------
# dev: base + Node 22 for Vite / npm. Used by `make` locally (code is mounted).
# ---------------------------------------------------------------------------
FROM base AS dev

COPY --from=node:22-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

EXPOSE 8000 5173
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]

# ---------------------------------------------------------------------------
# ci: self-contained image with dependencies and built assets baked in.
# Proves the project builds from a clean checkout; used by the CI e2e job.
# ---------------------------------------------------------------------------
FROM dev AS ci

COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --no-scripts --prefer-dist

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY . .
RUN composer dump-autoload --optimize \
    && npm run build \
    && cp -n .env.example .env \
    && php artisan key:generate --force \
    && touch database/database.sqlite \
    && php artisan migrate --force --seed \
    && chmod -R a+rwX storage bootstrap/cache database

ENV PHP_CLI_SERVER_WORKERS=4
