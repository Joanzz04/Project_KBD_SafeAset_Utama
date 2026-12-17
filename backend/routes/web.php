<?php

use App\Http\Controllers\AdminAccountRequestController;
use App\Http\Controllers\AdminPasswordResetController;
use App\Http\Controllers\PasswordResetRequestController;
use App\Http\Controllers\AdminAgentController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminSellerApplicationController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AgentDashboardController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\SellerApplicationController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\Seller\SellerDocumentController;
use App\Http\Controllers\Agent\VerificationController;
use App\Http\Controllers\Admin\EscrowController;
// ==== TAMBAHAN BARU (1/4): Import DocumentController ====
use App\Http\Controllers\DocumentController;
// ==== AKHIR TAMBAHAN ====
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'home'])->name('home');
Route::view('/syarat-ketentuan-penjual', 'seller.terms')->name('seller.terms');
Route::get('/listings', [PropertyController::class, 'catalog'])->name('properties.catalog');
Route::get('/invest-property', [AuthController::class, 'investProperty'])->name('invest.property');
Route::get('/auth', [AuthController::class, 'showAuthForm'])->name('auth.form');

Route::get('/login', fn () => redirect()->route('auth.form'))->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->name('register.submit');

Route::post('/password-reset-request', [PasswordResetRequestController::class, 'store'])
    ->middleware('throttle:password-reset-request')
    ->name('password.reset.request');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');


Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');

    Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('password.change.form');
    Route::post('/change-password', [AuthController::class, 'changePassword'])->name('password.change');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');

    // Penawaran dan transaksi
    Route::get('/my/offers', [OfferController::class, 'mine'])->name('offers.mine');
    Route::get('/seller/offers', [OfferController::class, 'received'])->name('offers.received');
    Route::post('/properties/{property:public_id}/offers', [OfferController::class, 'store'])
        ->middleware('throttle:offer-create')
        ->name('offers.store');
    Route::post('/offers/{offer:public_id}/withdraw', [OfferController::class, 'withdraw'])->name('offers.withdraw');
    Route::post('/offers/{offer:public_id}/accept', [OfferController::class, 'accept'])->name('offers.accept');
    Route::post('/offers/{offer:public_id}/reject', [OfferController::class, 'reject'])->name('offers.reject');
    Route::post('/offers/{offer:public_id}/counter', [OfferController::class, 'counter'])->name('offers.counter');
    Route::post('/offers/{offer:public_id}/accept-counter', [OfferController::class, 'acceptCounter'])->name('offers.accept-counter');
    Route::post('/offers/{offer:public_id}/buyer-counter', [OfferController::class, 'buyerCounter'])->name('offers.buyer-counter');
    
    // Rute Transaksi (Escrow)
    Route::get('/transactions', [TransactionController::class, 'index'])
        ->name('transactions.index');

    Route::post('/transactions/{transaction:public_id}/pay', [TransactionController::class, 'pay'])
        ->name('transactions.pay');

    Route::post('/transactions/{transaction:public_id}/confirm-funds', [TransactionController::class, 'confirmFunds'])
        ->name('transactions.confirm-funds');

    // ==== TAMBAHAN BARU (2/4): Dokumen & Seller Upload — Tahap 3 ====
    Route::get('/documents/{doc}/download', [DocumentController::class, 'download'])->name('docs.download');
    Route::get('/seller/transactions/{transaction:public_id}', [SellerDocumentController::class, 'show'])->name('seller.tx.show');
    Route::post('/transactions/{transaction:public_id}/documents', [SellerDocumentController::class, 'store'])->name('seller.docs.store');
    // ==== AKHIR TAMBAHAN ====

    // Pengajuan Seller
    Route::get('/seller/apply', [SellerApplicationController::class, 'create'])->name('seller.apply');
    Route::post('/seller/apply', [SellerApplicationController::class, 'store'])
        ->middleware('throttle:seller-apply')
        ->name('seller.apply.store');

    // Listing properti milik Seller.
    Route::get('/properties', [PropertyController::class, 'index'])
        ->name('properties.index');

    // Form tambah properti
    Route::get('/properties/create', [PropertyController::class, 'create'])
        ->name('properties.create');

    // Simpan properti
    Route::post('/properties', [PropertyController::class, 'store'])
        ->middleware('throttle:property-create')
        ->name('properties.store');

    // Sertifikat properti
    Route::get('/properties/{property:public_id}/certificate', [PropertyController::class, 'certificate'])
        ->name('properties.certificate');

    });

// ==========================================
// RUTE DETAIL PROPERTI (DIPINDAHKAN KE PALING BAWAH)
// ==========================================
Route::get('/properties/{property:public_id}', [PropertyController::class, 'show'])->name('properties.show');

// ==========================================
// RUTE UNTUK AGENT
// ==========================================
Route::prefix('agent')->name('agent.')->middleware(['auth', 'role:AGENT', 'throttle:staff-action'])->group(function () {
    Route::get('dashboard', [AgentDashboardController::class, 'index'])->name('dashboard');
    Route::get('listings', [AgentDashboardController::class, 'listings'])->name('listings');
    Route::post('listings/{id}/approve', [AgentDashboardController::class, 'approveListing'])->name('listings.approve');
    Route::post('listings/{id}/reject', [AgentDashboardController::class, 'rejectListing'])->name('listings.reject');
    Route::get('transactions', [AgentDashboardController::class, 'transactions'])->name('transactions');

    // ==== TAMBAHAN BARU (3/4): Agent Verifikasi Dokumen — Tahap 3 ====
    Route::get('transactions/{transaction:public_id}', [VerificationController::class, 'show'])->name('tx.show');
    Route::patch('documents/{doc}', [VerificationController::class, 'updateDoc'])->name('docs.update');
    Route::post('transactions/{transaction:public_id}/finalize-verification', [VerificationController::class, 'finalize'])->name('tx.finalize');
    Route::post('transactions/{transaction:public_id}/release', [VerificationController::class, 'release'])
    ->name('tx.release');
    // ==== AKHIR TAMBAHAN ====
});

// Audit log
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.log');
});

// ==========================================
// RUTE UNTUK ADMIN
// ==========================================
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin', 'throttle:staff-action'])->group(function () {
    Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('account-requests', [AdminAccountRequestController::class, 'index'])->name('account-requests.index');
    Route::post('account-requests/{user}/approve', [AdminAccountRequestController::class, 'approve'])->middleware('throttle:account-review')->name('account-requests.approve');
    Route::post('account-requests/{user}/reject', [AdminAccountRequestController::class, 'reject'])->middleware('throttle:account-review')->name('account-requests.reject');
    Route::get('password-resets', [AdminPasswordResetController::class, 'index'])->name('password-resets.index');
    Route::post('password-resets/{id}/approve', [AdminPasswordResetController::class, 'approve'])->middleware('throttle:account-review')->name('password-resets.approve');
    Route::post('password-resets/{id}/reject', [AdminPasswordResetController::class, 'reject'])->middleware('throttle:account-review')->name('password-resets.reject');
    Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('users/{user}/revoke-seller', [AdminUserController::class, 'revokeSeller'])->name('users.revoke-seller');
    Route::post('users/{user}/reset-password', [AdminUserController::class, 'resetPassword'])->middleware('throttle:account-review')->name('users.reset-password');
    Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit.log');
    Route::get('agents', [AdminAgentController::class, 'index'])->name('agents.index');
    Route::get('agents/create', [AdminAgentController::class, 'create'])->name('agents.create');
    Route::post('agents', [AdminAgentController::class, 'store'])->name('agents.store');
    Route::delete('agents/{user}', [AdminAgentController::class, 'destroy'])->name('agents.destroy');
    Route::get('seller-applications', [AdminSellerApplicationController::class, 'index'])->name('seller-applications.index');
    Route::get('seller-applications/{application}', [AdminSellerApplicationController::class, 'show'])->name('seller-applications.show');
    Route::get('seller-applications/{application}/ktp', [AdminSellerApplicationController::class, 'ktp'])->name('seller-applications.ktp');
    Route::post('seller-applications/{application}/approve', [AdminSellerApplicationController::class, 'approve'])->name('seller-applications.approve');
    Route::post('seller-applications/{application}/reject', [AdminSellerApplicationController::class, 'reject'])->name('seller-applications.reject');
    Route::get('properties', [PropertyController::class, 'adminIndex'])->name('properties');
    Route::post('properties/{property:public_id}/approve', [PropertyController::class, 'approve'])->name('properties.approve');
    Route::post('properties/{property:public_id}/reject', [PropertyController::class, 'reject'])->name('properties.reject');
    // Kelola akun tidak aktif
    Route::get('inactive-users', [AdminUserController::class, 'inactiveIndex'])
        ->name('inactive-users.index');

    Route::post('inactive-users/{user}/deactivate', [AdminUserController::class, 'deactivateInactive'])
        ->name('inactive-users.deactivate');

    // ==== TAMBAHAN BARU (4/4): Admin Pelepasan Dana Escrow — Tahap 4 ====
    // Admin hanya melihat laporan transaksi
    Route::get('transactions', [EscrowController::class, 'index'])
        ->name('tx.index');
    // ==== AKHIR TAMBAHAN ====
});