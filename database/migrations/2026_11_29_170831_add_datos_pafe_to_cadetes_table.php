<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cadetes', function (Blueprint $table) {
            $table->string('genero', 20)->nullable();
            $table->decimal('peso_libras', 6, 2)->nullable();
            $table->decimal('estatura_metros', 5, 3)->nullable();
            $table->string('perfil_biofisico', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cadetes', function (Blueprint $table) {
            $table->dropColumn([
                'genero',
                'peso_libras',
                'estatura_metros',
                'perfil_biofisico',
            ]);
        });
    }
};
