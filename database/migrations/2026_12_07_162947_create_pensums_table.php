<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pensums', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('version', 50);
            $table->boolean('activo')->default(false);
            $table->timestamps();

            $table->unique(['nombre', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pensums');
    }
};
