<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('participaciones_pafe', function (Blueprint $table) {
            $table->id();

            $table->foreignId('jornada_pafe_id')
                ->constrained('jornadas_pafe')
                ->restrictOnDelete();

            $table->foreignId('cadete_id')
                ->constrained('cadetes')
                ->restrictOnDelete();

            $table->string('estado', 30)->default('pendiente');
            $table->string('motivo_pendiente', 30)->nullable();
            $table->timestamps();

            $table->unique(['jornada_pafe_id', 'cadete_id']);
            $table->index(['cadete_id', 'jornada_pafe_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participaciones_pafe');
    }
};
