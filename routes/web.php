<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ArticuloController;
use App\Http\Controllers\Web\ClienteController;
use App\Http\Controllers\Web\TiendaController;
use App\Http\Controllers\Web\VentaController;
use Illuminate\Support\Facades\Route;

// Rutas públicas
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Rutas protegidas
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // // Módulos
    // Route::resource('articulos', ArticuloController::class);
    // Route::resource('clientes', ClienteController::class);
    // Route::resource('tiendas', TiendaController::class);
    // Route::resource('ventas', VentaController::class);
});