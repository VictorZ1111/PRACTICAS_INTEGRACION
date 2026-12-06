<?php

namespace App\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

// Laravel difiere la publicación hasta confirmar la transacción exterior.
// Si se revierte, descarta el evento y no invoca los listeners.
class SolicitudCreada implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $solicitud_id,
        public readonly string $fecha,
        public readonly string $correlation_id,
    ) {}
}
