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
        Schema::create('ofertas_curso', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pensum_curso_id')
                ->constrained('pensum_cursos')
                ->restrictOnDelete();

            $table->foreignId('periodo_academico_id')
                ->constrained('periodos_academicos')
                ->restrictOnDelete();

            $table->string('grupo', 50);
            $table->timestamps();

            $table->unique(
                ['pensum_curso_id', 'periodo_academico_id', 'grupo'],
                'ofertas_curso_grupo_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ofertas_curso');
    }
};
