<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CapaController;
use App\Http\Controllers\DefectTypeController;
use App\Http\Controllers\MachineRiskController;
use App\Http\Controllers\ManufacturingDashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductionBatchController;
use App\Http\Controllers\ProductionLineController;
use App\Http\Controllers\QualityInspectionController;
use App\Http\Controllers\SixSigmaAnalyticsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Rute Autentikasi (Tamu / Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

// Rute Terproteksi (Wajib Login)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Profil Pengguna (Bisa diakses oleh semua pengguna login)
    Route::get('/profile', [AuthController::class, 'showProfile'])->name('profile.show');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');

    // Alur Rute Utama Berdasarkan Role (Admin -> Dashboard, QC -> Form Input Kerusakan)
    Route::get('/', [ManufacturingDashboardController::class, 'index'])->name('home');
    Route::get('/dashboard', [ManufacturingDashboardController::class, 'index'])->name('dashboard');
    Route::get('/admin/dashboard', [ManufacturingDashboardController::class, 'index'])->name('admin.dashboard');

    // =========================================================================
    // 1. MODUL QUALITY CONTROL (Bisa diakses oleh QC Inspector & Admin)
    // =========================================================================
    Route::middleware('role:admin,qc,staff')->group(function () {
        // Input Data Kerusakan & Perhitungan Real-Time
        Route::get('/inspections/create', [QualityInspectionController::class, 'create'])->name('admin.inspections.create');
        Route::post('/inspections', [QualityInspectionController::class, 'store'])->name('admin.inspections.store');
        Route::post('/api/inspections/calculate-preview', [QualityInspectionController::class, 'calculatePreview'])->name('admin.inspections.calculate-preview');

        // Riwayat, Detail & Perubahan Pemeriksaan QC
        Route::get('/inspections', [QualityInspectionController::class, 'index'])->name('admin.inspections.index');
        Route::get('/inspections/{inspection}', [QualityInspectionController::class, 'show'])->name('admin.inspections.show');
        Route::get('/inspections/{inspection}/edit', [QualityInspectionController::class, 'edit'])->name('admin.inspections.edit');
        Route::put('/inspections/{inspection}', [QualityInspectionController::class, 'update'])->name('admin.inspections.update');

        // Analisis Grafik Mutu (DMAIC: Pareto 80/20, SPC p-Chart, Fishbone 5M+1E)
        Route::get('/analytics', [SixSigmaAnalyticsController::class, 'index'])->name('admin.analytics.index');
    });

    // =========================================================================
    // 2. MODUL ADMINISTRATOR (Dashboard Eksekutif, Cetak Laporan & Kelola Data Master)
    // =========================================================================
    Route::middleware('role:admin')->group(function () {
        // Penghapusan Data Hasil Inspeksi QC (Khusus Admin)
        Route::delete('/inspections/bulk-destroy', [QualityInspectionController::class, 'bulkDestroy'])->name('admin.inspections.bulk-destroy');
        Route::delete('/inspections/destroy-all', [QualityInspectionController::class, 'destroyAll'])->name('admin.inspections.destroy-all');
        Route::delete('/inspections/{inspection}', [QualityInspectionController::class, 'destroy'])->name('admin.inspections.destroy');

        // Kelola Data: Manajemen Pengguna (Akun Admin & QC)
        Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('admin.users.toggle-status');
        Route::resource('users', UserController::class)->names('admin.users');

        // Kelola Data: Master Data & Operasional Pabrik
        Route::resource('batches', ProductionBatchController::class)->names('admin.batches');
        Route::resource('products', ProductController::class)->names('admin.products');
        Route::resource('lines', ProductionLineController::class)->names('admin.lines');
        Route::resource('defects', DefectTypeController::class)->names('admin.defects');
        Route::resource('capa', CapaController::class)->names('admin.capa');
        Route::resource('risks', MachineRiskController::class)->names('admin.risks');
    });
});
