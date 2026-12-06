# Práctica 4.2 · Integración continua con GitHub Actions

**Autor:** Víctor Hugo Zambrano Martínez  
**Asignatura:** Integración de Sistemas  
**Tecnologías:** Laravel 12, PHP 8.3, Composer 2, PHPUnit y GitHub Actions.

## Objetivo

Automatizar la instalación de dependencias y la ejecución de pruebas de una API Laravel al enviar cambios o abrir una solicitud de incorporación. Comprobar la detección de errores mediante un fallo deliberado en la prueba de `/api/health` y corregirlo en el commit siguiente.

## Organización de la implementación

| Archivo | Responsabilidad |
|---|---|
| [ci.yml](../.github/workflows/ci.yml) | Configura los disparadores, el entorno y los pasos del flujo. Está en la raíz del repositorio, dentro de .github/workflows. |
| [routes/api.php](routes/api.php) | Define /api/health y conserva las rutas de solicitudes utilizadas por las pruebas de eventos. |
| [HealthTest.php](tests/Feature/HealthTest.php) | Comprueba la respuesta HTTP 200 y el campo status del endpoint. |
| [SolicitudEventosTest.php](tests/Feature/SolicitudEventosTest.php) | Conserva las siete pruebas de persistencia y eventos de la práctica 3.4. |
| [phpunit.xml](phpunit.xml) | Define las suites y fuerza SQLite en memoria para las pruebas. |
| [composer.lock](composer.lock) | Fija las versiones de las dependencias instaladas por Composer. |

La carpeta contiene una aplicación independiente basada en la práctica 3.4. Las pruebas Feature realizan peticiones contra la aplicación de prueba de Laravel; el flujo no necesita iniciar un servidor HTTP ni Docker.

## Disparadores y pasos del workflow

El archivo [ci.yml](../.github/workflows/ci.yml) declara:

```yaml
on: [push, pull_request]
```

Se ejecuta al enviar cambios a las ramas del repositorio y ante los eventos de pull request configurados por GitHub. Los comandos se ejecutan desde `practica-4-2-ci` mediante `defaults.run.working-directory`.

| Paso | Acción |
|---|---|
| Descargar código | Obtiene el código de la ejecución con actions/checkout@v4. |
| Preparar PHP y Composer | Configura PHP 8.3, Composer 2 y las extensiones necesarias en ubuntu-latest. |
| Preparar configuración temporal | Copia .env.example a .env dentro del entorno del job. |
| Instalar dependencias | Ejecuta composer install con las versiones del lock, incluidas las dependencias de pruebas. |
| Generar clave temporal | Ejecuta php artisan key:generate. |
| Limpiar configuración | Ejecuta php artisan config:clear. |
| Validar sintaxis | Revisa los archivos PHP mediante php -l; un error interrumpe la comprobación. |
| Ejecutar pruebas | Ejecuta toda la suite con php artisan test. |

El job tiene un límite de 15 minutos y solicita únicamente permiso `contents: read`. No requiere credenciales de producción: genera su propia clave temporal y utiliza SQLite en memoria. Los archivos locales `.env`, las dependencias instaladas, los logs y las bases no se versionan.

## Prueba del endpoint de salud

El endpoint responde `{"status":"ok"}`. La prueba identificada como `Tests\Feature\HealthTest::test_health_responde_ok` comprueba:

```php
public function test_health_responde_ok(): void
{
    $this->getJson('/api/health')
        ->assertOk()
        ->assertJsonPath('status', 'ok');
}
```

La primera aserción verifica HTTP 200; la segunda comprueba el contenido del campo `status`.

## Ejecuciones verificadas en GitHub Actions

Se conservaron dos commits consecutivos para comprobar el fallo y su corrección:

| Ejecución | Commit | Resultado |
|---|---|---|
| [Fallo controlado](https://github.com/VictorZ1111/PRACTICAS_INTEGRACION/actions/runs/47687241055) | [41c5485](https://github.com/VictorZ1111/PRACTICAS_INTEGRACION/commit/41c54857544f8ca7e3cded061e1fc7eb0041fa89) | HealthTest falló; 1 prueba fallida y 9 aprobadas, con 51 aserciones. |
| [Corrección](https://github.com/VictorZ1111/PRACTICAS_INTEGRACION/actions/runs/47687818273) | [fadaa93](https://github.com/VictorZ1111/PRACTICAS_INTEGRACION/commit/fadaa931ed4207290be5460f25becc6af3a050ab) | 10 pruebas aprobadas y 51 aserciones. |

### Fallo introducido

En el primer commit se cambió únicamente la expectativa:

```php
->assertJsonPath('status', 'error_controlado');
```

El endpoint continuó devolviendo `ok`. La instalación y la validación de sintaxis finalizaron, pero la etapa de pruebas detectó que el valor esperado `error_controlado` era distinto del recibido `ok`. El proceso terminó con código de salida 1.

### Corrección en el siguiente commit

La corrección restituyó la expectativa válida:

```diff
-            ->assertJsonPath('status', 'error_controlado');
+            ->assertJsonPath('status', 'ok');
```

El commit corregido tiene como padre al commit del fallo. La nueva ejecución aprobó las diez pruebas. Se mantuvieron tanto el endpoint como la prueba y sus aserciones; no se desactivaron pruebas ni se ocultó el error.

La integración mediante pull request y la ejecución posterior en main también finalizaron correctamente:

- [Ejecución del pull request](https://github.com/VictorZ1111/PRACTICAS_INTEGRACION/actions/runs/47702376600).
- [Ejecución de la integración en main](https://github.com/VictorZ1111/PRACTICAS_INTEGRACION/actions/runs/47702394039).

## Reproducir las pruebas localmente

Se necesita PHP 8.2 o superior compatible con `composer.lock`, Composer 2 y las extensiones requeridas, incluida SQLite.

Desde la raíz del repositorio:

```powershell
cd .\practica-4-2-ci
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

En la primera instalación:

```powershell
php artisan key:generate
```

Ejecutar las comprobaciones:

```powershell
php artisan config:clear
php artisan test
```

Composer debe instalar las dependencias de desarrollo, ya que incluyen PHPUnit. No se requieren migraciones sobre una base persistente: los tests utilizan SQLite `:memory:` y preparan sus tablas durante la ejecución.

## Alcance: integración continua y despliegue

Este flujo realiza integración continua (CI): instala dependencias, valida el código y comprueba su comportamiento mediante pruebas automáticas. No publica imágenes, transfiere archivos a servidores ni despliega la aplicación.

La secuencia de fallo y corrección muestra que el flujo puede detectar una aserción incorrecta y confirmar su reparación antes de incorporar los cambios a la rama principal.

[Consultar esta práctica en main](https://github.com/VictorZ1111/PRACTICAS_INTEGRACION/tree/main/practica-4-2-ci)
