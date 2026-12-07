<?php

namespace App\Http\Controllers;

use App\Models\Solicitud;
use App\Services\CrearSolicitud;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SolicitudController extends Controller
{
    public function store(Request $request, CrearSolicitud $crear): JsonResponse
    {
        $datos = $request->validate([
            'asunto' => ['required', 'string', 'min:3', 'max:180'],
        ]);
        $solicitud = $crear->crear($datos['asunto']);

        return response()->json([
            'message' => 'Solicitud guardada y evento despachado después del commit.',
            'data' => $solicitud,
            'seguimiento_url' => url('/api/solicitudes/'.$solicitud->id),
        ], 201)->header('X-Correlation-ID', $solicitud->correlation_id);
    }

    public function show(int $id): JsonResponse
    {
        $solicitud = Solicitud::findOrFail($id);

        return response()->json([
            'solicitud' => $solicitud,
            'auditoria' => DB::table('auditorias_solicitud')->where('solicitud_id', $id)->first(),
            'notificacion' => DB::table('notificaciones_simuladas')->where('solicitud_id', $id)->first(),
        ])->header('X-Correlation-ID', $solicitud->correlation_id);
    }
}
