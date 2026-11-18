# Roparun Radio rundownsysteem
# Eén image voor app, queue-worker en Reverb. Zie docker-compose.yml en README.md.

# --- Frontend (Vite + Tailwind) -------------------------------------------
FROM node:22-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources resources
COPY vite.config.js ./
# Reverb-instellingen worden bij het bouwen in de JavaScript gezet.
ARG VITE_REVERB_APP_KEY=rundown-key
ARG VITE_REVERB_HOST=localhost
ARG VITE_REVERB_PORT=8081
ARG VITE_REVERB_SCHEME=http
ENV VITE_REVERB_APP_KEY=$VITE_REVERB_APP_KEY \
    VITE_REVERB_HOST=$VITE_REVERB_HOST \
    VITE_REVERB_PORT=$VITE_REVERB_PORT \
    VITE_REVERB_SCHEME=$VITE_REVERB_SCHEME
# Tailwind scant ook PHP en vendor-views op klassen.
COPY app app
RUN npm run build

# --- PHP (nginx + php-fpm) ------------------------------------------------
FROM serversideup/php:8.3-fpm-nginx AS app

# Uploads komen in stukjes van een paar MB binnen; 20 MB per verzoek is ruim genoeg.
ENV PHP_OPCACHE_ENABLE=1 \
    PHP_UPLOAD_MAX_FILE_SIZE=20M \
    PHP_POST_MAX_SIZE=25M \
    NGINX_CLIENT_MAX_BODY_SIZE=25M \
    SSL_MODE=off

WORKDIR /var/www/html
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY --chown=www-data:www-data . .
COPY --from=assets --chown=www-data:www-data /app/public/build public/build
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi
