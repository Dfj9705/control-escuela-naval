<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ofertas_curso', function (Blueprint $table) {
            $table->foreignId('instructor_user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ofertas_curso', function (Blueprint $table) {
            $table->dropConstrainedForeignId('instructor_user_id');
        });
    }
};
