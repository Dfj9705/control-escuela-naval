<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ofertas_curso', function (Blueprint $table) {
            $table->string('esquema_evaluacion', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ofertas_curso', function (Blueprint $table) {
            $table->dropColumn('esquema_evaluacion');
        });
    }
};
