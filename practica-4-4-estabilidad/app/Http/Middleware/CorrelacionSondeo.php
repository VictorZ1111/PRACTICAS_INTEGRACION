<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CorrelacionSondeo
{
    public function handle(Request $request, Closure $next): Response
    {
        $inicio = hrtime(true);
        $recibido = (string) $request->header('X-Correlation-ID', '');
        $correlacion = preg_match('/\A[A-Za-z0-9][A-Za-z0-9._:-]{0,79}\z/', $recibido)
            ? $recibido : (string) Str::uuid();
        $instancia = (string) env('INSTANCE_ID', 'local');
        $request->attributes->set('correlation_id', $correlacion);
        $request->attributes->set('instance_id', $instancia);

        $respuesta = $next($request);
        $duracion = round((hrtime(true) - $inicio) / 1_000_000, 3);
        $respuesta->headers->set('X-Correlation-ID', $correlacion);
        $respuesta->headers->set('X-Instance-ID', $instancia);
        $respuesta->headers->set('Cache-Control', 'no-store');

        $contexto = [
            'timestamp' => now()->toISOString(),
            'correlation_id' => $correlacion,
            'instance_id' => $instancia,
            'method' => $request->method(),
            'path' => '/'.$request->path(),
            'http_status' => $respuesta->getStatusCode(),
            'duration_ms' => $duracion,
        ];
        // Solo datos operativos; no se guardan credenciales ni mensajes de conexion.
        if ($respuesta->getStatusCode() >= 500) {
            Log::warning('probe.completed', $contexto);
        } else {
            Log::info('probe.completed', $contexto);
        }
        return $respuesta;
    }
}
