<?php

use App\Http\Controllers\SolicitudController;
use Illuminate\Support\Facades\Route;

Route::post('/solicitudes', [SolicitudController::class, 'store']);
Route::get('/solicitudes/{id}', [SolicitudController::class, 'show'])->whereNumber('id');
