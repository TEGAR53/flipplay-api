<?php

use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes for FlipPlay REST API
|--------------------------------------------------------------------------
|
| Seluruh endpoint didaftarkan di routes/api.php dan dapat diverifikasi
| menggunakan perintah: php artisan route:list
|
*/

// --- CRUD Standar Entitas Media ---
Route::apiResource('media', MediaController::class)->parameters([
    'media' => 'media',
]);

// --- CRUD Standar Entitas Pengguna (User) ---
Route::apiResource('users', UserController::class)->parameters([
    'users' => 'user',
]);

// --- Custom Actions: Koleksi Media Pengguna (Many-to-Many Relationship) ---
// Menampilkan koleksi media milik seorang pengguna
Route::get('/users/{user}/collection', [UserController::class, 'getCollection']);

// Menambahkan media ke koleksi pribadi pengguna (attach relasi)
Route::post('/users/{user}/collection', [UserController::class, 'addToCollection']);

// Menghapus media dari koleksi pengguna (detach relasi)
Route::delete('/users/{user}/collection/{media}', [UserController::class, 'removeFromCollection']);
