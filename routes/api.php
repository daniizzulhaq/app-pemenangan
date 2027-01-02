<?php

use App\Http\Controllers\AkunFotoController;
use App\Http\Controllers\AnggotaExportController;
use App\Http\Controllers\Api\AkunController;
use App\Http\Controllers\Api\AnggotaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\WilayahController;
use App\Http\Controllers\Api\WorkspaceController;
use App\Http\Controllers\C1UploadController;
use App\Http\Middleware\EnsureMobilePasswordChanged;
use App\Http\Middleware\MobileResponseHeaders;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.')->middleware(MobileResponseHeaders::class)->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:30,1')->name('login');
    Route::middleware('auth:mobile')->group(function () {
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::put('password', [AuthController::class, 'password'])->middleware('throttle:10,1')->name('password');
        Route::middleware([EnsureMobilePasswordChanged::class, 'throttle:180,1'])->group(function () {
            Route::get('dashboard', [WorkspaceController::class, 'dashboard'])->name('dashboard');
            Route::get('profil', [WorkspaceController::class, 'profile'])->name('profil');
            Route::post('foto-profil', [WorkspaceController::class, 'photo'])->name('foto-profil');
            Route::get('opsi-wilayah', [WorkspaceController::class, 'options'])->name('opsi-wilayah');
            Route::get('anggota/export', AnggotaExportController::class)->name('anggota.export');
            Route::get('anggota/{anggota}/foto', [App\Http\Controllers\AnggotaController::class, 'foto'])->name('anggota.foto');
            Route::get('anggota/{anggota}/foto-ktp', [App\Http\Controllers\AnggotaController::class, 'fotoKtp'])->name('anggota.foto-ktp');
            Route::apiResource('anggota', AnggotaController::class)->parameters(['anggota' => 'anggota']);
            Route::get('akun/{akun}/foto', [AkunFotoController::class, 'show'])->name('akun.foto');
            Route::get('akun/{akun}/foto-ktp', [AkunFotoController::class, 'ktp'])->name('akun.foto-ktp');
            Route::apiResource('akun', AkunController::class);
            Route::patch('akun/{akun}/status', [AkunController::class, 'status'])->name('akun.status');
            Route::post('akun/{akun}/reset-password', [AkunController::class, 'reset'])->name('akun.reset-password');
            Route::get('c1', [WorkspaceController::class, 'c1'])->name('c1.index');
            Route::post('c1', [WorkspaceController::class, 'uploadC1'])->name('c1.store');
            Route::get('c1/{c1}/foto', [C1UploadController::class, 'foto'])->name('c1.foto');
            Route::get('log-aktivitas', [WorkspaceController::class, 'logs'])->name('log-aktivitas');
            Route::prefix('wilayah')->middleware('permission:manage wilayah')->group(function () {
                Route::get('import/template', [WilayahController::class, 'template'])->name('wilayah.template');
                Route::post('import', [WilayahController::class, 'import'])->name('wilayah.import');
                Route::get('{level}', [WilayahController::class, 'index'])->whereIn('level', ['kecamatan', 'desa', 'rt'])->name('wilayah.index');
                foreach (['kecamatan', 'desa', 'rt'] as $level) {
                    Route::post($level, [WilayahController::class, $level])->name('wilayah.'.$level.'.store');
                    Route::put($level.'/{'.$level.'}', [WilayahController::class, $level])->name('wilayah.'.$level.'.update');
                }
                Route::delete('{level}/{id}', [WilayahController::class, 'destroy'])->whereIn('level', ['kecamatan', 'desa', 'rt'])->name('wilayah.destroy');
            });
        });
    });
});
