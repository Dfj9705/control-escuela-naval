<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('programaciones_cumplimiento_sancion', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sancion_disciplinaria_id')
                ->constrained('sanciones_disciplinarias', indexName: 'prog_cumpl_sancion_fk')
                ->restrictOnDelete();

            $table->date('fecha_programada');
            $table->unsignedSmallInteger('horas_programadas');

            $table->foreignId('programado_por')
                ->constrained('users', indexName: 'prog_cumpl_usuario_fk')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['sancion_disciplinaria_id', 'fecha_programada'],
                'programacion_sancion_fecha_unique',
            );

            $table->index('fecha_programada', 'prog_cumpl_fecha_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programaciones_cumplimiento_sancion');
    }
};
