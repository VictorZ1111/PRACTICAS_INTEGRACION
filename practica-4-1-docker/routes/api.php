<?php

use Illuminate\Support\Facades\Route;

// Liveness: comprueba que esta instancia de Laravel atiende HTTP.
// No afirma disponibilidad de una base ni del resto de servicios de ILIA.
Route::get('/health', function () {
    return response()->json(['status' => 'ok'])
        ->header('X-Instance-Name', env('INSTANCE_NAME', 'local'))
        ->header('X-Container-Hostname', gethostname() ?: 'desconocido')
        ->header('Cache-Control', 'no-store');
});
