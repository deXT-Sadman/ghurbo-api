# TODO: placeholder for Render / Railway deployment.
# Base image: php:8.2-fpm (or php:8.2-cli for a single-container deploy).
FROM php:8.2-cli

WORKDIR /var/www/html

# TODO: install PHP extensions, copy app, composer install --no-dev,
#       run migrations, then start the server.

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8000
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
