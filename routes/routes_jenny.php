<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\OrganisasiController;
use App\Http\Controllers\Payroll\KomponenGajiController;
use App\Http\Controllers\Payroll\PayrollProcessController;
use App\Http\Controllers\Pegawai\SlipGajiController;
use App\Http\Controllers\Pegawai\StrukturController;
use App\Http\Controllers\PegawaiProfileCardController;
use Illuminate\Support\Facades\Route;

// Rute UI/UX, Kalkulator Gaji, Slip PDF & Dashboard Analitik (Bagian Jenny/Monika - 24.N1.0044)
Route::middleware(['auth', 'active.user'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/pegawai/{pegawai}/kartu', [PegawaiProfileCardController::class, 'show'])->name('pegawai.kartu');
    Route::get('/pegawai/{pegawai}/profil-publik', [PegawaiProfileCardController::class, 'showPublic'])->name('pegawai.publik');

    Route::get('/slip-gaji', [SlipGajiController::class, 'index'])->name('slip-gaji.index');
    Route::get('/slip-gaji/{slip}', [SlipGajiController::class, 'show'])->name('slip-gaji.show');
    Route::get('/slip-gaji/{slip}/pdf', [SlipGajiController::class, 'downloadPdf'])->name('slip-gaji.pdf');
    Route::get('/struktur-saya', [StrukturController::class, 'saya'])->name('struktur.saya');

    Route::prefix('payroll')->name('payroll.')->middleware('role:admin_payroll')->group(function () {
        Route::get('/komponen', [KomponenGajiController::class, 'index'])->name('komponen.index');
        Route::post('/komponen', [KomponenGajiController::class, 'store'])->name('komponen.store');
        Route::put('/komponen/{komponen}', [KomponenGajiController::class, 'update'])->name('komponen.update');

        Route::get('/proses', [PayrollProcessController::class, 'index'])->name('proses.index');
        Route::post('/proses/generate', [PayrollProcessController::class, 'generate'])->name('proses.generate');
        Route::post('/proses/{penggajian}/lock', [PayrollProcessController::class, 'lock'])->name('proses.lock');
        Route::post('/proses/{penggajian}/unlock', [PayrollProcessController::class, 'unlock'])->name('proses.unlock');
        Route::post('/proses/{penggajian}/release', [PayrollProcessController::class, 'release'])->name('proses.release');
        Route::get('/proses/{penggajian}/export', [PayrollProcessController::class, 'exportExcelCsv'])->name('proses.export');
        Route::get('/slip/{slip}/pdf', [PayrollProcessController::class, 'downloadPdf'])->name('slip.pdf');
    });

    Route::get('/bagan-organisasi', [OrganisasiController::class, 'chart'])
        ->middleware('role:pimpinan|admin_sdm')
        ->name('organisasi.chart');

    Route::prefix('laporan')->name('laporan.')->middleware('role:pimpinan|admin_sdm|admin_payroll')->group(function () {
        Route::get('/', [LaporanController::class, 'index'])->name('index');
        Route::get('/pdf', [LaporanController::class, 'exportPdf'])->name('pdf');
        Route::get('/excel', [LaporanController::class, 'exportExcelCsv'])->name('excel');
        Route::get('/gaji', [LaporanController::class, 'salaryIndex'])
            ->middleware('role:pimpinan|admin_payroll')
            ->name('gaji');
        Route::get('/gaji/excel', [LaporanController::class, 'exportSalaryCsv'])
            ->middleware('role:pimpinan|admin_payroll')
            ->name('gaji.excel');
    });
});