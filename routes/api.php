<?php

use App\Http\Controllers\Auth\ApiAuthController;
use App\Http\Controllers\DiagnosticSessionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| REST API prefixed /api/*
| Authenticated via Laravel Sanctum Bearer Token (auth:sanctum).
| Tidak terkait dengan session web (Inertia) — dual auth system.
|
*/

// ─── Auth (public, rate-limited) ────────────────────────────────────────────
// Login: dua lapisan — IP global (10/mnt) DAN email+IP (5/mnt).
// Register: 10/mnt per IP.
Route::post('/auth/register', [ApiAuthController::class, 'register'])
    ->middleware('throttle:auth-ip');

Route::post('/auth/login', [ApiAuthController::class, 'login'])
    ->middleware([
        'throttle:auth-ip',
        'throttle:auth-email-ip',
    ]);

// ─── Authenticated routes (Sanctum Bearer) ─────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {
    // Logout: revoke token aktif saja
    Route::post('/auth/logout', [ApiAuthController::class, 'logout']);

    // Profil user aktif
    Route::get('/user', [ApiAuthController::class, 'user']);

    // Riwayat diagnosis (list + detail) — GET, tidak di-throttle diagnosis.
    Route::get('/diagnostic-sessions', [DiagnosticSessionController::class, 'indexApi']);
    Route::get('/diagnostic-sessions/{id}', [DiagnosticSessionController::class, 'showApi']);
});

// ─── Buat Diagnosis (POST) ──────────────────────────────────────────────────
// PENTING: auth:sanctum dan throttle:diagnosis di-urutkan EKSPLISIT di
// route-level. Jika throttle diletakkan hanya sebagai route middleware di
// dalam group auth, pipeline Laravel mengeksekusinya SEBELUM group middleware
// (auth:sanctum) — akibatnya $request->user() null di limiter dan SEMUA user
// berbagi satu bucket rate limit. Dengan urutan ini, user terautentikasi
// terlebih dahulu, lalu limiter membaca user ID untuk bucket terpisah.
Route::post('/diagnostic-sessions', [DiagnosticSessionController::class, 'storeApi'])
    ->middleware(['auth:sanctum', 'throttle:diagnosis']);
