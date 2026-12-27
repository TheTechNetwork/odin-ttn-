# Node and npm build the web interface, and run the headless browser.
FROM node:24-trixie-slim AS node

FROM php:8.5-fpm-trixie

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        chromium \
        fonts-liberation \
        fonts-noto-color-emoji \
        libicu-dev \
        libzip-dev \
        nginx \
        unzip \
    && docker-php-ext-install intl pcntl pdo_mysql zip \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY --from=node /usr/local/bin/node /usr/local/bin/
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/

# Chrome's own sandbox can't start under Docker's default security profile.
ENV BROWSER_CHROME_PATH=/usr/bin/chromium \
    BROWSER_NO_SANDBOX=true \
    PUPPETEER_SKIP_DOWNLOAD=true

WORKDIR /var/www

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction

COPY package.json package-lock.json ./
RUN npm ci

COPY . .

# The browser and the image comparison run on Node, so their packages stay in the image.
RUN composer dump-autoload --no-dev --optimize \
    && npm run build \
    && npm prune --omit=dev \
    && php artisan storage:link \
    && cp -r storage /opt/storage \
    && chown -R www-data:www-data bootstrap/cache storage /opt/storage

COPY docker/odin.conf /etc/nginx/sites-available/default

EXPOSE 80
STOPSIGNAL SIGTERM

ENTRYPOINT ["/var/www/docker/entrypoint.sh"]
