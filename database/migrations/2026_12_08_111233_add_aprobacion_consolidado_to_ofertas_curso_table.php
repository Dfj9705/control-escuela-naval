<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ofertas_curso', function (Blueprint $table) {
            $table->timestamp('consolidado_aprobado_at')->nullable();

            $table->foreignId('consolidado_aprobado_por')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->json('consolidado_aprobado')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ofertas_curso', function (Blueprint $table) {
            $table->dropConstrainedForeignId('consolidado_aprobado_por');
            $table->dropColumn([
                'consolidado_aprobado_at',
                'consolidado_aprobado',
            ]);
        });
    }
};
