# syntax=docker/dockerfile:1

# The PHP version comes from PHP_VERSION in .env (8.2, 8.3, 8.4 or 8.5).
ARG PHP_VERSION=8.4

FROM dunglas/frankenphp:1-php${PHP_VERSION} AS base
WORKDIR /app
RUN install-php-extensions @composer opcache apcu intl zip pdo_pgsql pdo_mysql redis
ENV SERVER_NAME=:8000
EXPOSE 8000
COPY <<'CADDY' /etc/frankenphp/Caddyfile
{
	{$CADDY_GLOBAL_OPTIONS}

	frankenphp {
		worker {
			file ./public/index.php
			num {$FRANKENPHP_WORKERS:2}
			{$FRANKENPHP_WORKER_WATCH}
		}
	}
}

{$SERVER_NAME::8000} {
	root * public/
	header -Server
	encode zstd br gzip
	php_server
}
CADDY

# Development: the code is mounted as a volume and workers restart on every change.
FROM base AS dev
ENV APP_ENV=local APP_DEBUG=true FRANKENPHP_WORKER_WATCH=watch
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# Production: dependencies without dev tools, optimised autoloader, no root.
FROM base AS prod
ENV APP_ENV=production APP_DEBUG=false
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY . .
RUN composer install --no-dev --prefer-dist --no-interaction --classmap-authoritative \
    && useradd --no-create-home orbel \
    && chown -R orbel:orbel /data/caddy /config/caddy /app/storage
USER orbel
