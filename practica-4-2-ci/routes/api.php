<?php

use App\Http\Controllers\SolicitudController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

Route::post('/solicitudes', [SolicitudController::class, 'store']);
Route::get('/solicitudes/{id}', [SolicitudController::class, 'show'])->whereNumber('id');
