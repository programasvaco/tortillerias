<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tienda extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'direccion',
        'estatus',
        'telefono',
        'email',
        'horario'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Valores permitidos para el campo estatus
     */
    public static function estatusPermitidos(): array
    {
        return ['activa', 'inactiva', 'mantenimiento'];
    }

    /**
     * Scope para tiendas activas
     */
    public function scopeActivas($query)
    {
        return $query->where('estatus', 'activa');
    }

    /**
     * Scope para tiendas inactivas
     */
    public function scopeInactivas($query)
    {
        return $query->where('estatus', 'inactiva');
    }

    /**
     * Scope para buscar por nombre
     */
    public function scopePorNombre($query, $nombre)
    {
        return $query->where('nombre', 'like', "%{$nombre}%");
    }

    /**
     * Scope para filtrar por estatus
     */
    public function scopePorEstatus($query, $estatus)
    {
        return $query->where('estatus', $estatus);
    }

    /**
     * Verificar si la tienda está activa
     */
    public function estaActiva(): bool
    {
        return $this->estatus === 'activa';
    }

    /**
     * Activar tienda
     */
    public function activar(): void
    {
        $this->update(['estatus' => 'activa']);
    }

    /**
     * Desactivar tienda
     */
    public function desactivar(): void
    {
        $this->update(['estatus' => 'inactiva']);
    }

    /**
     * Poner en mantenimiento
     */
    public function ponerEnMantenimiento(): void
    {
        $this->update(['estatus' => 'mantenimiento']);
    }
}