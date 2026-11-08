<?php

use App\Http\Controllers\Admin\KbValidationController;
use App\Http\Controllers\Admin\LaptopSpecController;
use App\Http\Controllers\Admin\RuleController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\SimulationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TeknisiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'admin'])->group(function () {
    Route::get('/admin', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('admin/laptops', LaptopSpecController::class)->names('admin.laptops');
    // Aktivasi ulang laptop yang dinonaktifkan (admin-only).
    Route::patch('/admin/laptops/{spec}/activate', [LaptopSpecController::class, 'activate'])
        ->name('admin.laptops.activate');

    Route::resource('admin/rules', RuleController::class)->names('admin.rules');

    // Simulasi Forward Chaining (memakai service yang sudah ada).
    Route::get('/admin/simulation', [SimulationController::class, 'index'])->name('admin.simulation.index');
    Route::post('/admin/simulation/run', [SimulationController::class, 'run'])->name('admin.simulation.run');

    // Validasi Knowledge Base (read-only).
    Route::get('/admin/kb-validation', [KbValidationController::class, 'index'])->name('admin.kb-validation.index');

    // Panduan hak akses (halaman informasi statis berbasis role aktual).
    Route::get('/admin/access-guide', fn () => inertia('Admin/AccessGuide'))->name('admin.access-guide');

    // Riwayat diagnosis seluruh pengguna (admin-only, read-only).
    Route::get('/admin/sessions', [SessionController::class, 'index'])->name('admin.sessions.index');
    Route::get('/admin/sessions/{session}', [SessionController::class, 'show'])->name('admin.sessions.show');

    // Manajemen pengguna: daftar + ubah role + reset password oleh admin.
    Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::patch('/admin/users/{user}/role', [UserController::class, 'updateRole'])->name('admin.users.role');
    Route::patch('/admin/users/{user}/password', [UserController::class, 'updatePassword'])->name('admin.users.password');
});

Route::middleware(['web', 'auth', 'teknisi'])->prefix('teknisi')->name('teknisi.')->group(function () {
    Route::get('/', [TeknisiController::class, 'dashboard'])->name('dashboard');

    Route::get('/laptops', [TeknisiController::class, 'index'])->name('laptops.index');
    Route::get('/laptops/create', [TeknisiController::class, 'create'])->name('laptops.create');
    Route::post('/laptops', [TeknisiController::class, 'store'])->name('laptops.store');
    Route::get('/laptops/{laptop}/edit', [TeknisiController::class, 'edit'])->name('laptops.edit');
    Route::put('/laptops/{laptop}', [TeknisiController::class, 'update'])->name('laptops.update');

    Route::get('/submissions', [TeknisiController::class, 'submissions'])->name('submissions.index');
    Route::get('/verifications', [TeknisiController::class, 'verifications'])->name('verifications.index');
    Route::patch('/verifications/{laptop}/approve', [TeknisiController::class, 'approve'])->name('verifications.approve');
    Route::patch('/verifications/{laptop}/reject', [TeknisiController::class, 'reject'])->name('verifications.reject');
    Route::get('/verification-history', [TeknisiController::class, 'history'])->name('verifications.history');
});