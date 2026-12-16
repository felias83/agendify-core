<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\ServiceController;
use App\Http\Controllers\Api\V1\ProviderController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\ProviderAvailabilityController;
use App\Http\Controllers\Api\V1\AppointmentActionController;



// ==========================================
// RUTAS PÚBLICAS
// ==========================================
Route::post('/v1/register', [AuthController::class, 'register']);
Route::post('/v1/login', [AuthController::class, 'login']);

// Consulta de proveedores 
Route::get('/v1/providers', [ProviderController::class, 'index']);
Route::get('/v1/providers/{provider}', [ProviderController::class, 'show']);


// Lectura de servicios
Route::get('/v1/services', [ServiceController::class, 'index']);
Route::get('/v1/services/{service}', [ServiceController::class, 'show']);


// ==========================================
// RUTAS PROTEGIDAS (Sanctum)
// ==========================================
Route::prefix('v1')->middleware('auth:sanctum')->group(function () {

    // Perfil y Sesión
    Route::get('/user', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Citas (Clientes crean, Proveedores/Admins gestionan)
    Route::apiResource('appointments', AppointmentController::class);
    Route::patch('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])
        ->middleware('role:provider,admin');

    Route::get('/providers/{provider}/availability', [ProviderAvailabilityController::class, '__invoke']);
    Route::patch('/appointments/{appointment}/cancel', [AppointmentActionController::class, 'cancel']);
    Route::patch('/appointments/{appointment}/complete', [AppointmentActionController::class, 'complete']);

    // ======================================
    // RUTAS EXCLUSIVAS DE ADMINISTRADOR
    // ======================================
    Route::middleware('role:admin')->group(function () {
        // Gestión de Proveedores
        Route::post('/providers', [ProviderController::class, 'store']);
        Route::post('/providers/{provider}/assign-user', [ProviderController::class, 'assignToUser']);

        // Gestión del Catálogo de Servicios (Crear, Editar, Eliminar)
        Route::apiResource('services', ServiceController::class)->except(['index', 'show']);
    });
});