<?php

namespace App\Listeners;

use App\Events\SolicitudCreada;
use App\Models\Solicitud;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use LogicException;

class NotificarResponsable
{
    public function handle(SolicitudCreada $evento): void
    {
        if (DB::transactionLevel() !== 0) {
            throw new LogicException('La notificación no debe ejecutarse antes del commit.');
        }
        Solicitud::findOrFail($evento->solicitud_id);

        DB::table('notificaciones_simuladas')->insert([
            'solicitud_id' => $evento->solicitud_id,
            'correlation_id' => $evento->correlation_id,
            'mensaje' => 'Aviso simulado al responsable: nueva solicitud registrada.',
            'estado' => 'simulada',
            'evento_fecha' => $evento->fecha,
            'nivel_transaccion' => DB::transactionLevel(),
            'created_at' => now(),
        ]);
        Log::info('notificacion.simulada', [
            'solicitud_id' => $evento->solicitud_id,
            'correlation_id' => $evento->correlation_id,
            'solicitud_existe' => true,
            'nivel_transaccion' => DB::transactionLevel(),
            'estado' => 'simulada',
        ]);
    }
}
