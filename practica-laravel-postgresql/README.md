# Integración de Laravel con PostgreSQL

Autor: Víctor Hugo Zambrano Martínez.

## Entorno
- Laravel y PHP en Windows.
- PostgreSQL 18.7 en Ubuntu sobre WSL 2.
- Servidor: 172.24.100.118, puerto 5432.
- Base: practica_laravel.
- Usuario exclusivo: laravel_victor, sin privilegios de superusuario.

## Configuración de PostgreSQL
En postgresql.conf:
listen_addresses = '*'

En pg_hba.conf:
host practica_laravel laravel_victor 172.24.96.1/32 scram-sha-256

Reiniciar PostgreSQL después de configurar los archivos.

## Ejecución de Laravel
1. Instalar dependencias con composer install.
2. Copiar .env.example como .env.
3. Configurar la IP y contraseña reales en .env.
4. Ejecutar:
   php artisan config:clear
   php artisan key:generate
   php artisan migrate
   php artisan migrate:status

## Resultado verificado
Las 11 migraciones finalizaron correctamente y crearon 26 tablas.
La conexión desde Laravel se verificó con el controlador pgsql.
Las tablas se comprobaron directamente mediante psql.

## Observaciones
La aplicación se reutilizó del módulo Laravel de ILIA en una copia independiente.
Las direcciones IP pueden cambiar al reiniciar WSL.
Las contraseñas, dependencias y archivos de base de datos no se incluyen.
