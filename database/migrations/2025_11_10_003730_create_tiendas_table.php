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
        Schema::create('tiendas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->text('direccion')->nullable();
            $table->enum('estatus', ['activa', 'inactiva', 'mantenimiento'])->default('activa');
            $table->string('telefono', 20)->nullable();
            $table->string('email', 100)->nullable();
            $table->text('horario')->nullable();
            $table->timestamps();

            // Índices
            $table->index('estatus');
            $table->index('nombre');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tiendas');
    }
};
