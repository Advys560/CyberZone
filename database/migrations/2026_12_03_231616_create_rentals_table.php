<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
{
    Schema::create('rentals', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->string('categoria'); // PC, Consola, Película
        $table->string('producto');  // Ej: PC Gamer #3, PS5, Película Dune 2
        $table->integer('cantidad_tiempo'); // Horas o días
        $table->string('estado')->default('pendiente'); // pendiente, aprobado, rechazado
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rentals');
    }

    
};
