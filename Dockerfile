FROM php:8.1-fpm-alpine

# ── System dependencies ────────────────────────────────────────────────────────
RUN apk add --no-cache \
        nginx \
        supervisor \
        git \
        curl \
        unzip \
        libzip-dev \
        oniguruma-dev \
        libxml2-dev \
        mysql-client \
    && docker-php-ext-install \
        pdo \
        pdo_mysql \
        mbstring \
        xml \
        zip \
        bcmath \
        pcntl \
        opcache \
    && pecl install redis \
    && docker-php-ext-enable redis

# ── Composer ───────────────────────────────────────────────────────────────────
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# ── Install PHP dependencies ───────────────────────────────────────────────────
# GITLAB_TOKEN diperlukan untuk package private goldenmom/middleware
# Set via Render → Environment → Build → Secret: GITLAB_TOKEN
ARG GITLAB_TOKEN=""

COPY composer.json composer.lock ./

RUN if [ -n "$GITLAB_TOKEN" ]; then \
        git config --global url."https://oauth2:${GITLAB_TOKEN}@gitlab.com/".insteadOf "git@gitlab.com:"; \
    fi \
    && composer install \
        --no-dev \
        --no-scripts \
        --prefer-dist \
        --no-interaction \
    && git config --global --remove-section \
        "url.https://oauth2:${GITLAB_TOKEN}@gitlab.com/" 2>/dev/null || true

# ── Copy source ────────────────────────────────────────────────────────────────
COPY . .

# Jalankan post-install scripts (package:discover) dengan dummy .env
RUN cp .env.example .env \
    && composer dump-autoload --optimize \
    && php artisan package:discover --ansi \
    && rm .env

# ── Permissions ────────────────────────────────────────────────────────────────
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 775 /var/www/html/storage \
    && chmod -R 775 /var/www/html/bootstrap/cache

# ── Nginx, Supervisor, startup ─────────────────────────────────────────────────
COPY docker/nginx.conf      /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/start.sh        /start.sh
RUN chmod +x /start.sh

# Render default port
EXPOSE 8080

CMD ["/start.sh"]
