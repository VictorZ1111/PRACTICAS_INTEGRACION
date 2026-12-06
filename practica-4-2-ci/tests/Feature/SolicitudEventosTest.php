<?php

namespace Tests\Feature;

use App\Events\SolicitudCreada;
use App\Listeners\NotificarResponsable;
use App\Listeners\RegistrarAuditoria;
use App\Services\CrearSolicitud;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class SolicitudEventosTest extends TestCase
{
    // No RefreshDatabase: necesitamos commits reales, sin transacción envolvente del test.
    // phpunit.xml usa SQLite :memory:, nunca la base de demostración.
    use DatabaseMigrations;

    public function test_dos_solicitudes_producen_ambas_reacciones_con_su_correlacion(): void
    {
        $ids = [];
        foreach (['Acceso al laboratorio', 'Revision de equipos'] as $asunto) {
            $response = $this->postJson('/api/solicitudes', ['asunto' => $asunto])
                ->assertCreated()->assertJsonPath('data.asunto', $asunto);
            $id = $response->json('data.id');
            $correlation = $response->json('data.correlation_id');
            $ids[] = $correlation;
            $this->assertSame($correlation, $response->headers->get('X-Correlation-ID'));
            $this->getJson('/api/solicitudes/'.$id)->assertOk()
                ->assertJsonPath('solicitud.correlation_id', $correlation)
                ->assertJsonPath('auditoria.correlation_id', $correlation)
                ->assertJsonPath('notificacion.correlation_id', $correlation)
                ->assertJsonPath('auditoria.nivel_transaccion', 0)
                ->assertJsonPath('notificacion.nivel_transaccion', 0)
                ->assertJsonPath('notificacion.estado', 'simulada');
        }
        $this->assertNotSame($ids[0], $ids[1]);
        $this->assertDatabaseCount('solicitudes', 2);
        $this->assertDatabaseCount('auditorias_solicitud', 2);
        $this->assertDatabaseCount('notificaciones_simuladas', 2);
    }

    public function test_los_dos_listeners_estan_registrados_una_sola_vez(): void
    {
        $this->assertCount(2, Event::getListeners(SolicitudCreada::class));
    }

    public function test_no_hay_evento_ni_reacciones_hasta_confirmar_la_transaccion_exterior(): void
    {
        $publicados = [];
        Event::listen(SolicitudCreada::class, function (SolicitudCreada $evento) use (&$publicados): void {
            $publicados[] = [$evento->solicitud_id, DB::transactionLevel()];
        });
        DB::beginTransaction();
        try {
            $solicitud = app(CrearSolicitud::class)->crear('Verificar el commit');
            $this->assertDatabaseHas('solicitudes', ['id' => $solicitud->id]);
            $this->assertSame([], $publicados);
            $this->assertDatabaseCount('auditorias_solicitud', 0);
            $this->assertDatabaseCount('notificaciones_simuladas', 0);
            DB::commit();
            $this->assertSame([[$solicitud->id, 0]], $publicados);
            $this->assertDatabaseCount('auditorias_solicitud', 1);
            $this->assertDatabaseCount('notificaciones_simuladas', 1);
        } finally {
            if (DB::transactionLevel() > 0) DB::rollBack();
        }
    }

    public function test_rollback_descarta_el_evento_y_las_dos_reacciones(): void
    {
        $publicados = 0;
        Event::listen(SolicitudCreada::class, function () use (&$publicados): void {
            $publicados++;
        });
        try {
            DB::transaction(function (): void {
                app(CrearSolicitud::class)->crear('Operacion que se revierte');
                throw new RuntimeException('Fallo deliberado de la prueba antes del commit');
            });
            $this->fail('Debio producirse la excepcion deliberada.');
        } catch (RuntimeException $error) {
            $this->assertSame('Fallo deliberado de la prueba antes del commit', $error->getMessage());
        }
        $this->assertSame(0, $publicados);
        $this->assertDatabaseCount('solicitudes', 0);
        $this->assertDatabaseCount('auditorias_solicitud', 0);
        $this->assertDatabaseCount('notificaciones_simuladas', 0);
    }

    public function test_asunto_invalido_no_guarda_ni_produce_reacciones(): void
    {
        $this->postJson('/api/solicitudes', [])->assertUnprocessable()->assertJsonValidationErrors('asunto');
        $this->assertDatabaseCount('solicitudes', 0);
        $this->assertDatabaseCount('auditorias_solicitud', 0);
        $this->assertDatabaseCount('notificaciones_simuladas', 0);
    }

    public function test_notificacion_funciona_sin_el_listener_de_auditoria(): void
    {
        Event::forget(SolicitudCreada::class);
        Event::listen(SolicitudCreada::class, NotificarResponsable::class);
        app(CrearSolicitud::class)->crear('Notificacion independiente');
        $this->assertDatabaseCount('notificaciones_simuladas', 1);
        $this->assertDatabaseCount('auditorias_solicitud', 0);
    }

    public function test_auditoria_funciona_sin_el_listener_de_notificacion(): void
    {
        Event::forget(SolicitudCreada::class);
        Event::listen(SolicitudCreada::class, RegistrarAuditoria::class);
        app(CrearSolicitud::class)->crear('Auditoria independiente');
        $this->assertDatabaseCount('auditorias_solicitud', 1);
        $this->assertDatabaseCount('notificaciones_simuladas', 0);
    }
}
