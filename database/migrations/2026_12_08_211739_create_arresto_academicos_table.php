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
        Schema::create('arrestos_academicos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inscripcion_curso_id')
                ->constrained('inscripciones_curso', indexName: 'arresto_acad_inscripcion_fk')
                ->restrictOnDelete();

            $table->string('tipo_resultado', 20);
            $table->unsignedSmallInteger('numero_resultado');
            $table->decimal('nota_sobre_100', 5, 2);
            $table->unsignedTinyInteger('dias_arresto');

            $table->foreignId('registrado_por')
                ->constrained('users', indexName: 'arresto_acad_usuario_fk')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['inscripcion_curso_id', 'tipo_resultado', 'numero_resultado'],
                'arresto_acad_resultado_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arrestos_academicos');
    }
};
