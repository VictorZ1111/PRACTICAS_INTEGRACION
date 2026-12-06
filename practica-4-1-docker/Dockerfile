# Misma base PHP 8.3 para instalar dependencias y ejecutar la API.
FROM php:8.3-cli

# Extensiones de Laravel y sus dependencias: DOM, mbstring y SQLite.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates unzip libxml2-dev libonig-dev libsqlite3-dev \
    && docker-php-ext-install -j"$(nproc)" dom mbstring pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

# Copiar solo el ejecutable de Composer; instala usando ESTE PHP y sus extensiones.
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /app

# .dockerignore excluye .env, credenciales, vendor y bases locales.
COPY . .

# Instalar las versiones fijadas en composer.lock, sin herramientas de desarrollo.
RUN mkdir -p storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache \
    && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && chown -R www-data:www-data storage bootstrap/cache

# Usuario sin privilegios. Variables y APP_KEY se proporcionan al ejecutar.
USER www-data

# Puerto interno; el anfitrión publicará 8031 o 8032 según la instancia.
EXPOSE 8000

# Servidor exclusivamente de laboratorio; no es un despliegue de producción.
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
