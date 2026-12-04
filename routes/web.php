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
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('welcome');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::middleware('can:be-admin')->group(function () {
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
        ->whereIn('status', ['approved', 'rejected'])
        ->name('admin.transactions.update');
});
