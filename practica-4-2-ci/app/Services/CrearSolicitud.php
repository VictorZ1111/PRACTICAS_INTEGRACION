<?php

namespace App\Services;

use App\Events\SolicitudCreada;
use App\Models\Solicitud;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CrearSolicitud
{
    public function crear(string $asunto): Solicitud
    {
        return DB::transaction(function () use ($asunto): Solicitud {
            $solicitud = Solicitud::create([
                'asunto' => $asunto,
                'correlation_id' => (string) Str::uuid(),
            ]);

            // Este registro también espera el commit; no confundir INSERT con COMMIT.
            DB::afterCommit(function () use ($solicitud): void {
                Log::info('solicitud.commit_confirmado', [
                    'solicitud_id' => $solicitud->id,
                    'correlation_id' => $solicitud->correlation_id,
                    'nivel_transaccion' => DB::transactionLevel(),
                ]);
            });

            // No llamamos a ninguno de los consumidores desde el productor.
            SolicitudCreada::dispatch(
                $solicitud->id,
                $solicitud->created_at->toISOString(),
                $solicitud->correlation_id,
            );

            return $solicitud;
        });
    }
}
