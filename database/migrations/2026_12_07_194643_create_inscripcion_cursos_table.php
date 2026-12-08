<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inscripciones_curso', function (Blueprint $table) {
            $table->id();

            $table->foreignId('oferta_curso_id')
                ->constrained('ofertas_curso')
                ->restrictOnDelete();

            $table->foreignId('asignacion_semestre_id')
                ->constrained('asignaciones_semestre')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['oferta_curso_id', 'asignacion_semestre_id'],
                'inscripciones_curso_oferta_asignacion_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscripciones_curso');
    }
};
