<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('intentos_pafe', function (Blueprint $table) {
            $table->id();

            $table->foreignId('participacion_pafe_id')
                ->constrained('participaciones_pafe')
                ->restrictOnDelete();

            $table->foreignId('oficial_examinador_id')
                ->constrained('oficiales')
                ->restrictOnDelete();

            $table->foreignId('version_baremo_pafe_id')
                ->constrained('versiones_baremo_pafe')
                ->restrictOnDelete();

            $table->foreignId('registrado_por_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('confirmado_por_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->date('fecha_efectiva');
            $table->unsignedTinyInteger('edad_cumplida');
            $table->string('categoria_aplicada', 20);
            $table->string('estado', 30);
            $table->text('observaciones')->nullable();

            $table->decimal('peso_libras', 6, 2)->nullable();
            $table->decimal('estatura_metros', 5, 3)->nullable();
            $table->string('perfil_biofisico', 100)->nullable();
            $table->decimal('imc', 6, 2)->nullable();

            $table->decimal('nota_final', 8, 4)->nullable();
            $table->dateTime('confirmado_en')->nullable();
            $table->timestamps();

            $table->index(
                ['participacion_pafe_id', 'fecha_efectiva'],
                'intentos_pafe_participacion_fecha_idx'
            );

            // MySQL admite varios NULL en un índice único.
            $table->unsignedBigInteger('participacion_confirmada_id')
                ->nullable()
                ->storedAs(
                    "CASE WHEN estado = 'confirmado' THEN participacion_pafe_id ELSE NULL END"
                );

            $table->unique(
                'participacion_confirmada_id',
                'intentos_pafe_una_confirmacion_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intentos_pafe');
    }
};
