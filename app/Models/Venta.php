<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Venta extends Model
{
    use HasFactory;

    protected $fillable = [
        'tienda_id',
        'cliente_id',
        'articulo_id',
        'fecha_venta',
        'cantidad',
        'precio_unitario',
        'subtotal',
        'descuento',
        'total',
        'tipo_venta',
        'estado_venta',
        'observaciones'
    ];

    protected $casts = [
        'fecha_venta' => 'date',
        'cantidad' => 'integer',
        'precio_unitario' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'descuento' => 'decimal:2',
        'total' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Relación con Tienda
     */
    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class);
    }

    /**
     * Relación con Cliente
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * Relación con Artículo
     */
    public function articulo(): BelongsTo
    {
        return $this->belongsTo(Articulo::class);
    }

    /**
     * Tipos de venta permitidos
     */
    public static function tiposVentaPermitidos(): array
    {
        return ['contado', 'credito'];
    }

    /**
     * Estados de venta permitidos
     */
    public static function estadosVentaPermitidos(): array
    {
        return ['completada', 'pendiente', 'cancelada'];
    }

    /**
     * Scope para ventas en un rango de fechas
     */
    public function scopeEntreFechas($query, $fechaInicio, $fechaFin)
    {
        return $query->whereBetween('fecha_venta', [$fechaInicio, $fechaFin]);
    }

    /**
     * Scope para ventas de una tienda específica
     */
    public function scopePorTienda($query, $tiendaId)
    {
        return $query->where('tienda_id', $tiendaId);
    }

    /**
     * Scope para ventas de un cliente específico
     */
    public function scopePorCliente($query, $clienteId)
    {
        return $query->where('cliente_id', $clienteId);
    }

    /**
     * Scope para ventas de un artículo específico
     */
    public function scopePorArticulo($query, $articuloId)
    {
        return $query->where('articulo_id', $articuloId);
    }

    /**
     * Scope para ventas completadas
     */
    public function scopeCompletadas($query)
    {
        return $query->where('estado_venta', 'completada');
    }

    /**
     * Calcular totales antes de guardar
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($venta) {
            $venta->calcularTotales();
        });

        static::updating(function ($venta) {
            $venta->calcularTotales();
        });
    }

    /**
     * Calcular subtotal y total
     */
    public function calcularTotales(): void
    {
        $this->subtotal = $this->cantidad * $this->precio_unitario;
        $this->total = $this->subtotal - $this->descuento;
    }

    /**
     * Verificar si la venta está completada
     */
    public function estaCompletada(): bool
    {
        return $this->estado_venta === 'completada';
    }
}