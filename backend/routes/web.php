<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AgentDashboardController;
use App\Http\Controllers\AdminAgentController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\SellerApplicationController;
use App\Http\Controllers\AdminSellerApplicationController;

Route::get('/', [AuthController::class, 'home'])->name('home');
Route::get('/auth', [AuthController::class, 'showAuthForm'])->name('auth.form');

// Alias GET /login
Route::get('/login', fn () => redirect()->route('auth.form'))->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Rute untuk pengguna yang sudah login
Route::middleware(['auth'])->group(function () {

    // Profil dan Upgrade Role
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
    Route::post('/profile/upgrade-seller', [AuthController::class, 'upgradeToSeller'])->name('profile.upgrade');

    // Rute Ganti Password (Logika Agent)
    Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('password.change.form');
    Route::post('/change-password', [AuthController::class, 'changePassword'])->name('password.change');
    
    // Pengajuan Seller oleh Buyer (TARUH DI SINI, BUKAN DI DALAM AGENT)
    Route::get('/seller/apply', [SellerApplicationController::class, 'create'])
        ->name('seller.apply');

    Route::post('/seller/apply', [SellerApplicationController::class, 'store'])
        ->name('seller.apply.store');
});

// ==========================================
// RUTE UNTUK AGENT
// ==========================================
Route::prefix('agent')->name('agent.')->middleware(['auth', 'role:AGENT'])->group(function () {
    Route::get('dashboard', [AgentDashboardController::class, 'index'])->name('dashboard');
    Route::get('listings', [AgentDashboardController::class, 'listings'])->name('listings');
    Route::post('listings/{id}/approve', [AgentDashboardController::class, 'approveListing'])->name('listings.approve');
    Route::post('listings/{id}/reject', [AgentDashboardController::class, 'rejectListing'])->name('listings.reject');
    Route::get('transactions', [AgentDashboardController::class, 'transactions'])->name('transactions');
});

// ==========================================
// RUTE UNTUK ADMIN (Gabungkan yang dobel)
// ==========================================
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () { // Pakai 'admin' atau 'role:ADMIN' sesuaikan middleware mu

    Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('users/{user}/revoke-seller', [AdminUserController::class, 'revokeSeller'])->name('users.revoke-seller');
    Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit.log');

    // Manajemen Agent
    Route::get('agents', [AdminAgentController::class, 'index'])->name('agents.index');
    Route::get('agents/create', [AdminAgentController::class, 'create'])->name('agents.create');
    Route::post('agents', [AdminAgentController::class, 'store'])->name('agents.store');

    // Daftar pengajuan Seller
    Route::get('seller-applications', [AdminSellerApplicationController::class, 'index'])->name('seller-applications.index');
    Route::get('seller-applications/{application}', [AdminSellerApplicationController::class, 'show'])->name('seller-applications.show');
    Route::get('seller-applications/{application}/ktp', [AdminSellerApplicationController::class, 'ktp'])->name('seller-applications.ktp');
    Route::post('seller-applications/{application}/approve', [AdminSellerApplicationController::class, 'approve'])->name('seller-applications.approve');
    Route::post('seller-applications/{application}/reject', [AdminSellerApplicationController::class, 'reject'])->name('seller-applications.reject');
});