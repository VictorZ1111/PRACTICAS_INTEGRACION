<?php

use App\Http\Controllers\EstadoServicioController;
use App\Http\Middleware\CorrelacionSondeo;
use Illuminate\Support\Facades\Route;

Route::middleware(CorrelacionSondeo::class)->group(function () {
    Route::get('/health', [EstadoServicioController::class, 'health']);
    Route::get('/ready', [EstadoServicioController::class, 'ready']);
});
