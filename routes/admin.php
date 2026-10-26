<?php

use App\Http\Controllers\Admin\LaptopSpecController;
use App\Http\Controllers\Admin\RuleController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'admin'])->group(function () {
    Route::get('/admin', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('admin/laptops', LaptopSpecController::class)->names('admin.laptops');
    // Aktivasi ulang laptop yang dinonaktifkan (admin-only).
    Route::patch('/admin/laptops/{spec}/activate', [LaptopSpecController::class, 'activate'])
        ->name('admin.laptops.activate');

    Route::resource('admin/rules', RuleController::class)->names('admin.rules');

    // Riwayat diagnosis seluruh pengguna (admin-only, read-only).
    Route::get('/admin/sessions', [SessionController::class, 'index'])->name('admin.sessions.index');
    Route::get('/admin/sessions/{session}', [SessionController::class, 'show'])->name('admin.sessions.show');

    // Manajemen pengguna: daftar + ubah role + reset password oleh admin.
    Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::patch('/admin/users/{user}/role', [UserController::class, 'updateRole'])->name('admin.users.role');
    Route::patch('/admin/users/{user}/password', [UserController::class, 'updatePassword'])->name('admin.users.password');
});