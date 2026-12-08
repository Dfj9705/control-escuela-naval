<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pensum_cursos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pensum_id')
                ->constrained('pensums')
                ->restrictOnDelete();

            $table->foreignId('semestre_id')
                ->constrained('semestres')
                ->restrictOnDelete();

            $table->foreignId('curso_id')
                ->constrained('cursos')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['pensum_id', 'semestre_id', 'curso_id'],
                'pensum_cursos_asignacion_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pensum_cursos');
    }
};
