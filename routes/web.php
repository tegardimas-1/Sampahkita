<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CustomerManagementController;
use App\Http\Controllers\AdminWithdrawalController;
use App\Http\Controllers\BalanceLedgerController;
use App\Http\Controllers\DepositReportController;
use App\Http\Controllers\CollectorSaleController;
use App\Http\Controllers\WasteTransactionController;
use App\Http\Controllers\WithdrawalController;
use App\Http\Controllers\XenditWebhookController;
use App\Http\Controllers\AccountSecurityController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DepositScheduleController;
use App\Http\Controllers\WasteCategoryController;
use App\Http\Controllers\AccountSessionController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('welcome');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:3,1')->name('register.store');
    Route::get('/lupa-kata-sandi', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/lupa-kata-sandi', [AuthController::class, 'sendResetLink'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/atur-ulang-kata-sandi/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/atur-ulang-kata-sandi', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
    Route::get('/verifikasi-2fa', [AuthController::class, 'showTwoFactorChallenge'])->name('two-factor.challenge');
    Route::post('/verifikasi-2fa', [AuthController::class, 'verifyTwoFactor'])->middleware('throttle:5,1')->name('two-factor.verify');
});

Route::post('/webhooks/xendit', [XenditWebhookController::class, 'handle'])->name('webhooks.xendit');

Route::middleware('auth')->group(function () {
    Route::get('/email/verifikasi', [AuthController::class, 'showEmailVerification'])->name('verification.notice');
    Route::post('/email/verifikasi/kirim-ulang', [AuthController::class, 'resendEmailVerification'])
        ->middleware('throttle:3,1')
        ->name('verification.send');
    Route::get('/email/verifikasi/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware('signed')
        ->name('verification.verify');
});

Route::middleware(['auth', 'approved.account'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::patch('/notifikasi/{notificationId}/baca', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/keamanan-akun', [AccountSecurityController::class, 'edit'])->name('account.security');
    Route::patch('/keamanan-akun/password', [AccountSecurityController::class, 'updatePassword'])->name('account.password.update');
    Route::patch('/keamanan-akun/pin', [AccountSecurityController::class, 'updatePin'])->name('account.pin.update');
    Route::patch('/keamanan-akun/2fa', [AccountSecurityController::class, 'toggleTwoFactor'])->name('account.two-factor.toggle');
    Route::get('/keamanan-akun/sesi', [AccountSessionController::class, 'index'])->name('account.sessions');
    Route::delete('/keamanan-akun/sesi/{session}', [AccountSessionController::class, 'destroy'])->name('account.sessions.destroy');
    Route::get('/jadwal-setor', [DepositScheduleController::class, 'index'])->name('deposit-schedules.index');
    Route::post('/jadwal-setor', [DepositScheduleController::class, 'store'])->name('deposit-schedules.store');
    Route::patch('/jadwal-setor/{schedule}/batal', [DepositScheduleController::class, 'cancel'])->name('deposit-schedules.cancel');
    Route::middleware('can:be-admin')->group(function () {
        Route::get('/admin/audit', [AuditLogController::class, 'index'])->name('admin.audit.index');
        Route::get('/admin/kategori-sampah', [WasteCategoryController::class, 'index'])->name('admin.categories.index');
        Route::post('/admin/kategori-sampah', [WasteCategoryController::class, 'store'])->name('admin.categories.store');
        Route::put('/admin/kategori-sampah/{category}', [WasteCategoryController::class, 'update'])->name('admin.categories.update');
        Route::get('/admin/laporan-setoran', [DepositReportController::class, 'index'])
            ->name('admin.deposit-reports.index');
        Route::get('/admin/laporan-setoran/ekspor', [DepositReportController::class, 'export'])
            ->name('admin.deposit-reports.export');
        Route::get('/admin/penjualan', [CollectorSaleController::class, 'index'])
            ->name('admin.sales.index');
        Route::post('/admin/penjualan', [CollectorSaleController::class, 'store'])
            ->name('admin.sales.store');
        Route::get('/admin/nasabah/{user}/riwayat-saldo', [BalanceLedgerController::class, 'forCustomer'])
            ->name('admin.balance-entries.customer');
        Route::get('/admin/penarikan', [AdminWithdrawalController::class, 'index'])
            ->name('admin.withdrawals.index');
        Route::patch('/admin/penarikan/{withdrawal}/approve', [AdminWithdrawalController::class, 'approve'])
            ->name('admin.withdrawals.approve');
        Route::patch('/admin/penarikan/{withdrawal}/reject', [AdminWithdrawalController::class, 'reject'])
            ->name('admin.withdrawals.reject');
        Route::patch('/admin/penarikan/{withdrawal}/status/{status}', [AdminWithdrawalController::class, 'reconcile'])
            ->whereIn('status', ['processed', 'completed', 'failed'])
            ->name('admin.withdrawals.reconcile');
        Route::get('/admin/nasabah', [CustomerManagementController::class, 'index'])
            ->name('admin.customers.index');
        Route::get('/admin/nasabah/tambah', [CustomerManagementController::class, 'create'])
            ->name('admin.customers.create');
        Route::post('/admin/nasabah', [CustomerManagementController::class, 'store'])
            ->name('admin.customers.store');
        Route::get('/admin/nasabah/{user}/ubah', [CustomerManagementController::class, 'edit'])
            ->name('admin.customers.edit');
        Route::put('/admin/nasabah/{user}', [CustomerManagementController::class, 'update'])
            ->name('admin.customers.update-details');
        Route::delete('/admin/nasabah/{user}', [CustomerManagementController::class, 'destroy'])
            ->name('admin.customers.destroy');
        Route::patch('/admin/nasabah/{user}/{status}', [CustomerManagementController::class, 'updateStatus'])
            ->whereIn('status', ['approved', 'rejected'])
            ->name('admin.customers.update');
    });
    Route::get('/setor-sampah', [WasteTransactionController::class, 'create'])
        ->middleware('can:be-user')
        ->name('transactions.create');
    Route::post('/setor-sampah', [WasteTransactionController::class, 'store'])
        ->middleware('can:be-user')
        ->name('transactions.store');
    Route::get('/setoran/{transaction}/foto', [WasteTransactionController::class, 'photo'])
        ->name('transactions.photo');
    Route::get('/setoran/{transaction}/bukti', [WasteTransactionController::class, 'receipt'])
        ->name('transactions.receipt');
    Route::get('/riwayat-saldo', [BalanceLedgerController::class, 'index'])
        ->middleware('can:be-user')
        ->name('balance.entries.index');
    Route::get('/penarikan', [WithdrawalController::class, 'index'])
        ->middleware('can:be-user')
        ->name('withdrawals.index');
    Route::post('/penarikan', [WithdrawalController::class, 'store'])
        ->middleware('can:be-user')
        ->name('withdrawals.store');
    Route::patch('/admin/setoran/{transaction}/{status}', [WasteTransactionController::class, 'updateStatus'])
        ->middleware('can:be-admin')
        ->whereIn('status', ['awaiting_dropoff', 'approved', 'rejected'])
        ->name('admin.transactions.update');
});
