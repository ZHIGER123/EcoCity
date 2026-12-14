<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VolunteerApplicationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
});

// --- Модуль B. Учётные записи (п. 5) ---

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');

    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

// Выход — только POST; GET на /logout возвращает 405 (п. 3.2).
Route::post('/logout', [LogoutController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'not-blocked', 'password-changed'])->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/profile/password', [ProfileController::class, 'passwordForm'])->name('profile.password');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
});

// --- Модуль B. Администрирование (п. 5.4, 5.5) ---

Route::middleware(['auth', 'not-blocked', 'password-changed', 'can:administer,App\Models\User'])
    ->group(function (): void {
        Route::get('/applications', [VolunteerApplicationController::class, 'index'])->name('admin.applications.index');
        Route::post('/applications/{application}/approve', [VolunteerApplicationController::class, 'approve'])->name('admin.applications.approve');
        Route::post('/applications/{application}/reject', [VolunteerApplicationController::class, 'reject'])->name('admin.applications.reject');

        Route::get('/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::get('/users/export.csv', [UserController::class, 'export'])->name('admin.users.export');
        Route::post('/users/{user}/block', [UserController::class, 'block'])->name('admin.users.block');
        Route::post('/users/{user}/unblock', [UserController::class, 'unblock'])->name('admin.users.unblock');
    });
