<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PemesananController;
use App\Http\Controllers\PetugasTiketController;
use App\Http\Controllers\WisataController;
use Illuminate\Support\Facades\Route;

// Publik
Route::post('/daftar', [AuthController::class, 'daftar']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('/wisata', [WisataController::class, 'index']);
Route::get('/wisata/{id}', [WisataController::class, 'show'])->whereNumber('id');

// Perlu token
Route::middleware('token')->group(function () {
    Route::get('/saya', [AuthController::class, 'saya']);

    Route::middleware('peran:wisatawan')->group(function () {
        Route::post('/pemesanan', [PemesananController::class, 'store']);
        Route::get('/pemesanan', [PemesananController::class, 'index']);
        Route::get('/tiket/{id}', [PemesananController::class, 'tiket']);
    });

    Route::middleware('peran:petugas')->prefix('petugas')->group(function () {
        Route::get('/tiket/{id}', [PetugasTiketController::class, 'cari']);
        Route::post('/tiket/{id}/validasi', [PetugasTiketController::class, 'validasi']);
    });
});
