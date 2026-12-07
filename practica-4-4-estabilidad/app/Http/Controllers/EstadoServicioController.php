<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class EstadoServicioController extends Controller
{
    public function health(Request $request): JsonResponse
    {
        // Vida del proceso HTTP: no consulta PostgreSQL.
        return response()->json($this->contexto($request) + ['status' => 'up']);
    }

    public function ready(Request $request): JsonResponse
    {
        try {
            // Una conexion nueva permite verificar tambien la recuperacion real de la BD.
            DB::purge('pgsql');
            $fila = DB::connection('pgsql')->selectOne('SELECT 1 AS comprobacion');
            $lista = (int) $fila->comprobacion === 1;
        } catch (Throwable $error) {
            $lista = false;
        }

        return response()->json($this->contexto($request) + [
            'ready' => $lista,
            'database' => $lista ? 'available' : 'unavailable',
        ], $lista ? 200 : 503);
    }

    private function contexto(Request $request): array
    {
        return [
            'instance_id' => $request->attributes->get('instance_id'),
            'correlation_id' => $request->attributes->get('correlation_id'),
            'timestamp' => now()->toISOString(),
        ];
    }
}
