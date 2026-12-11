<?php

use App\Http\Controllers\Admin\JabatanController;
use App\Http\Controllers\Admin\KontrakController;
use App\Http\Controllers\Admin\PegawaiController;
use App\Http\Controllers\Admin\PegawaiExcelController;
use App\Http\Controllers\Admin\PengumumanController;
use App\Http\Controllers\Admin\UnitKerjaController;
use App\Http\Controllers\Admin\UserAccountController;
use App\Http\Controllers\Atasan\CutiApprovalController;
use App\Http\Controllers\Atasan\MataKuliahController;
use App\Http\Controllers\Atasan\SksVerifikasiController;
use App\Http\Controllers\Atasan\TimController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuperAdmin\AuditLogController;
use App\Http\Controllers\SuperAdmin\PengaturanController;
use Illuminate\Support\Facades\Route;

// Rute Autentikasi, RBAC, Master SDM & Approval Atasan (Bagian Mia - 24.N1.0042)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
    Route::get('/lupa-sandi', [AuthController::class, 'showForgotPassword'])->name('password.forgot');
    Route::post('/lupa-sandi', [AuthController::class, 'sendResetToken'])->middleware('throttle:5,1')->name('password.forgot.post');
    Route::get('/reset-sandi', [AuthController::class, 'showResetForm'])->name('password.reset.form');
    Route::post('/reset-sandi', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.reset.post');
});

Route::middleware(['auth', 'active.user'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/ganti-password-wajib', [AuthController::class, 'showFirstPasswordForm'])->name('password.first.edit');
    Route::post('/ganti-password-wajib', [AuthController::class, 'updateFirstPassword'])->name('password.first.update');

    Route::get('/profil', [ProfileController::class, 'show'])->name('profil.show');
    Route::put('/profil', [ProfileController::class, 'updateProfile'])->name('profil.update');
    Route::delete('/profil/foto', [ProfileController::class, 'destroyFoto'])->name('profil.foto.destroy');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profil.password');

    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'markRead'])->name('notifikasi.read');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'markAllRead'])->name('notifikasi.read-all');

    Route::middleware('role:admin_sdm|admin_payroll|pimpinan|atasan')->group(function () {
        Route::get('/api/pencarian-pegawai', [GlobalSearchController::class, 'autocomplete'])->name('api.pencarian');
        Route::get('/pencarian', [GlobalSearchController::class, 'index'])->name('pencarian.index');
    });

    Route::prefix('atasan')->name('atasan.')->middleware('role:atasan|admin_sdm|pimpinan')->group(function () {
        Route::get('/cuti', [CutiApprovalController::class, 'index'])->name('cuti.index');
        Route::post('/cuti/{cuti}/decide', [CutiApprovalController::class, 'decide'])->name('cuti.decide');
        Route::get('/sks', [SksVerifikasiController::class, 'index'])->name('sks.index');
        Route::post('/sks/{beban}/decide', [SksVerifikasiController::class, 'decide'])->name('sks.decide');
        Route::post('/sks/{beban}/akhiri', [SksVerifikasiController::class, 'stop'])->name('sks.stop');
        Route::get('/mata-kuliah', [MataKuliahController::class, 'index'])->name('mata-kuliah.index');
        Route::post('/mata-kuliah', [MataKuliahController::class, 'store'])->name('mata-kuliah.store');
        Route::put('/mata-kuliah/{mataKuliah}', [MataKuliahController::class, 'update'])->name('mata-kuliah.update');
        Route::patch('/mata-kuliah/{mataKuliah}/toggle', [MataKuliahController::class, 'toggleStatus'])->name('mata-kuliah.toggle');
        Route::get('/tim', [TimController::class, 'index'])->name('tim.index');
        Route::get('/tim/export', [TimController::class, 'exportCsv'])->name('tim.export');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin_sdm')->group(function () {
        Route::get('/pegawai/export', [PegawaiExcelController::class, 'export'])->name('pegawai.export');
        Route::get('/pegawai/template', [PegawaiExcelController::class, 'template'])->name('pegawai.template');
        Route::post('/pegawai/import', [PegawaiExcelController::class, 'import'])->name('pegawai.import');
        Route::resource('pegawai', PegawaiController::class)->except(['show']);
        Route::delete('/pegawai/{pegawai}/foto', [PegawaiController::class, 'destroyFoto'])->name('pegawai.foto.destroy');
        Route::post('/pegawai/{pegawai}/kontrak', [KontrakController::class, 'store'])->name('pegawai.kontrak.store');
        Route::put('/kontrak/{kontrak}', [KontrakController::class, 'update'])->name('kontrak.update');
        Route::resource('unit-kerja', UnitKerjaController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('jabatan', JabatanController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    Route::prefix('pengumuman')->name('pengumuman.')->middleware('role:admin_sdm')->group(function () {
        Route::get('/', [PengumumanController::class, 'index'])->name('index');
        Route::post('/', [PengumumanController::class, 'store'])->name('store');
        Route::delete('/{pengumuman}', [PengumumanController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('admin/users')->name('admin.users.')->middleware('role:super_admin|admin_sdm')->group(function () {
        Route::get('/', [UserAccountController::class, 'index'])->name('index');
        Route::patch('/{user}/role', [UserAccountController::class, 'updateRole'])->name('role');
        Route::patch('/{user}/toggle-active', [UserAccountController::class, 'toggleActive'])->name('toggle-active');
        Route::post('/{user}/reset-password', [UserAccountController::class, 'resetPassword'])->name('reset-password');
        Route::delete('/{user}/reset-foto', [UserAccountController::class, 'resetFoto'])
            ->middleware('role:super_admin')
            ->name('reset-foto');
    });

    Route::prefix('superadmin')->name('superadmin.')->middleware('role:super_admin')->group(function () {
        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
        Route::get('/backup', [PengaturanController::class, 'backupDatabase'])->name('backup');
    });
});