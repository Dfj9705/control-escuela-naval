<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('historial_correcciones_pafe', function (Blueprint $table) {
            $table->id();

            $table->foreignId('intento_pafe_id')
                ->constrained('intentos_pafe')
                ->restrictOnDelete();

            $table->foreignId('revocado_por_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('revocado_en');
            $table->text('motivo');
            $table->json('resultado_anterior');

            $table->index(
                ['intento_pafe_id', 'revocado_en'],
                'historial_pafe_intento_fecha_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_correcciones_pafe');
    }
};
