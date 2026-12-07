# Practica 4.4 · Observabilidad, balanceo y recuperacion

**Autor:** Victor Hugo Zambrano Martinez  
**Asignatura:** Integracion de Sistemas  
**Guias:** grupo 6 (observabilidad) y grupo 7 (resiliencia y escalabilidad).

## Objetivo

Comparar vida del proceso y disponibilidad de dependencias antes, durante y despues de una caida controlada de PostgreSQL. Correlacionar peticiones y registros, distribuir solicitudes entre dos instancias Laravel mediante NGINX y comprobar la continuidad y recuperacion al detener una instancia.

Es una sola practica con dos bloques de comprobacion. Se ejecuta en un proyecto Compose independiente de las practicas anteriores. Las pruebas modifican exclusivamente los servicios del laboratorio.

## Arquitectura

```mermaid
flowchart TD
    C["Cliente"] --> P["NGINX: localhost 8044"]
    P --> A["Laravel api-a"]
    P --> B["Laravel api-b"]
    A --> D["PostgreSQL compartido"]
    B --> D
    C --> F["Archivos: localhost 8045"]
```

| Servicio | Redes | Puerto interno | Publicacion local |
|---|---|---:|---|
| cliente | frontal | Sin servidor | Ninguna |
| proxy | frontal, api | 8080 | 127.0.0.1:8044 |
| api-a | api, datos | 8000 | 127.0.0.1:8046 |
| api-b | api, datos | 8000 | 127.0.0.1:8047 |
| db | datos | 5432 | Ninguna |
| archivos | frontal | 80 | 127.0.0.1:8045 |

Las dos API ejecutan la misma imagen is803-practica44-api:local y se distinguen por INSTANCE_ID. Sus accesos directos en 8046 y 8047 permiten contrastar la caida con el comportamiento del proxy. No comparten puerto publicado con las practicas anteriores.

## Archivos de la implementacion

| Archivo | Funcion |
|---|---|
| compose.yml | Servicios, redes, puertos, volumen y variables de ejecucion. |
| Dockerfile | Imagen Laravel con PHP 8.3, Composer y pdo_pgsql; valida sintaxis PHP al construir. |
| routes/api.php | GET /api/health y GET /api/ready. |
| app/Http/Controllers/EstadoServicioController.php | Vida del proceso y consulta real a PostgreSQL. |
| app/Http/Middleware/CorrelacionSondeo.php | Identificador, cabeceras y registro operativo de cada consulta. |
| nginx/proxy.conf | Dos upstreams, estado compartido de fallos, timeouts y reintentos limitados. |
| scripts/preparar-env.ps1 | Generacion local de claves sin imprimir valores privados. |
| scripts/consultar.ps1 | Series de peticiones con curl, codigos, instancias, tiempos y correlacion. |
| postman/Practica_4_4.postman_collection.json | Consultas opcionales con correlacion y aserciones de respuesta. |

## Requisitos y arranque

Docker Desktop con contenedores Linux, Compose, PowerShell y curl.exe. Se necesita internet para las imagenes y dependencias en la primera construccion.

La carpeta debe contener el esqueleto Laravel y composer.lock de los archivos versionados de practica-4-3-entorno, junto con la configuracion de esta practica. No copiar .env, vendor ni bases previas.

Desde esta carpeta:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\preparar-env.ps1
docker compose config -q
docker compose build api-a cliente
docker compose up -d --no-build
docker compose ps -a
docker compose exec proxy nginx -t
```

Se construye una sola imagen Laravel mediante api-a; api-b utiliza esa misma imagen. Los dos contenedores reciben claves de ejecucion desde .env. Este archivo esta excluido de Git y del contexto de construccion. Conservarlo mientras exista el volumen de la base; no ejecutar de nuevo el generador sobre una instalacion existente.

No mostrar .env, docker compose config sin -q ni un docker inspect completo. Para ver que imagen usa cada API sin mostrar variables privadas:

```powershell
docker inspect --format '{{.Name}} imagen={{.Image}}' (docker compose ps -q api-a api-b)
```

El chequeo de salud de Docker consulta /api/health. Las API pueden continuar healthy con PostgreSQL detenido: esa es precisamente la diferencia que se evaluara con /api/ready.

## Contratos HTTP y correlacion

| Endpoint | Comprobacion | Respuesta |
|---|---|---|
| GET /api/health | El proceso Laravel atiende HTTP; no consulta PostgreSQL. | HTTP 200, status up. |
| GET /api/ready | Nueva conexion PostgreSQL y SELECT 1. | HTTP 200 con ready true o HTTP 503 con ready false. |

Ambos incluyen instance_id, correlation_id e instante en el cuerpo; las cabeceras incluyen X-Instance-ID y X-Correlation-ID. /ready informa available o unavailable sin publicar el error SQL, host, usuario ni password.

Se acepta un X-Correlation-ID de hasta 80 caracteres, limitado a letras, numeros y ._:-. Si falta o no cumple el formato, se genera otro. NGINX conserva el identificador y lo transmite a la API. Laravel registra timestamp, correlacion, instancia, metodo, ruta, HTTP y duracion. El log del proxy registra tambien direcciones y estados de los intentos al upstream.

## Bloque A · PostgreSQL antes, durante y despues

No detener una API durante este bloque. Primero comprobar que ambas API y PostgreSQL esten activos.

### Antes del fallo

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\consultar.ps1 -Fase db-antes -Tipo salud
```

### Base detenida

```powershell
docker compose stop db
docker compose ps -a
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\consultar.ps1 -Fase db-detenida -Tipo salud
```

### Base restaurada

```powershell
docker compose start db
docker compose exec db sh -c 'pg_isready -U "$POSTGRES_USER" -d "$POSTGRES_DB"'
```

Si PostgreSQL aun no esta listo, repetir pg_isready hasta que indique accepting connections. Despues:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\consultar.ps1 -Fase db-restaurada -Tipo salud
```

Cada serie ejecuta tres peticiones a cada endpoint, es decir, seis por escenario. Se conservan CSV, cabeceras y cuerpos reales en resultados/ (ignorado por Git). Usar -MostrarRespuestas para ver tambien los JSON en terminal.

| Escenario | Health esperado | Ready esperado | Interpretacion y accion |
|---|---:|---:|---|
| Base activa | 200 | 200 | Proceso y dependencia disponibles; mantener seguimiento. |
| Base detenida | 200 | 503 | Proceso vivo, dependencia no disponible; investigar y restaurar PostgreSQL. |
| Base restaurada | 200 | 200 | Confirmar consultas y recuperacion antes de cerrar la incidencia. |

La tabla anterior indica criterios de prueba; los codigos, tiempos y cuerpos observados son los que produce cada ejecucion. HTTP 000 en la serie significa ausencia de respuesta HTTP y no debe confundirse con 503. Curl=0 indica transferencia completada, incluso si la respuesta HTTP es 503.

### Relacionar una consulta con sus logs

Ejecutar una consulta con un identificador conocido:

```powershell
curl.exe -i -H "X-Correlation-ID: p44-seguimiento-01" http://localhost:8044/api/ready
docker compose logs --no-color --since 5m proxy api-a api-b | Select-String -SimpleMatch 'p44-seguimiento-01'
```

El mismo ID debe aparecer en la respuesta, en el log de NGINX y en probe.completed de la instancia que atendio. Para explicar el fallo de la base, seleccionar tambien una correlacion db-detenida-ready del CSV y buscarla del mismo modo; el log debe registrar 503 y el cuerpo ready false.

## Bloque B · Balanceo, fallo de una instancia y recuperacion

Restaurar PostgreSQL antes de este bloque y comprobar /api/ready con 200. No detener la base mientras se evalua la caida de una API.

### Dos instancias disponibles

```powershell
curl.exe -i http://localhost:8046/api/health
curl.exe -i http://localhost:8047/api/health
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\consultar.ps1 -Fase api-ambas -Tipo balanceo
```

Las peticiones directas permiten comprobar los identificadores api-a y api-b. La serie realiza diez solicitudes GET al proxy y muestra la instancia que realmente respondio en cada una.

### Detencion de api-b

```powershell
docker compose stop api-b
docker compose ps -a
curl.exe -i --connect-timeout 2 --max-time 5 http://localhost:8047/api/health
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\consultar.ps1 -Fase api-b-detenida -Tipo balanceo
docker compose logs --no-color --since 5m proxy
```

La consulta directa a api-b debe fallar por conexion. A traves del proxy, api-a puede mantener las respuestas HTTP 200 gracias al reintento limitado. Registrar si hubo errores transitorios, tiempos mayores o intentos fallidos en upstream_status; no inventar un 502 si el proxy lo resolvio antes de responder al cliente.

### Restauracion de api-b

```powershell
docker compose start api-b
curl.exe -i --connect-timeout 2 --max-time 5 http://localhost:8047/api/health
```

Esperar a que la consulta directa responda 200 y el intervalo de exclusion de cinco segundos haya vencido. Para la demostracion, esperar seis segundos una sola vez:

```powershell
Start-Sleep -Seconds 6
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\consultar.ps1 -Fase api-b-restaurada -Tipo balanceo
```

La serie debe permitir observar nuevamente api-b. Si no reaparece, comprobar su respuesta directa y el log del proxy antes de afirmar recuperacion. stop/start conserva el contenedor y su IP. Si se recrea una API y cambia su IP, validar y recargar NGINX para resolver de nuevo los nombres de los upstreams.

## Politica de balanceo y limites

NGINX usa round robin con max_fails=1, fail_timeout=5s y una zona compartida entre workers. El intento de conexion tiene un timeout de un segundo; la lectura de tres segundos; se permiten como maximo dos intentos y cinco segundos para la ventana de reintento. No se exige una alternancia exacta A/B.

Se reintentan fallos de transporte y respuestas 502/504, pero no HTTP 503. Un fallo comun de PostgreSQL afecta el readiness de ambas API y no se resuelve cambiando de instancia. NGINX no realiza un chequeo activo de readiness en esta configuracion: la exclusion de una instancia es pasiva y depende de los fallos observados al atender solicitudes.

Todas las peticiones del experimento son GET. No se habilita non_idempotent para reenviar POST ya enviados: repetir una operacion de escritura podria duplicar efectos. En una aplicacion real deben definirse idempotencia y limites antes de incorporar esa politica.

Dos API en el mismo equipo no eliminan los puntos unicos de fallo del proxy, de PostgreSQL ni del anfitrion. Las duraciones de curl son mediciones de laboratorio, no una prueba de carga ni una garantia de rendimiento.

## Consultas con Postman (opcional)

Importar postman/Practica_4_4.postman_collection.json. Las variables proxy_url, api_a_url y api_b_url apuntan a localhost. La coleccion genera un correlation_id nuevo por peticion y comprueba la cabecera recibida y la instancia.

Para /ready, establecer ready_expected_code en 200 con la base activa y en 503 cuando se detenga. Despues de restaurarla, volver a 200. Ejecutar las consultas individuales que correspondan: la peticion directa a api-b fallara intencionalmente cuando ese contenedor este detenido.

Postman complementa las series: permite inspeccionar HTTP, Body y Headers. Las series de curl proporcionan las tres mediciones por endpoint y las diez solicitudes de balanceo con tiempos y correlaciones guardadas.

## Configuracion y datos privados

compose.yml y nginx/proxy.conf pueden incluirse en el informe porque no contienen claves reales. Las referencias a APP_KEY y DB_PASSWORD se resuelven desde .env al arrancar. No adjuntar .env ni inspecciones completas de los contenedores. Los resultados locales se conservan para el informe y no se incorporan a la imagen ni al repositorio.

Para detener el laboratorio al terminar: docker compose stop. Para reanudar: docker compose up -d --no-build. El volumen de PostgreSQL conserva sus datos; no usar down -v si se desea mantenerlo.
