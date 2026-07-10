<?php

use Illuminate\Support\Facades\Route;

// Backend ini murni API; frontend React berjalan terpisah (Vite dev server).
Route::get('/', function () {
    return response()->json([
        'name' => 'Perpustakaan API',
        'status' => 'ok',
    ]);
});
