<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Admin\DesaController;
use App\Http\Controllers\Admin\KecamatanController;
use App\Http\Controllers\Admin\RtController;
use App\Http\Controllers\Admin\WilayahImportController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\AkunFotoController;
use App\Http\Controllers\AkunPasswordResetController;
use App\Http\Controllers\AkunStatusController;
use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\AnggotaExportController;
use App\Http\Controllers\C1UploadController;
use App\Http\Controllers\CredentialController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\WilayahOptionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

require __DIR__.'/auth.php';

Route::middleware(['auth', 'active', 'password.changed'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('kredensial', CredentialController::class)->name('kredensial');

    // Anggota (role anggota)
    Route::get('profil', ProfilController::class)->middleware('role:anggota')->name('profil');

    // Dropdown wilayah berjenjang (JSON)
    Route::get('opsi-wilayah/desa', [WilayahOptionController::class, 'desa'])->name('opsi-wilayah.desa');
    Route::get('opsi-wilayah/rt', [WilayahOptionController::class, 'rt'])->name('opsi-wilayah.rt');

    // Data anggota
    Route::get('anggota/export', AnggotaExportController::class)->name('anggota.export');
    Route::get('anggota/{anggota}/foto', [AnggotaController::class, 'foto'])->name('anggota.foto');
    Route::get('anggota/{anggota}/foto-ktp', [AnggotaController::class, 'fotoKtp'])->name('anggota.foto-ktp');
    Route::resource('anggota', AnggotaController::class)->parameters(['anggota' => 'anggota']);

    // Foto C1 per desa dan RT/TPS (admin & kordes).
    Route::get('c1', [C1UploadController::class, 'index'])->name('c1.index');
    Route::get('c1/upload', [C1UploadController::class, 'create'])->name('c1.create');
    Route::post('c1', [C1UploadController::class, 'store'])->name('c1.store');
    Route::get('c1/{c1}/foto', [C1UploadController::class, 'foto'])->name('c1.foto');

    // Kelola akun
    Route::get('akun/{akun}/foto', [AkunFotoController::class, 'show'])->name('akun.foto');
    Route::get('akun/{akun}/foto-ktp', [AkunFotoController::class, 'ktp'])->name('akun.foto-ktp');
    Route::patch('foto-profil', [AkunFotoController::class, 'update'])->name('foto-profil.update');
    Route::resource('akun', AkunController::class);
    Route::patch('akun/{akun}/status', AkunStatusController::class)->name('akun.status');
    Route::post('akun/{akun}/reset-password', AkunPasswordResetController::class)->name('akun.reset-password');

    // Log aktivitas
    Route::get('log-aktivitas', ActivityLogController::class)
        ->middleware('permission:view activity log')
        ->name('activity-log');

    // Master wilayah (admin)
    Route::prefix('admin/wilayah')->name('admin.wilayah.')->middleware('permission:manage wilayah')->group(function () {
        Route::resource('kecamatan', KecamatanController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('desa', DesaController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('rt', RtController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('import', [WilayahImportController::class, 'create'])->name('import');
        Route::post('import', [WilayahImportController::class, 'store'])->name('import.store');
        Route::get('import/template', [WilayahImportController::class, 'template'])->name('import.template');
    });
});
