<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('evaluaciones_curso', function (Blueprint $table) {
            $table->id();

            $table->foreignId('oferta_curso_id')
                ->constrained('ofertas_curso')
                ->restrictOnDelete();

            $table->string('nombre', 150);
            $table->string('tipo', 30);
            $table->unsignedSmallInteger('numero');
            $table->decimal('punteo_maximo', 7, 2);
            $table->decimal('aporte_puntos', 5, 2);
            $table->timestamps();

            $table->unique(
                ['oferta_curso_id', 'tipo', 'numero'],
                'evaluaciones_curso_tipo_numero_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluaciones_curso');
    }
};
