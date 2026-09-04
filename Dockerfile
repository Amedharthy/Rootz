# syntax=docker/dockerfile:1.7

# ---------- Stage 1: Build frontend assets ----------
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json* ./
RUN npm ci --no-audit --no-fund

COPY resources ./resources
COPY public ./public
COPY vite.config.* tsconfig.json components.json ./
COPY .prettierrc* eslint.config.* ./

RUN npm run build

# Satoshi is referenced from resources/css/app.css and emitted as a hashed
# asset by Vite. If the font ever stops being bundled the site still builds,
# deploys and returns 200 -- it just silently falls back to a system sans and
# loses the brand typeface. Fail the build here instead, where it is obvious.
RUN set -eux; \
    ls public/build/assets/Satoshi-Variable-*.woff2 >/dev/null \
    || { echo "ERROR: Satoshi-Variable woff2 missing from the Vite build output" >&2; exit 1; }


# ---------- Stage 2: Install PHP dependencies ----------
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader


# ---------- Stage 3: Runtime ----------
FROM php:8.4-fpm-alpine AS runtime

ENV APP_ENV=production \
    APP_DEBUG=false \
    PHP_OPCACHE_ENABLE=1 \
    PHP_OPCACHE_VALIDATE_TIMESTAMPS=0

# System packages and PHP extensions.
#
# Everything Laravel 12 actually requires -- ctype, dom, fileinfo, filter,
# hash, iconv, json, libxml, mbstring, openssl, pcre, session, tokenizer --
# is already compiled into the official php:8.4-fpm-alpine image, so only
# two things are added here:
#
#   opcache            purely for performance; not a dependency.
#   pdo_pgsql / pgsql  not used today (the site runs without a database) but
#                      kept so that attaching a Postgres resource later is an
#                      environment change rather than an image rebuild.
#
# Deliberately absent: redis, bcmath, intl, pcntl and zip. None are reachable
# from this app's production code path, and dropping them removes the
# `pecl install redis` compile that dominates build time.
RUN set -eux; \
    apk update; \
    apk add --no-cache \
        nginx \
        supervisor \
        bash \
        curl \
        tini \
        tzdata \
        postgresql-libs; \
    apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        postgresql-dev; \
    docker-php-ext-install -j"$(nproc)" \
        opcache \
        pdo_pgsql \
        pgsql; \
    apk del --no-network .build-deps; \
    rm -rf /tmp/* /var/cache/apk/*

# Container config
COPY docker/php/php.ini             /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/php-fpm.conf        /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/nginx/nginx.conf        /etc/nginx/nginx.conf
COPY docker/nginx/default.conf      /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf        /etc/supervisord.conf
COPY docker/entrypoint.sh           /usr/local/bin/entrypoint.sh

RUN set -eux; \
    chmod +x /usr/local/bin/entrypoint.sh; \
    mkdir -p /run/nginx /var/log/supervisor /var/www/html; \
    addgroup -g 1000 -S app 2>/dev/null || true; \
    adduser -u 1000 -S -G app -h /var/www/html app 2>/dev/null || true

WORKDIR /var/www/html

# Application code
COPY --chown=app:app . /var/www/html
COPY --from=vendor --chown=app:app /app/vendor /var/www/html/vendor
COPY --from=assets --chown=app:app /app/public/build /var/www/html/public/build

RUN set -eux; \
    mkdir -p storage/framework/cache storage/framework/sessions storage/framework/testing storage/framework/views storage/logs bootstrap/cache; \
    chown -R app:app storage bootstrap/cache; \
    chmod -R ug+rwX storage bootstrap/cache

EXPOSE 80

ENTRYPOINT ["/sbin/tini", "--", "/usr/local/bin/entrypoint.sh"]
CMD ["supervisord", "-c", "/etc/supervisord.conf"]
