<?php

// Comprueba conexion autenticada y consulta real desde Laravel hacia PostgreSQL.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    $fila = Illuminate\Support\Facades\DB::selectOne('SELECT 1 AS comprobacion');
    if ((int) $fila->comprobacion !== 1) {
        throw new RuntimeException('Respuesta inesperada de PostgreSQL.');
    }
    echo json_encode([
        'origen' => 'backend',
        'destino' => 'db:5432',
        'motor' => 'PostgreSQL',
        'consulta' => 'SELECT 1',
        'resultado' => (int) $fila->comprobacion,
        'status' => 'ok',
    ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT).PHP_EOL;
} catch (Throwable $error) {
    // No exponer el mensaje completo de conexion, que podria contener datos privados.
    fwrite(STDERR, "FALLO: no se completo la consulta autenticada a PostgreSQL.\n");
    exit(1);
}
