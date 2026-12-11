<?php

use App\Http\Controllers\Admin\CutiMasterController;
use App\Http\Controllers\Admin\PresensiKoreksiController;
use App\Http\Controllers\Admin\ShiftController;
use App\Http\Controllers\Pegawai\BebanMengajarController;
use App\Http\Controllers\Pegawai\CutiController;
use App\Http\Controllers\Pegawai\JadwalPribadiController;
use App\Http\Controllers\Pegawai\PresensiController;
use Illuminate\Support\Facades\Route;

// Rute Modul Operasional & Database (Bagian Tasya - 24.N1.0019)
Route::middleware(['auth', 'active.user'])->group(function () {
    Route::get('/presensi', [PresensiController::class, 'index'])->name('presensi.index');
    Route::post('/presensi/masuk', [PresensiController::class, 'absenMasuk'])->name('presensi.masuk');
    Route::post('/presensi/keluar', [PresensiController::class, 'absenKeluar'])->name('presensi.keluar');

    Route::get('/cuti', [CutiController::class, 'index'])->name('cuti.index');
    Route::post('/cuti', [CutiController::class, 'store'])->name('cuti.store');
    Route::delete('/cuti/{cuti}', [CutiController::class, 'destroy'])->name('cuti.destroy');

    Route::get('/sks', [BebanMengajarController::class, 'index'])->name('sks.index');
    Route::post('/sks', [BebanMengajarController::class, 'store'])->name('sks.store');
    Route::delete('/sks/{beban}', [BebanMengajarController::class, 'destroy'])->name('sks.destroy');

    Route::get('/jadwal-pribadi', [JadwalPribadiController::class, 'index'])->name('jadwal.index');
    Route::post('/jadwal-pribadi', [JadwalPribadiController::class, 'store'])->name('jadwal.store');
    Route::put('/jadwal-pribadi/{jadwal}', [JadwalPribadiController::class, 'update'])->name('jadwal.update');
    Route::delete('/jadwal-pribadi/{jadwal}', [JadwalPribadiController::class, 'destroy'])->name('jadwal.destroy');

    Route::prefix('admin')->name('admin.')->middleware('role:admin_sdm')->group(function () {
        Route::get('/cuti-master', [CutiMasterController::class, 'index'])->name('cuti.master');
        Route::put('/cuti-master/jenis/{jenisCuti}', [CutiMasterController::class, 'updateJenis'])->name('cuti.jenis.update');
        Route::post('/cuti-master/libur', [CutiMasterController::class, 'storeLibur'])->name('cuti.libur.store');
        Route::delete('/cuti-master/libur/{libur}', [CutiMasterController::class, 'destroyLibur'])->name('cuti.libur.destroy');

        Route::get('/shift-satpam', [ShiftController::class, 'index'])->name('shift.index');
        Route::post('/shift-satpam', [ShiftController::class, 'store'])->name('shift.store');

        Route::get('/presensi-koreksi', [PresensiKoreksiController::class, 'index'])->name('presensi.koreksi.index');
        Route::post('/presensi-koreksi', [PresensiKoreksiController::class, 'store'])->name('presensi.koreksi.store');
    });
});
