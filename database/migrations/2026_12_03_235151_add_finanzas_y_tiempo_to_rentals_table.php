<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->integer('precio_unitario')->default(0)->after('cantidad_tiempo');
            $table->integer('total')->default(0)->after('precio_unitario');
            $table->timestamp('fecha_fin')->nullable()->after('total');
        });
    }

    public function down(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->dropColumn(['precio_unitario', 'total', 'fecha_fin']);
        });
    }
};