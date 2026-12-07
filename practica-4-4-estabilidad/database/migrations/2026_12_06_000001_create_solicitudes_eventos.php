<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes', function (Blueprint $table): void {
            $table->id();
            $table->string('asunto', 180);
            $table->uuid('correlation_id')->unique();
            $table->timestamps();
        });
        Schema::create('auditorias_solicitud', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('solicitud_id')->unique()->constrained('solicitudes');
            $table->uuid('correlation_id')->index();
            $table->string('accion');
            $table->string('evento_fecha', 40);
            $table->unsignedInteger('nivel_transaccion');
            $table->timestamp('created_at');
        });
        Schema::create('notificaciones_simuladas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('solicitud_id')->unique()->constrained('solicitudes');
            $table->uuid('correlation_id')->index();
            $table->string('mensaje');
            $table->string('estado');
            $table->string('evento_fecha', 40);
            $table->unsignedInteger('nivel_transaccion');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones_simuladas');
        Schema::dropIfExists('auditorias_solicitud');
        Schema::dropIfExists('solicitudes');
    }
};
