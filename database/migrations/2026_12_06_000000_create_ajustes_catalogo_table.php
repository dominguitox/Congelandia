<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ajustes_catalogo', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->boolean('solo_con_imagen')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ajustes_catalogo');
    }
};
