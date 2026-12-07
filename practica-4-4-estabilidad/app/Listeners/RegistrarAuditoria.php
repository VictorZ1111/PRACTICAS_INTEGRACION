<?php

namespace App\Listeners;

use App\Events\SolicitudCreada;
use App\Models\Solicitud;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use LogicException;

class RegistrarAuditoria
{
    // Registro automático en Laravel 12 por el tipo de evento de handle().
    public function handle(SolicitudCreada $evento): void
    {
        if (DB::transactionLevel() !== 0) {
            throw new LogicException('La auditoría no debe ejecutarse antes del commit.');
        }
        Solicitud::findOrFail($evento->solicitud_id);

        DB::table('auditorias_solicitud')->insert([
            'solicitud_id' => $evento->solicitud_id,
            'correlation_id' => $evento->correlation_id,
            'accion' => 'solicitud_creada',
            'evento_fecha' => $evento->fecha,
            'nivel_transaccion' => DB::transactionLevel(),
            'created_at' => now(),
        ]);
        Log::info('auditoria.registrada', [
            'solicitud_id' => $evento->solicitud_id,
            'correlation_id' => $evento->correlation_id,
            'solicitud_existe' => true,
            'nivel_transaccion' => DB::transactionLevel(),
        ]);
    }
}
