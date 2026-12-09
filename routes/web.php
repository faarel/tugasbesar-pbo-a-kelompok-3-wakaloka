<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'aplikasi' => 'Wakaloka API',
    'tagline' => 'Explore Wakatobi, Support Local',
    'dokumentasi' => 'Lihat README.md untuk daftar endpoint di bawah /api',
]));
