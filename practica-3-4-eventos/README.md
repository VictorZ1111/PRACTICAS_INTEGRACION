# Práctica individual 3.4 — SolicitudCreada y dos reacciones

Autor: Victor Zambrano Martínez. Laboratorio independiente de ILIA, dentro de
PRACTICAS_INTEGRACION/practica-3-4-eventos. Requiere PHP 8.2+, Laravel 12 y SQLite.

## Instalación

Este paquete contiene solo los archivos nuevos/modificados: copiar su carpeta
`practica-3-4-eventos` sobre la carpeta del mismo nombre dentro del repositorio.
No contiene vendor, .env, contraseñas ni bases. Conservar el composer.lock generado
por Composer en la instalación del estudiante.

Desde la carpeta de la práctica, en PowerShell:

```powershell
composer install
# Solo si todavía no existe .env:
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
# Este laboratorio es nuevo: generar su clave una sola vez.
php artisan key:generate
# En .env conservar DB_CONNECTION=sqlite, sin DB_URL ni rutas a otras bases.
if (-not (Test-Path .\database\database.sqlite)) {
    New-Item -ItemType File .\database\database.sqlite | Out-Null
}
php artisan config:clear
php artisan route:clear
php artisan event:clear
php artisan migrate
php artisan event:list
php artisan test --filter=SolicitudEventosTest
php artisan serve --host=localhost --port=8020
```

`event:list` debe mostrar SolicitudCreada con RegistrarAuditoria y
NotificarResponsable una vez cada uno. Laravel 12 descubre automáticamente los
métodos handle tipados de app/Listeners: no duplicar el registro en un provider.
No ejecutar event:generate ni instalar Sanctum para este laboratorio local.
Los endpoints no requieren cuenta; iniciar el servidor solo en localhost.

## Ejecución real (segunda terminal)

Desde la carpeta de la práctica:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\probar.ps1
```

El script realiza dos POST reales y consulta cada resultado con GET. Crea dos
solicitudes nuevas cada vez: ejecutarlo una vez para las capturas iniciales.
Muestra el estado HTTP, la solicitud, la auditoría, la notificación y las líneas
con sus correlaciones reales. No contiene respuestas inventadas.

Alternativa Postman:
- POST http://localhost:8020/api/solicitudes
- Accept: application/json; Content-Type: application/json
- Body 1: {"asunto":"Acceso al laboratorio"}
- Body 2: {"asunto":"Revision de equipos"}
- Esperar 201 con data.id, data.correlation_id y seguimiento_url.
- GET seguimiento_url muestra las dos reacciones persistidas de esa solicitud.
- Un POST con {} produce 422 y no guarda ni publica el evento.

## Contrato y persistencia

SolicitudCreada contiene solicitud_id, fecha y correlation_id. Cada POST genera
una correlación UUID nueva y la guarda en solicitudes. Se propaga a ambas reacciones
y al header X-Correlation-ID. La notificación es únicamente simulada: no se envía
correo, SMS ni mensaje a terceros.

| Productor | Evento | Consumidor | Efecto |
|---|---|---|---|
| CrearSolicitud | SolicitudCreada | RegistrarAuditoria | Fila en auditorias_solicitud + log auditoria.registrada |
| Mismo productor/evento | Mismo evento | NotificarResponsable | Fila en notificaciones_simuladas + log notificacion.simulada |

Las tablas de efectos referencian la solicitud por clave foránea y conservan
nivel_transaccion=0. Cada consumidor comprueba la existencia de la solicitud y
que no haya una transacción abierta antes de escribir su propia reacción.

## Cómo demostrar que sucede después del commit

1. CrearSolicitud abre DB::transaction y guarda la solicitud.
2. Registra un callback de diagnóstico con DB::afterCommit.
3. Invoca SolicitudCreada::dispatch. La clase implementa ShouldDispatchAfterCommit:
   Laravel retiene el evento hasta que termina correctamente la transacción exterior.
4. Después del commit se registra solicitud.commit_confirmado y se invocan los dos
   listeners. Ambos consultan la solicitud guardada; sus logs muestran
   solicitud_existe=true, nivel_transaccion=0 y la misma correlación.
5. La prueba de commit exterior comprueba que la fila ya fue insertada, pero el
   evento y ambas reacciones siguen pendientes hasta DB::commit.
6. La prueba de rollback lanza una excepción después de crear la solicitud dentro
   de una transacción exterior. Comprueba que no quedan solicitud, evento observado,
   auditoría ni notificación. Es una prueba automática con fallo deliberado, no un
   error real del servidor ni una simulación de correo.

No basta afirmar «hay ID» o «los logs están ordenados»: la combinación del contrato
ShouldDispatchAfterCommit y las pruebas de commit/rollback demuestra la garantía.
Los tests usan DatabaseMigrations en SQLite :memory: (configuración phpunit estándar),
sin transacción exterior automática de RefreshDatabase.

## Independencia y límites

El productor publica un evento; no llama a los listeners. Ningún listener llama al
otro y cada uno escribe una reacción diferente. Las pruebas verifican que cada
listener funciona aunque se quite el otro.

Son consumidores lógicamente independientes pero SÍNCRONOS en el proceso HTTP.
No son dos procesos, ni trabajos en cola, ni ejecución paralela. No se necesita
queue:work ni RabbitMQ. En este diseño una excepción de un listener puede detener
la invocación de los siguientes; no se afirma aislamiento de fallos. Una caída del
proceso después del commit tampoco tiene recuperación mediante outbox. La variante
en cola es opcional en la guía y no se implementa aquí.

## Archivos

| Archivo | Responsabilidad |
|---|---|
| routes/api.php y bootstrap/app.php | Activan POST y GET JSON bajo /api |
| app/Models/Solicitud.php | Entidad persistente |
| app/Services/CrearSolicitud.php | Transacción, correlación y publicación |
| app/Events/SolicitudCreada.php | Contrato y despacho después del commit |
| app/Listeners/RegistrarAuditoria.php | Auditoría |
| app/Listeners/NotificarResponsable.php | Notificación simulada |
| database/migrations/2026_12_06_000001_create_solicitudes_eventos.php | Solicitudes y ambas tablas de efectos |
| tests/Feature/SolicitudEventosTest.php | Siete pruebas de contrato, persistencia, rollback e independencia |
| scripts/probar.ps1 | Dos solicitudes HTTP reales y seguimiento |

## Evidencias para el PDF individual

1. event:list mostrando el evento y sus dos listeners.
2. Primera solicitud: 201, ID/correlación y GET con ambas reacciones.
3. Segunda solicitud: lo mismo con ID/correlación diferentes.
4. Logs correlacionados de commit, auditoría y notificación para ambas.
5. Pruebas aprobadas, especialmente commit exterior y rollback. Capturar el resultado
   auténtico de la ejecución local; este paquete no incluye capturas ni resultados falsos.

Explicar productor, evento y dos suscriptores; diferencia entre listener síncrono
y trabajo asíncrono; y cómo se comprobó el orden de persistencia. El enunciado individual
pide PDF; el límite de 1–3 páginas en la guía corresponde al Proyecto de Aula.

Referencia técnica: https://laravel.com/docs/12.x/events#dispatching-events-after-database-transactions
