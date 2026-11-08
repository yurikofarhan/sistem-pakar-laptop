<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DiagnosticSessionController;
use App\Http\Controllers\ProfileController;
use App\Services\ExampleService;
use App\Services\ForwardChainingService;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return inertia('Home');
});

// Authentication routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

if (app()->environment('local')) {
    Route::get('/test-service', function (ExampleService $service) {
        return $service->hello();
    });

    Route::get('/test-forward-chaining', function () {
        $service = new \App\Services\ForwardChainingService();
        return response('ForwardChainingService instantiated successfully');
    });
}

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Route resource `laptop-specs` dihapus: merender halaman LaptopSpec/Index
    // yang tidak pernah ada di resources/js/Pages (dead route, 500).
    // CRUD laptop yang valid tetap di routes/admin.php (admin.laptops.*).
    // Resource dibatasi method yang ada di controller (edit/update/destroy
    // tidak pernah diimplementasikan — mendaftarkannya hanya membuat route
    // yang selalu 500).
    Route::resource('diagnostic-sessions', DiagnosticSessionController::class)
        ->only(['index', 'create', 'store', 'show']);
});
