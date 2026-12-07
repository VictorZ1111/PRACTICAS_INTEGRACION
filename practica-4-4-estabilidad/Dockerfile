# API Laravel: dependencias instaladas con el mismo PHP que ejecuta el servicio.
FROM php:8.3-cli
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
       ca-certificates unzip libxml2-dev libonig-dev libsqlite3-dev libpq-dev \
    && docker-php-ext-install -j"$(nproc)" dom mbstring pdo_sqlite pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /app
COPY . .
RUN mkdir -p storage/framework/cache/data storage/framework/sessions \
       storage/framework/views storage/logs bootstrap/cache \
    && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && find app routes -type f -name '*.php' -print0 | xargs -0 -n 1 php -l \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
EXPOSE 8000
# Servidor HTTP para laboratorio. El acceso del cliente pasa por NGINX.
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
