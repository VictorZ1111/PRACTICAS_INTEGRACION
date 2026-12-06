# Práctica 3.4 · Evento SolicitudCreada y consumidores independientes

**Autor:** Víctor Hugo Zambrano Martínez  
**Asignatura:** Integración de Sistemas  
**Tecnologías:** Laravel 12, PHP y SQLite.

## Objetivo

Guardar una solicitud y emitir el evento `SolicitudCreada` después de confirmar la transacción. Dos consumidores independientes registran la auditoría y una notificación simulada. Un identificador de correlación permite seguir cada solicitud y sus dos reacciones.

## Implementación

| Componente | Archivo | Responsabilidad |
|---|---|---|
| API | [SolicitudController.php](app/Http/Controllers/SolicitudController.php) | Valida el asunto, registra la solicitud y permite consultar su seguimiento. |
| Modelo | [Solicitud.php](app/Models/Solicitud.php) | Representa la solicitud persistida. |
| Productor | [CrearSolicitud.php](app/Services/CrearSolicitud.php) | Guarda los datos en una transacción, genera un UUID y despacha el evento. |
| Evento | [SolicitudCreada.php](app/Events/SolicitudCreada.php) | Transporta solicitud_id, fecha y correlation_id; implementa ShouldDispatchAfterCommit. |
| Consumidor de auditoría | [RegistrarAuditoria.php](app/Listeners/RegistrarAuditoria.php) | Guarda una fila en auditorias_solicitud y registra auditoria.registrada. |
| Consumidor de notificación | [NotificarResponsable.php](app/Listeners/NotificarResponsable.php) | Guarda una fila en notificaciones_simuladas y registra notificacion.simulada. |
| Verificación | [SolicitudEventosTest.php](tests/Feature/SolicitudEventosTest.php) | Comprueba correlación, confirmación, rollback, validación e independencia. |

La notificación es simulada: se registra en SQLite y en el log, sin enviar mensajes externos. Laravel descubre los dos listeners a partir de sus métodos `handle` tipados.

## Requisitos

- PHP 8.2 o superior compatible con `composer.lock`.
- Composer 2 y las extensiones requeridas por Laravel, incluidas DOM, mbstring y SQLite.
- PowerShell para ejecutar el script de demostración.

## Instalación y arranque

Desde la raíz del repositorio:

```powershell
cd .\practica-3-4-eventos
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

En una instalación nueva, generar la clave de aplicación:

```powershell
php artisan key:generate
```

Mantener `DB_CONNECTION=sqlite` en el archivo local `.env`. Para esta práctica, dejar `DB_DATABASE` sin definir para utilizar `database/database.sqlite` y evitar una variable `DB_URL` que apunte a otra base.

```powershell
if (-not (Test-Path .\database\database.sqlite)) {
    New-Item -ItemType File .\database\database.sqlite | Out-Null
}
php artisan config:clear
php artisan route:clear
php artisan event:clear
php artisan migrate
php artisan event:list --event=SolicitudCreada
php artisan serve --host=localhost --port=8020
```

El listado debe mostrar `RegistrarAuditoria` y `NotificarResponsable`, una vez cada uno. El servidor se utiliza en localhost y los endpoints de esta demostración no requieren autenticación.

## Contrato de la API

| Método y ruta | Entrada | Resultado |
|---|---|---|
| POST /api/solicitudes | JSON con asunto de 3 a 180 caracteres | HTTP 201, datos de la solicitud y seguimiento_url. |
| GET /api/solicitudes/{id} | Identificador existente | HTTP 200 con solicitud, auditoria y notificacion. |
| POST /api/solicitudes con asunto inválido | Asunto ausente o fuera de los límites | HTTP 422, sin guardar ni generar reacciones. |

Enviar `Accept: application/json` y `Content-Type: application/json` en las peticiones POST. La correlación se conserva en las tablas y se devuelve también en la cabecera `X-Correlation-ID`.

## Crear y seguir dos solicitudes

Con el servidor activo, abrir otra terminal en esta carpeta:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\probar.ps1
```

El script crea las solicitudes «Acceso al laboratorio» y «Revision de equipos», consulta cada seguimiento y muestra los logs asociados a sus correlaciones. Cada ejecución crea dos registros nuevos; sus identificadores y UUID pueden variar.

En la ejecución local documentada se obtuvieron dos respuestas HTTP 201 y las siguientes correlaciones:

| Solicitud | correlation_id | Reacciones comprobadas |
|---|---|---|
| Acceso al laboratorio | 83a96fd6-e3af-4485-bf2c-fe5f3c52a3d4 | Auditoría y notificación simulada. |
| Revision de equipos | 4b7ff0fd-6d85-4c6a-ae35-3e16f6084617 | Auditoría y notificación simulada. |

Para cada solicitud, la consulta de seguimiento mostró la misma correlación en los tres objetos. Las reacciones registraron `nivel_transaccion: 0`.

## Comprobación del despacho después de guardar

1. `CrearSolicitud` inserta la solicitud dentro de `DB::transaction`.
2. La clase del evento implementa `ShouldDispatchAfterCommit`; su despacho queda pendiente hasta la confirmación de la transacción exterior.
3. El callback `DB::afterCommit` registra `solicitud.commit_confirmado`.
4. Los consumidores consultan la solicitud ya guardada y registran `solicitud_existe: true` y `nivel_transaccion: 0`.

En los logs de la ejecución se observó primero la confirmación y después ambas reacciones para cada correlación. Las pruebas de transacción exterior y rollback verifican además que el evento no se procese antes del commit y que una reversión descarte tanto la solicitud como las reacciones.

## Pruebas automáticas

Desde esta carpeta:

```powershell
php artisan config:clear
php artisan test --filter=SolicitudEventosTest
```

`phpunit.xml` configura SQLite en memoria para las pruebas. Antes de ejecutarlas, comprobar que no existan variables de entorno externas que reemplacen `DB_DATABASE=:memory:` o dirijan `DB_URL` a una base persistente.

Resultado de la ejecución local documentada: **7 pruebas aprobadas y 47 aserciones**.

Las pruebas verifican dos solicitudes con ambas reacciones, registro único de los listeners, espera del commit exterior, rollback, validación del asunto y funcionamiento de cada consumidor al retirar el otro.

## Alcance de la independencia

El productor despacha un evento y cada listener realiza su propia reacción sin llamar al otro. Ambos se ejecutan de forma síncrona dentro del proceso HTTP; no se utilizan RabbitMQ, procesos de trabajo ni ejecución paralela. Una excepción en un listener puede interrumpir el despacho posterior. Esta implementación no incorpora reintentos ni recuperación mediante outbox.

[Consultar esta práctica en main](https://github.com/VictorZ1111/PRACTICAS_INTEGRACION/tree/main/practica-3-4-eventos)
