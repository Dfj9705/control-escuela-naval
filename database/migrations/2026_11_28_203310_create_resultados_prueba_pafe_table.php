<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('resultados_prueba_pafe', function (Blueprint $table) {
            $table->id();

            $table->foreignId('intento_pafe_id')
                ->constrained('intentos_pafe')
                ->restrictOnDelete();

            $table->foreignId('prueba_fisica_pafe_id')
                ->constrained('pruebas_fisicas_pafe')
                ->restrictOnDelete();

            $table->unsignedInteger('marca');
            $table->decimal('puntaje', 8, 4)->nullable();
            $table->timestamps();

            $table->unique(
                ['intento_pafe_id', 'prueba_fisica_pafe_id'],
                'resultados_pafe_intento_prueba_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resultados_prueba_pafe');
    }
};
