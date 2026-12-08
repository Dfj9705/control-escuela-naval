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
        Schema::table('evaluaciones_curso', function (Blueprint $table) {
            $table->unique(
                ['oferta_curso_id', 'id'],
                'evaluaciones_curso_oferta_id_unique'
            );
        });

        Schema::table('inscripciones_curso', function (Blueprint $table) {
            $table->unique(
                ['oferta_curso_id', 'id'],
                'inscripciones_curso_oferta_id_unique'
            );
        });

        Schema::create('calificaciones_curso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('oferta_curso_id');
            $table->foreignId('evaluacion_curso_id');
            $table->foreignId('inscripcion_curso_id');
            $table->decimal('punteo_obtenido', 7, 2)->unsigned();
            $table->timestamps();

            $table->foreign(
                ['oferta_curso_id', 'evaluacion_curso_id'],
                'calificaciones_curso_evaluacion_fk'
            )->references(['oferta_curso_id', 'id'])
                ->on('evaluaciones_curso')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->foreign(
                ['oferta_curso_id', 'inscripcion_curso_id'],
                'calificaciones_curso_inscripcion_fk'
            )->references(['oferta_curso_id', 'id'])
                ->on('inscripciones_curso')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->unique(
                ['evaluacion_curso_id', 'inscripcion_curso_id'],
                'calificaciones_curso_evaluacion_inscripcion_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calificaciones_curso');

        Schema::table('inscripciones_curso', function (Blueprint $table) {
            $table->dropUnique('inscripciones_curso_oferta_id_unique');
        });

        Schema::table('evaluaciones_curso', function (Blueprint $table) {
            $table->dropUnique('evaluaciones_curso_oferta_id_unique');
        });
    }
};
