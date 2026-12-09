<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cumplimientos_sancion', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sancion_disciplinaria_id')
                ->constrained('sanciones_disciplinarias')
                ->restrictOnDelete();

            $table->date('fecha_cumplimiento');
            $table->unsignedSmallInteger('horas_cumplidas');

            $table->foreignId('registrado_por')
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('observacion')->nullable();
            $table->timestamps();

            $table->index('fecha_cumplimiento');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cumplimientos_sancion');
    }
};
