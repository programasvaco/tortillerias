<?php

use App\Http\Controllers\Api\ArticuloController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\TiendaController;
use App\Http\Controllers\Api\VentaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Rutas públicas
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Rutas protegidas con Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    
    // CRUD de Artículos
    Route::apiResource('articulos', ArticuloController::class);
    
    // CRUD de Clientes
    Route::apiResource('clientes', ClienteController::class);

    // CRUD de Tiendas
    Route::apiResource('tiendas', TiendaController::class);

    // CRUD de Ventas
    Route::apiResource('ventas', VentaController::class);
    
    // Rutas adicionales para clientes
    Route::post('/clientes/{id}/actualizar-saldo', [ClienteController::class, 'actualizarSaldo']);
    Route::get('/clientes-saldo/mayor-a', [ClienteController::class, 'conSaldoMayorA']);

    // Rutas adicionales para tiendas
    Route::post('/tiendas/{id}/cambiar-estatus', [TiendaController::class, 'cambiarEstatus']);
    Route::get('/tiendas-activas', [TiendaController::class, 'activas']);
    Route::get('/tiendas-estadisticas', [TiendaController::class, 'estadisticas']);
    Route::get('/tiendas-buscar', [TiendaController::class, 'buscar']);

    // Rutas adicionales para ventas (estadísticas y reportes)
    Route::get('/ventas-estadisticas/por-tienda', [VentaController::class, 'estadisticasPorTienda']);
    Route::get('/ventas-estadisticas/por-articulo', [VentaController::class, 'ventasPorArticulo']);
    Route::get('/ventas-estadisticas/por-cliente', [VentaController::class, 'ventasPorCliente']);
    Route::get('/ventas-resumen/general', [VentaController::class, 'resumenGeneral']);
});