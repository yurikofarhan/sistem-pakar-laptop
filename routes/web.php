<?php

use App\Http\Controllers\DiagnosticSessionController;
use App\Http\Controllers\LaptopSpecController;
use App\Services\ExampleService;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return inertia('Home');
});

Route::get('/test-service', function (ExampleService $service) {
    return response($service->hello());
});

Route::middleware('auth')->group(function () {
    Route::resource('laptop-specs', LaptopSpecController::class);
    Route::resource('diagnostic-sessions', DiagnosticSessionController::class);
});
