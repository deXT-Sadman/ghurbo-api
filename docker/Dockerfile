# Ghurbo API — production image (Render / Railway ready)
# Single-container deploy: php:8.2-cli + built-in server.
FROM php:8.2-cli

# Runtime + build dependencies.
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libzip-dev \
        libonig-dev \
        libsqlite3-dev \
        libpq-dev \
    && docker-php-ext-install -j"$(nproc)" pdo pdo_sqlite pdo_mysql pdo_pgsql zip mbstring bcmath \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Composer (from the official image).
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy the application source.
COPY . .

# Install production dependencies and prepare writable directories.
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chmod -R 0775 storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
