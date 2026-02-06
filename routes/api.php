<?php

use App\Http\Controllers\API\AuthController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\API\SaleController;
use App\Http\Controllers\API\SyncController;


// Routes publiques
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Routes protégées par Sanctum
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Sales CRUD complet
    Route::get('/sales', [SaleController::class, 'index']);       // Liste toutes les ventes
    Route::post('/sales', [SaleController::class, 'store']);      // Créer une vente
    Route::get('/sales/{sale}', [SaleController::class, 'show']); // Détails d’une vente
    Route::put('/sales/{sale}', [SaleController::class, 'update']); // Mettre à jour
    Route::delete('/sales/{sale}', [SaleController::class, 'destroy']); // Supprimer

    // Synchronisation
    Route::post('/sync', [SyncController::class, 'sync']);
    // Route::post('/sales/sync', [SaleController::class, 'sync']);
});
