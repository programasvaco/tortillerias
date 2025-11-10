<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Articulo extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'descripcion',
        'unidad',
        'precio',
        'precio_minimo',
        'estado'
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'precio_minimo' => 'decimal:2',
        'estado' => 'boolean'
    ];
}