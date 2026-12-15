# Laboratorio INTENCIONALMENTE VULNERABLE. Solo para uso local.
FROM composer:2 AS build
WORKDIR /build
RUN composer create-project laravel/laravel:^12.0 app --prefer-dist --no-interaction --no-progress
COPY src/ /build/app/
RUN cd app && composer dump-autoload --optimize --no-interaction

FROM php:8.4-cli-alpine
WORKDIR /app
COPY --from=build /build/app /app
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN sed -i -E 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/; /^#? *DB_DATABASE=/d; s/^QUEUE_CONNECTION=.*/QUEUE_CONNECTION=database/' .env \
 && echo 'DB_DATABASE=/app/storage/lab/lab.sqlite' >> .env \
 && mkdir -p storage/lab \
 && chown -R www-data:www-data storage bootstrap/cache
USER www-data
ENTRYPOINT ["entrypoint"]
# php -S directo: "artisan serve" no pasa variables como LAB_MODE al servidor hijo.
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public", "public/index.php"]
