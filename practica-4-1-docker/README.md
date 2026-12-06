# Práctica individual 4.1 — API Laravel en dos contenedores

Autor: Victor Zambrano Martínez. Aplicación independiente de ILIA.
Se reutiliza el esqueleto de la práctica 3.4 en otra carpeta; su implementación
original queda intacta. En esta carpeta la API expone únicamente GET /api/health.

## Contrato

GET /api/health responde HTTP 200 con {"status":"ok"}.
X-Instance-Name identifica la etiqueta recibida por entorno y
X-Container-Hostname identifica el hostname del proceso/contenedor.
Es una comprobación de vida HTTP, no un diagnóstico de base de datos.

## Preparación y comprobación local PRIMERO

Copiar solo los archivos versionados de practica-3-4-eventos a practica-4-1-docker;
no copiar vendor, SQLite ni .env. Aplicar después este paquete sobre la carpeta nueva.
Desde la carpeta nueva:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan config:clear
php artisan route:clear
php artisan serve --host=localhost --port=8030
```

En otra terminal:

```powershell
curl.exe -i http://localhost:8030/api/health
```

Capturar HTTP 200, status ok e identificador local. No se necesita npm ni migrar
para este endpoint. Conservar phpunit.xml solo como parte del esqueleto: los tests
de la práctica 3.4 no corresponden a esta API, cuya ruta es health.

## Dockerfile comentado y dependencias

El Dockerfile incluido comenta cada bloque. Parte de php:8.3-cli, instala DOM,
mbstring y pdo_sqlite y copia el ejecutable de Composer desde composer:2. Composer
se ejecuta sobre el PHP de runtime con composer.lock y --no-dev; no se copia el
vendor de Windows. EXPOSE 8000 documenta el puerto interno, no lo publica.
artisan serve escucha en 0.0.0.0 dentro del contenedor, solo para el laboratorio.

.dockerignore excluye .env y .env.*, vendor, datos y cachés antes de enviar el
contexto al constructor. .gitignore también excluye .env.docker; el ejemplo de
configuración sí se versiona y no contiene claves reales.

## Variables al ejecutar

```powershell
Copy-Item .env.docker.example .env.docker
$claveDocker = php -r "echo 'base64:'.base64_encode(random_bytes(32));"
$contenidoDocker = Get-Content .env.docker -Raw
$contenidoDocker = $contenidoDocker.Replace('APP_KEY=', "APP_KEY=$claveDocker")
[System.IO.File]::WriteAllText(
    (Join-Path $PWD '.env.docker'), $contenidoDocker,
    [System.Text.UTF8Encoding]::new($false)
)
Remove-Variable claveDocker, contenidoDocker
```

No mostrar .env.docker en capturas. Las variables se suministran con --env-file al
crear el contenedor. INSTANCE_NAME se asigna con -e por instancia, no en la imagen.
LOG_CHANNEL=stderr dirige el log a docker logs. Cache y sesión usan array para no
necesitar tablas. DB_DATABASE=:memory: es efímero; health no consulta ni almacena datos.
Para datos de negocio persistentes haría falta una BD externa o volúmenes; no se
confunde la conservación del código en la imagen con persistencia de datos.

## Construir y arrancar las dos instancias

```powershell
docker build -t is803-api:v1 .
docker images is803-api

docker run -d --name is803-api-a --env-file .env.docker -e INSTANCE_NAME=api-a -p 127.0.0.1:8031:8000 is803-api:v1
docker run -d --name is803-api-b --env-file .env.docker -e INSTANCE_NAME=api-b -p 127.0.0.1:8032:8000 is803-api:v1

docker ps --filter ancestor=is803-api:v1
curl.exe -i --max-time 10 http://localhost:8031/api/health
curl.exe -i --max-time 10 http://localhost:8032/api/health

docker inspect --format '{{.Name}} imagen={{.Image}} hostname={{.Config.Hostname}}' is803-api-a is803-api-b
```

Ambas instancias deben responder 200 con el mismo JSON, pero etiquetas y hostnames
distintos. inspect debe mostrar el MISMO ID de imagen en ambas; las etiquetas
api-a y api-b se inyectan al ejecutar la misma imagen.
Si un nombre ya existe, inspeccionarlo antes de eliminarlo. No usar limpieza global.

## Detener solo A

```powershell
docker stop is803-api-a
curl.exe -i --max-time 5 http://localhost:8031/api/health
curl.exe -i --max-time 5 http://localhost:8032/api/health
docker ps -a --filter ancestor=is803-api:v1
```

Resultado que se debe COMPROBAR (no se incluyen salidas fabricadas): 8031 deja de
atender; 8032 continúa con HTTP 200 y X-Instance-Name api-b. Un error de conexión
no es una respuesta HTTP 500. El estado de A será Exited y B seguirá Up.
Puede iniciarse otra vez A con docker start is803-api-a para repetir la prueba.

## Qué demuestra

Hay dos instancias con procesos y ciclos de vida separados, ejecutando la misma
imagen. Detener una no detiene la otra. No demuestra balanceo, conmutación automática,
alta disponibilidad ante caída del anfitrión ni máquinas virtuales con kernels propios.
Los puertos 8031/8032 son del anfitrión y ambos se traducen al 8000 de su contenedor.
No hay montaje del código local en docker run: se ejecuta el código empaquetado.

## Evidencias del PDF

1. Identificación del estudiante y health local antes de Docker.
2. Dockerfile comentado; explicar Composer, PHP/extensiones, usuario y puerto.
3. Construcción/imagen y ambas instancias activas.
4. Respuestas de 8031 y 8032 antes de detener A, con sus headers identificadores.
5. Comando stop y comprobación posterior: A falla por conexión y B responde 200.
6. Conclusión sobre el aislamiento y enlace a main tras integrar el PR.

El paquete fue preparado para ejecutar y capturar estas pruebas en el equipo del
estudiante; no incluye una afirmación de build exitoso ni resultados inventados.
