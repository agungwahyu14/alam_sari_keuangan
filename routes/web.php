<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Protected routes - require authentication
Route::middleware(['auth'])->group(function () {
    // DataTables AJAX data route (must be before resource route)
    Route::get('layanan-data', [App\Http\Controllers\ServiceController::class, 'data'])->name('layanan.data');

    // Resource route for layanan - Admin only
    Route::resource('layanan', App\Http\Controllers\ServiceController::class)->middleware('admin');

    // Transaction DataTables AJAX data
    Route::get('transaksi/data', [App\Http\Controllers\TransactionController::class, 'data'])->name('transaksi.data');

    // Payment summary (harga, total bayar, sisa, status) per property
    Route::get('transaksi/payment-summary/{service}', [App\Http\Controllers\TransactionController::class, 'paymentSummary'])->name('transaksi.payment-summary');

    // Fresh property options with payment status for income category filtering
    Route::get('transaksi/properties', [App\Http\Controllers\TransactionController::class, 'properties'])->name('transaksi.properties');

    // Full resource routes for transactions
    Route::resource('transaksi', App\Http\Controllers\TransactionController::class);

    // Agen DataTables AJAX data route (must be before resource route) - Admin only
    Route::get('agen/data', [App\Http\Controllers\UserController::class, 'data'])->name('agen.data')->middleware('admin');

    // Resource route for agen (agent management) - Admin only
    Route::resource('agen', App\Http\Controllers\UserController::class)->middleware('admin');

    // Dashboard route
    Route::get('/dashboard', [App\Http\Controllers\DashboardController::class, 'index'])
        ->name('dashboard');

    // Laporan route - Available for both admin and employees
    Route::get('/laporan', [App\Http\Controllers\LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/data', [App\Http\Controllers\LaporanController::class, 'data'])->name('laporan.data');
    
    // New Financial Reports
    Route::get('/laporan/cash-flow', [App\Http\Controllers\LaporanController::class, 'cashFlow'])->name('laporan.cash-flow');
    Route::get('/laporan/profit-loss', [App\Http\Controllers\LaporanController::class, 'profitLoss'])->name('laporan.profit-loss');
    Route::get('/laporan/service-revenue', [App\Http\Controllers\LaporanController::class, 'serviceRevenue'])->name('laporan.service-revenue');
    Route::get('/laporan/transaction-report', [App\Http\Controllers\LaporanController::class, 'transactionReport'])->name('laporan.transaction-report');
    
    // PDF Download Routes
    Route::get('/laporan/download/cash-flow', [App\Http\Controllers\LaporanController::class, 'downloadCashFlowPdf'])->name('laporan.download.cash-flow');
    Route::get('/laporan/download/profit-loss', [App\Http\Controllers\LaporanController::class, 'downloadProfitLossPdf'])->name('laporan.download.profit-loss');
    Route::get('/laporan/download/service-revenue', [App\Http\Controllers\LaporanController::class, 'downloadServiceRevenuePdf'])->name('laporan.download.service-revenue');
    // Salary reports disabled - Agents work on commission only (5%)
    // Route::get('/laporan/download/salary-slip', [App\Http\Controllers\LaporanController::class, 'downloadSalarySlipPdf'])->name('laporan.download.salary-slip');
    // Route::get('/laporan/download/salary-report', [App\Http\Controllers\LaporanController::class, 'downloadSalaryReportPdf'])->name('laporan.download.salary-report');

    // Logout route
    Route::post('/logout', function () {
        \Auth::logout();
        return redirect()->route('login');
    })->name('logout');
});

// Route Mockup Halaman Aplikasi (Untuk keperluan Skripsi)
Route::prefix('mockup')->name('mockup.')->group(function () {
    Route::get('/', [App\Http\Controllers\MockupController::class, 'index'])->name('index');
    Route::get('/login', [App\Http\Controllers\MockupController::class, 'login'])->name('login');
    Route::get('/dashboard', [App\Http\Controllers\MockupController::class, 'dashboard'])->name('dashboard');
    Route::get('/properti', [App\Http\Controllers\MockupController::class, 'properti'])->name('properti');
    Route::get('/pemasukan', [App\Http\Controllers\MockupController::class, 'pemasukan'])->name('pemasukan');
    Route::get('/pengeluaran', [App\Http\Controllers\MockupController::class, 'pengeluaran'])->name('pengeluaran');
    Route::get('/histori-transaksi', [App\Http\Controllers\MockupController::class, 'historiTransaksi'])->name('histori-transaksi');
    Route::get('/cetak-laporan', [App\Http\Controllers\MockupController::class, 'cetakLaporan'])->name('cetak-laporan');
});

require __DIR__.'/auth.php';

