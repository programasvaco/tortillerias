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
        Schema::create('ventas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tienda_id')->constrained()->onDelete('cascade');
            $table->foreignId('cliente_id')->constrained()->onDelete('cascade');
            $table->foreignId('articulo_id')->constrained()->onDelete('cascade');
            $table->date('fecha_venta');
            $table->integer('cantidad');
            $table->decimal('precio_unitario', 10, 2);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('descuento', 10, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->string('tipo_venta', 50)->default('contado'); // contado, credito
            $table->string('estado_venta', 50)->default('completada'); // completada, pendiente, cancelada
            $table->text('observaciones')->nullable();
            $table->timestamps();

            // Índices compuestos para optimizar consultas
            $table->index(['tienda_id', 'fecha_venta']);
            $table->index(['cliente_id', 'fecha_venta']);
            $table->index(['articulo_id', 'fecha_venta']);
            $table->index(['fecha_venta', 'estado_venta']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ventas');
    }
};
