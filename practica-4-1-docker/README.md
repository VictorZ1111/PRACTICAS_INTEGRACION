# Práctica 4.1 · API Laravel en dos contenedores Docker

**Autor:** Víctor Hugo Zambrano Martínez  
**Asignatura:** Integración de Sistemas  
**Tecnologías:** Laravel 12, PHP 8.3 en Docker y Composer 2.

## Objetivo

Construir una imagen de la API y ejecutar dos contenedores con puertos diferentes en el equipo anfitrión. Consultar el endpoint de salud en ambos y detener una instancia para comprobar que la otra continúa respondiendo.

## Archivos principales

| Archivo | Función |
|---|---|
| [Dockerfile](Dockerfile) | Define la imagen de PHP, las extensiones, las dependencias y el comando de arranque. |
| [.dockerignore](.dockerignore) | Excluye configuración privada, credenciales, dependencias locales y datos del contexto de construcción. |
| [.env.docker.example](.env.docker.example) | Plantilla de variables para ejecutar los contenedores. |
| [routes/api.php](routes/api.php) | Define GET /api/health y las cabeceras de identificación. |

La aplicación conserva archivos del esqueleto de la práctica 3.4, pero su API expone únicamente `GET /api/health`. Los tests de solicitudes heredados corresponden a la práctica anterior; la verificación de esta práctica se realiza mediante las peticiones HTTP descritas aquí.

## Requisitos

- Docker Desktop con motor de contenedores Linux activo.
- PHP 8.2 o superior, Composer 2 y extensiones compatibles para la comprobación local.
- PowerShell y `curl.exe`.
- Puertos locales 8030, 8031 y 8032 disponibles.

## Comprobación local previa a Docker

Desde la raíz del repositorio:

```powershell
cd .\practica-4-1-docker
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

En una instalación nueva:

```powershell
php artisan key:generate
```

Iniciar el servidor:

```powershell
php artisan config:clear
php artisan route:clear
php artisan serve --host=localhost --port=8030
```

En otra terminal:

```powershell
curl.exe -i http://localhost:8030/api/health
```

La ejecución local documentada respondió HTTP 200 y `{"status":"ok"}`, con `X-Instance-Name: local`. Este endpoint comprueba que Laravel atiende HTTP; no consulta la base de datos ni requiere migraciones.

## Construcción de la imagen

El Dockerfile utiliza `php:8.3-cli`, instala DOM, mbstring y pdo_sqlite y copia Composer desde `composer:2`. Las dependencias se instalan dentro de la imagen desde `composer.lock`, con `--no-dev` y autoload optimizado.

La aplicación se ejecuta como `www-data`. `EXPOSE 8000` documenta el puerto interno; la publicación de puertos se realiza mediante `docker run -p`. El servidor escucha en `0.0.0.0:8000` dentro del contenedor. Se utiliza `artisan serve` para este laboratorio.

`.dockerignore` excluye `.env`, `.env.*`, credenciales, `vendor`, bases locales, logs y otros archivos generados. La configuración privada se proporciona al arrancar y no se incorpora a la imagen.

## Configuración del entorno de ejecución

Desde la carpeta de esta práctica, crear `.env.docker` únicamente en la preparación inicial:

```powershell
if (-not (Test-Path .env.docker)) {
    Copy-Item .env.docker.example .env.docker
    $claveDocker = php -r "echo 'base64:'.base64_encode(random_bytes(32));"
    $contenidoDocker = Get-Content .env.docker -Raw
    $contenidoDocker = $contenidoDocker.Replace('APP_KEY=', "APP_KEY=$claveDocker")
    [System.IO.File]::WriteAllText(
        (Join-Path $PWD '.env.docker'), $contenidoDocker,
        [System.Text.UTF8Encoding]::new($false)
    )
    Remove-Variable claveDocker, contenidoDocker
}
```

Si ya existe, conservar su configuración y comprobar que tenga una clave válida sin publicarla. Este archivo está ignorado por Git y no debe incluirse en capturas.

| Variable | Uso |
|---|---|
| APP_KEY | Clave generada localmente y recibida mediante --env-file. |
| INSTANCE_NAME | Etiqueta api-a o api-b, asignada con -e al crear cada instancia. |
| LOG_CHANNEL=stderr | Permite consultar los registros mediante docker logs. |
| SESSION_DRIVER=array y CACHE_STORE=array | Evitan requerir tablas para sesión y caché. |
| DB_CONNECTION=sqlite y DB_DATABASE=:memory: | Configuración efímera; el endpoint de salud no almacena datos. |

## Arrancar dos contenedores de la misma imagen

Ejecutar desde esta carpeta:

```powershell
docker build -t is803-api:v1 .
docker images is803-api

docker run -d --name is803-api-a --env-file .env.docker -e INSTANCE_NAME=api-a -p 127.0.0.1:8031:8000 is803-api:v1
docker run -d --name is803-api-b --env-file .env.docker -e INSTANCE_NAME=api-b -p 127.0.0.1:8032:8000 is803-api:v1

docker ps -a --filter "name=is803-api-"
docker inspect --format '{{.Name}} imagen={{.Image}} hostname={{.Config.Hostname}}' is803-api-a is803-api-b
```

Los comandos `docker run` crean contenedores nuevos. Si los nombres ya existen, consultar su estado antes de repetirlos; para volver a arrancar los contenedores existentes se utiliza `docker start is803-api-a is803-api-b`.

Ambas instancias deben mostrar el mismo ID de imagen en `docker inspect`, aunque sus nombres y hostnames sean distintos. El filtro por nombre también permite encontrarlas si la etiqueta de la imagen cambia tras una reconstrucción.

| Instancia | Contenedor | Puerto anfitrión | Puerto interno |
|---|---|---:|---:|
| A | is803-api-a | 8031 | 8000 |
| B | is803-api-b | 8032 | 8000 |

## Consultar ambas instancias

```powershell
curl.exe -i --max-time 10 http://localhost:8031/api/health
curl.exe -i --max-time 10 http://localhost:8032/api/health
```

En la ejecución documentada, ambas direcciones respondieron HTTP 200 con `{"status":"ok"}`. Las cabeceras permitieron distinguirlas:

| Instancia | X-Instance-Name | X-Container-Hostname observado |
|---|---|---|
| A | api-a | 7c478a948761 |
| B | api-b | 28e8c8b00e66 |

Los hostnames anteriores corresponden a los contenedores utilizados en la demostración y pueden cambiar al recrearlos.

## Detener A y comprobar B

```powershell
docker stop is803-api-a
curl.exe -i --max-time 5 http://localhost:8031/api/health
curl.exe -i --max-time 5 http://localhost:8032/api/health
docker ps -a --filter "name=is803-api-"
```

Resultado observado:

| Comprobación | Antes de detener A | Después de detener A |
|---|---|---|
| localhost:8031/api/health | HTTP 200; api-a | Error de conexión de curl; A detenido. |
| localhost:8032/api/health | HTTP 200; api-b | HTTP 200; B continúa activo. |

La dirección de A dejó de aceptar conexiones; no devolvió un error HTTP 500. Docker mostró A en estado `Exited` y B en estado `Up`. A puede iniciarse de nuevo con `docker start is803-api-a`.

## Interpretación del resultado

La prueba demuestra que dos contenedores creados a partir de una imagen tienen procesos y ciclos de vida separados: detener uno no detiene el otro. Sus puertos internos pueden coincidir porque cada contenedor tiene su propio espacio de red.

Ambos comparten el mismo equipo anfitrión. Esta prueba no implementa balanceo ni conmutación automática, y no demuestra disponibilidad ante una caída de ese equipo. Tampoco incorpora persistencia de datos de negocio; el endpoint evaluado es una comprobación de vida HTTP.

[Consultar esta práctica en main](https://github.com/VictorZ1111/PRACTICAS_INTEGRACION/tree/main/practica-4-1-docker)
