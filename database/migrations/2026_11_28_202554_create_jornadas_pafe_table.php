<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('jornadas_pafe', function (Blueprint $table) {
            $table->id();

            $table->foreignId('periodo_academico_id')
                ->constrained('periodos_academicos')
                ->restrictOnDelete();

            $table->date('fecha_programada');
            $table->timestamps();

            $table->index(['periodo_academico_id', 'fecha_programada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jornadas_pafe');
    }
};
