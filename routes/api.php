<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CreatorStudioController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// PUBLIC ROUTES (Dapat diakses tanpa token JWT)
// =========================================================================
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::get('/media', [MediaController::class, 'index']);
Route::get('/media/{media}', [MediaController::class, 'show']);

// =========================================================================
// PROTECTED ROUTES (Wajib menyertakan Bearer JWT Token - auth:api)
// =========================================================================
Route::middleware('auth:api')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });

    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::get('/users/{user}/collection', [UserController::class, 'getCollection']);
    Route::post('/users/{user}/collection', [UserController::class, 'addToCollection']);
    Route::delete('/users/{user}/collection/{media}', [UserController::class, 'removeFromCollection']);

    // Creator Studio (Hanya dapat diakses oleh role: creator)
    Route::prefix('creator-studio')
        ->middleware('role:creator')
        ->group(function () {
            Route::apiResource('media', CreatorStudioController::class)->parameters([
                'media' => 'media',
            ]);
            Route::post('/media/{media}/thumbnail', [CreatorStudioController::class, 'uploadThumbnail']);
        });
});
