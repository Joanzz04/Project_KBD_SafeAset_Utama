<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AgentDashboardController;
use App\Http\Controllers\AdminAgentController;

Route::get('/', [AuthController::class, 'home'])->name('home');

Route::get('/auth', [AuthController::class, 'showAuthForm'])->name('auth.form');

// Alias GET /login: middleware `auth` Laravel mengarahkan tamu ke route bernama 'login'.
Route::get('/login', fn () => redirect()->route('auth.form'))->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Rute Halaman Profil & Upgrade Role (Wajib Login)
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
    Route::post('/profile/upgrade-seller', [AuthController::class, 'upgradeToSeller'])->name('profile.upgrade');

    // Rute Ganti Password (Logika Agent)
    Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('password.change.form');
    Route::post('/change-password', [AuthController::class, 'changePassword'])->name('password.change');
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
// RUTE UNTUK ADMIN
// ==========================================
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:ADMIN'])->group(function () {
    Route::get('dashboard', function () {
        return view('admin.dashboard');
    })->name('dashboard');

    Route::get('agents', [AdminAgentController::class, 'index'])->name('agents.index');
    Route::get('agents/create', [AdminAgentController::class, 'create'])->name('agents.create');
    Route::post('agents', [AdminAgentController::class, 'store'])->name('agents.store');
});