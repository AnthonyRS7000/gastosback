<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\GastoController;

// Auth (sin protección)
Route::post('/register', [UsuarioController::class, 'register']);
Route::post('/login', [UsuarioController::class, 'login']);

// Rutas protegidas
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [UsuarioController::class, 'me']);
    Route::post('/logout', [UsuarioController::class, 'logout']);

    // Tipos
    Route::get('/tipos', [GastoController::class, 'listarTipos']);
    Route::post('/tipos', [GastoController::class, 'crearTipo']);

    // Presupuestos
    Route::get('/presupuestos', [GastoController::class, 'indexPresupuestos']);
    Route::post('/presupuestos', [GastoController::class, 'storePresupuesto']);
    Route::get('/presupuestos/{id}', [GastoController::class, 'showPresupuesto']);
    Route::put('/presupuestos/{id}', [GastoController::class, 'updatePresupuesto']);
    Route::delete('/presupuestos/{id}', [GastoController::class, 'destroyPresupuesto']);
    Route::get('/presupuestos/{id}/estadisticas', [GastoController::class, 'estadisticasPresupuesto']); // 👈 NUEVA

    // Gastos
    Route::get('/gastos', [GastoController::class, 'indexGastos']);
    Route::post('/gastos', [GastoController::class, 'storeGasto']);
    Route::get('/gastos/{id}', [GastoController::class, 'showGasto']);
    Route::put('/gastos/{id}', [GastoController::class, 'updateGasto']);
    Route::delete('/gastos/{id}', [GastoController::class, 'destroyGasto']);
});
