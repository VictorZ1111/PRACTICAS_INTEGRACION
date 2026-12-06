# Práctica individual 4.2 — GitHub Actions para una API Laravel

Autor: Victor Zambrano Martínez. Laboratorio independiente de ILIA.
Se reutiliza una copia del código de solicitudes de la práctica 3.4 y se agrega
GET /api/health junto con HealthTest. Las prácticas anteriores no se modifican.

## Ubicación del workflow

`.github/workflows/ci.yml` debe estar en la RAÍZ de PRACTICAS_INTEGRACION,
no dentro de practica-4-2-ci/. GitHub lo detecta con push y pull_request.
El job usa ubuntu-latest, PHP 8.3 y Composer 2. Todos los comandos run utilizan
practica-4-2-ci como working-directory. No se inicia Docker ni un servidor HTTP:
las pruebas Feature de Laravel hacen peticiones contra la aplicación de prueba.

## Instalación y comprobación local

Desde practica-4-2-ci/:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
php artisan config:clear
php artisan test
```

No ejecutar migrate para comprobar health: no usa tablas. Los tests de solicitudes
usan SQLite :memory:, configurada explícitamente en phpunit.xml con force=true.
No se comparte ninguna base de ILIA ni la de prácticas anteriores.
Composer debe instalar también require-dev, ya que PHPUnit está en ese grupo.

## Qué hace el pipeline

1. Checkout del commit exacto.
2. Prepara PHP 8.3, extensiones y Composer.
3. Crea .env temporal a partir de .env.example, sin secretos reales.
4. Instala las versiones de composer.lock con composer install (incluye tests).
5. Genera APP_KEY temporal y limpia configuración cacheada.
6. Valida sintaxis de los PHP del proyecto con php -l y aborta ante un error.
7. Ejecuta TODA la suite con php artisan test, incluida HealthTest.

No necesita secretos de GitHub ni APP_KEY del equipo. El archivo real .env,
vendor, logs y bases no se versionan. El job solo solicita contents: read.
Esto es integración continua: no publica la aplicación ni despliega a producción.

## Dos cambios consecutivos para demostrar rojo y verde

Primero comprobar localmente que todos los tests pasan con el archivo proporcionado.

### Cambio 1: fallo controlado

En tests/Feature/HealthTest.php cambiar SOLO:

```php
->assertJsonPath('status', 'ok');
```

por:

```php
->assertJsonPath('status', 'error_controlado');
```

No cambiar la ruta: sigue respondiendo status=ok. El fallo debe estar en
Tests\Feature\HealthTest::test_health_responde_ok: espera error_controlado,
pero recibe ok. Mantener los demás tests correctos.
Desde la raíz del repositorio:

```powershell
git add -- .github/workflows/ci.yml practica-4-2-ci
git commit -m "CI 4.2: agrega pipeline y fallo controlado en HealthTest"
git push -u origin practica-4-2-ci
```

Esperar a que termine la ejecución y comprobar que la instalación y la sintaxis
pasaron, mientras la etapa de tests falló por ESA aserción. No basta cualquier error.
Guardar la URL de la ejecución y el SHA del commit; no corregir hasta comprobarla.

### Cambio 2: corrección

Restaurar la expectativa a 'ok' sin modificar el endpoint. Verificar php artisan test.
Después:

```powershell
git add -- practica-4-2-ci/tests/Feature/HealthTest.php
git commit -m "CI 4.2: corrige la expectativa de status en HealthTest"
git push
```

Esperar la ejecución verde y guardar su URL y SHA. Es una NUEVA ejecución con otro
commit, no un rerun del mismo código. No usar amend, squash ni force push para esta
secuencia de evidencia. Luego abrir el PR hacia main: pull_request también debe
activar el flujo. Revisar los checks y fusionar conservando ambos commits.

## Entrega PDF individual

- Nombre y enlace al repositorio/carpeta final en main.
- Archivo del workflow (código legible) y explicación de sus pasos/disparadores.
- Evidencia de ejecución roja y del detalle de HealthTest con esperado/recibido.
- Cambio que corrige la aserción y ejecución verde del commit siguiente.
- Identificar test_health_responde_ok y explicar que se corrigió la expectativa
  deliberadamente incorrecta, no se desactivó la prueba ni se ocultó el fallo.
- Distinguir CI de despliegue. Capturas reales de Actions, sin credenciales.

Los archivos entregados son la configuración lista para comprobar localmente y en
GitHub. No se incluyen resultados inventados: las ejecuciones deben verificarse.
