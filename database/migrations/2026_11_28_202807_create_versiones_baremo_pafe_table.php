<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('versiones_baremo_pafe', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('documento_fuente');
            $table->date('vigente_desde')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('versiones_baremo_pafe');
    }
};
