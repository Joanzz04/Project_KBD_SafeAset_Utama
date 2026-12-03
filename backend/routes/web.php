<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuditLogController;

Route::get('/', [AuthController::class, 'home'])->name('home');

Route::get('/auth', [AuthController::class, 'showAuthForm'])->name('auth.form');

// Alias GET /login: middleware `auth` Laravel mengarahkan tamu ke route bernama 'login'.
Route::get('/login', fn () => redirect()->route('auth.form'))->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->name('register.submit');
Route::get('/email/verify/{token}', [AuthController::class, 'verifyEmail'])->name('email.verify');
Route::post('/email/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:verify-resend')->name('email.resend');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Rute Halaman Profil & Upgrade Role (Wajib Login)
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
    Route::post('/profile/upgrade-seller', [AuthController::class, 'upgradeToSeller'])->name('profile.upgrade');
});

// Rute khusus ADMIN — wajib login DAN berstatus ADMIN aktif
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.log');
});
