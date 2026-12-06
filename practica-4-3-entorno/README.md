# Practica 4.3 · Configuracion de un entorno de cinco componentes

**Autor:** Victor Hugo Zambrano Martinez  
**Asignatura:** Integracion de Sistemas  
**Tecnologias:** Docker Compose, NGINX, Laravel 12, PHP 8.3 y PostgreSQL 17.

## Objetivo y alcance

Simular cinco responsabilidades independientes mediante contenedores: cliente, proxy inverso, backend Laravel, PostgreSQL y servidor de archivos. Validar NGINX y comprobar desde el cliente los accesos HTTP permitidos y la restriccion del puerto de la base de datos.

Este entorno es independiente de ILIA y de las practicas anteriores. El cliente es un contenedor de herramientas de comprobacion; no es una interfaz grafica. Los cinco servicios se ejecutan en un mismo equipo y se comunican mediante redes de Docker. No representa cinco equipos fisicos ni una infraestructura de produccion.

## Arquitectura y puertos

```mermaid
flowchart TD
    C["Cliente: curl y netcat"] -->|"HTTP 8080: /api/health"| P["Proxy NGINX"]
    P -->|"HTTP 8000"| B["Backend Laravel"]
    B -->|"TCP 5432: SELECT 1"| D["PostgreSQL"]
    C -->|"HTTP 80: /evidencia.txt"| F["Servidor de archivos"]
```

El cliente no comparte una red con PostgreSQL. La prueba negativa usa la IP real de la base para comprobar la restriccion TCP sin depender de un fallo de resolucion del nombre.

| Servicio | Redes | Puerto interno | Publicacion en el anfitrion |
|---|---|---:|---|
| cliente | frontal | Ninguno | Ninguna |
| proxy | frontal, api | 8080 | 127.0.0.1:8040 |
| backend | api, datos | 8000 | Ninguna |
| db | datos | 5432 | Ninguna |
| archivos | frontal | 80 | 127.0.0.1:8041 |

Las redes api y datos se declaran con internal: true. Solo el proxy comparte la red api con Laravel; solo Laravel comparte la red datos con PostgreSQL. La base no publica puertos del anfitrion. Los accesos HTTP publicados se vinculan a localhost.

El proxy depende del backend para resolver las peticiones de API. PostgreSQL debe estar disponible para las consultas de Laravel. El servidor de archivos tiene un ciclo de vida independiente del backend. Los chequeos de salud coordinan el arranque; /api/health comprueba HTTP, mientras scripts/verificar-db.php verifica la conexion autenticada a PostgreSQL.

## Requisitos y preparacion

- Docker Desktop con contenedores Linux y Docker Compose.
- PowerShell y Git.
- Puertos locales 8040 y 8041 disponibles.
- Conexion a internet para descargar y construir las imagenes la primera vez.

Esta carpeta necesita el esqueleto Laravel y composer.lock procedentes de los archivos versionados de practica-4-1-docker, junto con los archivos de configuracion de esta practica. No se deben copiar .env, vendor ni bases de otras practicas.

Desde esta carpeta, crear la configuracion local una sola vez:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\preparar-env.ps1
docker compose config -q
docker compose up -d --build
docker compose ps -a
```

El script genera APP_KEY y DB_PASSWORD aleatorias en .env, sin mostrarlas. El archivo esta ignorado por Git y excluido del contexto de construccion. .env.example es una plantilla sin credenciales. Compose recibe los valores al ejecutar y Dockerfile no los incorpora a la imagen.

Conservar .env mientras exista el volumen de PostgreSQL: cambiar la variable de password no cambia automaticamente la clave guardada en una base inicializada. No publicar docker compose config sin -q, el contenido de .env ni un docker inspect completo, porque pueden mostrar variables privadas.

## Configuracion del proxy

El archivo nginx/proxy.conf escucha en 8080 y reenvia /api/ al backend:8000. proxy_pass no agrega una barra final, por lo que conserva /api/health. Se transmiten cabeceras de origen e identificador de peticion; la respuesta incluye X-Proxy-Node y X-Request-ID. Las rutas fuera de /api/ responden 404.

La configuracion se monta en modo de solo lectura. Despues de modificarla, validar antes de recargar:

```powershell
docker compose exec proxy nginx -t
docker compose exec proxy nginx -s reload
```

La validacion debe indicar que la sintaxis es correcta y la prueba de configuracion resulta exitosa. Si falla, corregir el archivo antes de recargar.

## Comprobaciones reproducibles

Las siguientes tablas describen los criterios de comprobacion; las salidas reales se obtienen al ejecutar el entorno y se documentan en el informe individual.

### 1. Backend accesible desde el proxy

```powershell
docker compose exec proxy wget -S -O - http://backend:8000/api/health
```

Criterio: HTTP 200 y JSON con status ok. Esta peticion se origina en el proxy y llega directamente al backend.

### 2. Cliente accede a la API pasando por NGINX

```powershell
docker compose exec cliente curl -i --fail --max-time 10 http://proxy:8080/api/health
```

Criterio: HTTP 200, status ok y cabecera X-Proxy-Node: proxy-p43. X-Instance-Name identifica al backend. Esta es la prueba desde el componente cliente; abrir localhost en el navegador no la sustituye.

Comprobacion adicional desde el anfitrion:

```powershell
curl.exe -i --max-time 10 http://localhost:8040/api/health
```

### 3. Cliente accede al servidor de archivos

```powershell
docker compose exec cliente curl -i --fail --max-time 10 http://archivos/evidencia.txt
```

Criterio: HTTP 200 y contenido del archivo evidencia.txt. La peticion llega al servicio archivos, no a Laravel.

### 4. Backend consulta PostgreSQL

```powershell
docker compose exec backend php scripts/verificar-db.php
```

Criterio: JSON con origen backend, destino db:5432, consulta SELECT 1, resultado 1 y status ok. Se utiliza una conexion real de Laravel con autenticacion, no una respuesta fija del endpoint de salud. No se necesitan migraciones de negocio para SELECT 1.

### 5. Restriccion TCP desde el cliente a la base

Obtener la IP actual de PostgreSQL y probarla desde el cliente:

```powershell
$idDB = docker compose ps -q db
if (-not $idDB) { throw 'El contenedor db no esta disponible.' }
$ipDB = (docker inspect --format '{{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}' $idDB).Trim()
if (-not $ipDB) { throw 'No se encontro la IP interna de db.' }
docker compose exec cliente comprobar-puerto $ipDB
```

Criterio: la conexion TCP a la IP real y puerto 5432 debe fallar y el script debe indicar RESTRICCION COMPROBADA. Si logra conectar, el script devuelve error: no se debe presentar el entorno como restringido. El caso positivo anterior demuestra que la base esta activa y acepta consultas del backend.

### 6. PostgreSQL no publica el puerto en el anfitrion

```powershell
docker inspect --format '{{json .HostConfig.PortBindings}}' $idDB
docker compose ps -a
```

Criterio: PortBindings vacio ({} o null) y ninguna asignacion del tipo puerto_anfitrion->5432. Docker puede mostrar 5432/tcp como puerto interno; eso no equivale a publicarlo. Esta comprobacion complementa la prueba negativa desde el cliente.

## Resultados e interpretacion

| Origen | Destino | Criterio |
|---|---|---|
| proxy | backend:8000/api/health | HTTP 200 |
| cliente | proxy:8080/api/health | HTTP 200 mediante NGINX |
| cliente | archivos:80/evidencia.txt | HTTP 200 y archivo |
| backend | db:5432 | Consulta autenticada con resultado 1 |
| cliente | IP real de db:5432 | Conexion TCP bloqueada |
| anfitrion | Publicacion Docker de db:5432 | Sin puerto publicado |

La separacion de redes limita las conexiones directas entre servicios. El administrador del anfitrion conserva control sobre Docker; esta maqueta no pretende impedir que una persona con acceso administrativo entre al contenedor de PostgreSQL. El proxy de laboratorio utiliza HTTP local.

## Detener y diagnosticar

```powershell
docker compose logs --tail 30 proxy backend db
docker compose stop
```

Revisar los logs antes de incluirlos en el informe para no publicar datos privados. Para reanudar: docker compose up -d. docker compose down elimina los contenedores y redes del proyecto, pero conserva el volumen. No agregar -v si se desea conservar la base. Este proyecto utiliza un nombre y puertos diferentes de las practicas anteriores.
