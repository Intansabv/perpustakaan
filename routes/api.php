<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\BorrowingController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FineController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ReturnController;
use Illuminate\Support\Facades\Route;

// ==== Public ====
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);

// ==== Authenticated (semua role) ====
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Buku: semua role boleh lihat (anggota hanya baca, tidak CRUD)
    Route::get('/books', [BookController::class, 'index']);
    Route::get('/books/categories', [BookController::class, 'categories']);
    Route::get('/books/{book}', [BookController::class, 'show']);

    // Peminjaman: index & store bisa diakses admin & anggota (anggota = pengajuan mandiri)
    Route::get('/borrowings', [BorrowingController::class, 'index']);
    Route::post('/borrowings', [BorrowingController::class, 'store'])->middleware('role:admin,anggota');
    Route::get('/borrowings/{borrowing}', [BorrowingController::class, 'show']);

    // Denda: index dilihat admin & anggota (anggota hanya miliknya, dibatasi di controller)
    Route::get('/fines', [FineController::class, 'index']);
    Route::get('/fines/history', [FineController::class, 'history']);

    // Dashboard per role
    Route::get('/dashboard/admin', [DashboardController::class, 'admin'])->middleware('role:admin');
    Route::get('/dashboard/member', [DashboardController::class, 'member'])->middleware('role:anggota');
    Route::get('/dashboard/pemimpin', [DashboardController::class, 'pemimpin'])->middleware('role:pemimpin,admin');

    // ==== Admin only ====
    Route::middleware('role:admin')->group(function () {
        Route::post('/books', [BookController::class, 'store']);
        Route::post('/books/{book}', [BookController::class, 'update']); // POST + _method=PUT (upload file)
        Route::delete('/books/{book}', [BookController::class, 'destroy']);

        Route::apiResource('members', MemberController::class)->except(['index', 'show']);
        Route::get('/members', [MemberController::class, 'index']);
        Route::get('/members/{member}', [MemberController::class, 'show']);

        Route::patch('/borrowings/{borrowing}/approve', [BorrowingController::class, 'approve']);
        Route::patch('/borrowings/{borrowing}/reject', [BorrowingController::class, 'reject']);

        Route::post('/returns', [ReturnController::class, 'store']);
        Route::post('/fines/pay', [FineController::class, 'pay']);
    });

    // ==== Pemimpin (read-only reports) — admin juga boleh mengakses laporan ====
    Route::middleware('role:pemimpin,admin')->prefix('reports')->group(function () {
        Route::get('/books', [ReportController::class, 'books']);
        Route::get('/borrowings', [ReportController::class, 'borrowings']);
        Route::get('/returns', [ReportController::class, 'returns']);
        Route::get('/fines', [ReportController::class, 'fines']);
        Route::get('/members', [ReportController::class, 'members']);
    });
});
