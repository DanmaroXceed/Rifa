<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ganadores de rifas anteriores: quedan fuera del sorteo (se cruzan por numero_emp).
     */
    public function up(): void
    {
        Schema::create('ganadores_anteriores', function (Blueprint $table) {
            $table->id();
            $table->string('numero_emp', 20)->unique();
            $table->string('nombre', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ganadores_anteriores');
    }
};
