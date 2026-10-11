<?php

use App\Http\Controllers\DiagnosticSessionController;
use Illuminate\Support\Facades\Route;

Route::get('/user', function () {
    return auth()->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/diagnostic-sessions', [DiagnosticSessionController::class, 'storeApi']);
    Route::get('/diagnostic-sessions/{id}', [DiagnosticSessionController::class, 'showApi']);
});
