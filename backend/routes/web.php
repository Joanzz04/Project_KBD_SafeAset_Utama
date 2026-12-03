<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\SellerApplicationController;
use App\Http\Controllers\PropertyController;

Route::get('/', [AuthController::class, 'home'])->name('home');

Route::get('/auth', [AuthController::class, 'showAuthForm'])->name('auth.form');

// Alias GET /login: middleware `auth` Laravel mengarahkan tamu ke route bernama 'login'.
Route::get('/login', fn () => redirect()->route('auth.form'))->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->name('register.submit');
Route::get('/email/verify/{token}', [AuthController::class, 'verifyEmail'])->name('email.verify');
Route::post('/email/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:verify-resend')->name('email.resend');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Rute Halaman Profil & Pengajuan Seller (Wajib Login)
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
    Route::post('/profile/seller-application', [SellerApplicationController::class, 'store'])
        ->middleware('throttle:seller-apply')
        ->name('profile.seller-application');

    // Listing properti milik Seller.
    Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
    Route::get('/properties/create', [PropertyController::class, 'create'])->name('properties.create');
    Route::post('/properties', [PropertyController::class, 'store'])
        ->middleware('throttle:property-create')
        ->name('properties.store');
    Route::get('/properties/{property}/certificate', [PropertyController::class, 'certificate'])
        ->name('properties.certificate');
});

// Detail properti: publik hanya untuk listing AVAILABLE.
Route::get('/properties/{property}', [PropertyController::class, 'show'])->name('properties.show');

// Rute khusus ADMIN — wajib login DAN berstatus ADMIN aktif
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/admin/seller-applications', [SellerApplicationController::class, 'index'])->name('admin.seller-applications');
    Route::post('/admin/seller-applications/{application}/approve', [SellerApplicationController::class, 'approve'])->name('admin.seller-applications.approve');
    Route::post('/admin/seller-applications/{application}/reject', [SellerApplicationController::class, 'reject'])->name('admin.seller-applications.reject');
    Route::get('/admin/properties', [PropertyController::class, 'adminIndex'])->name('admin.properties');
    Route::post('/admin/properties/{property}/approve', [PropertyController::class, 'approve'])->name('admin.properties.approve');
    Route::post('/admin/properties/{property}/reject', [PropertyController::class, 'reject'])->name('admin.properties.reject');
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.log');
});
