<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('escalas_puntuacion_pafe', function (Blueprint $table) {
            $table->id();

            $table->foreignId('version_baremo_pafe_id')
                ->constrained('versiones_baremo_pafe')
                ->restrictOnDelete();

            $table->foreignId('prueba_fisica_pafe_id')
                ->constrained('pruebas_fisicas_pafe')
                ->restrictOnDelete();

            $table->string('categoria', 20);
            $table->unsignedTinyInteger('edad');
            $table->unsignedInteger('marca');
            $table->unsignedSmallInteger('puntaje');
            $table->timestamps();

            $table->unique(
                [
                    'version_baremo_pafe_id',
                    'prueba_fisica_pafe_id',
                    'categoria',
                    'edad',
                    'marca',
                ],
                'escalas_pafe_version_prueba_categoria_edad_marca_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escalas_puntuacion_pafe');
    }
};
