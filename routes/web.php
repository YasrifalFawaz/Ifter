<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\BahanAjarDownloadController;
use App\Http\Controllers\Guru\BahanAjarController;
use App\Http\Controllers\Guru\CatatanAnekdotController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Guru\JurnalHarianController;
use App\Http\Controllers\Guru\PenugasanTambahanController;
use App\Http\Controllers\Guru\PresensiController;
use App\Http\Controllers\JadwalSupervisiController;
use App\Http\Controllers\Kepsek\ArsipSemesterController;
use App\Http\Controllers\Kepsek\CatatanAnekdotController as KepsekCatatanAnekdotController;
use App\Http\Controllers\Kepsek\DashboardController as KepsekDashboardController;
use App\Http\Controllers\Kepsek\DokumenGuruController;
use App\Http\Controllers\Kepsek\LaporanController;
use App\Http\Controllers\Kepsek\PelaksanaanSupelController;
use App\Http\Controllers\Kepsek\RekapKehadiranController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PenugasanController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\PenugasanController as StaffPenugasanController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LoginController::class, 'create'])->name('home');
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('guest')->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('guest')->group(function (): void {
    Route::get('/lupa-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/lupa-password', [ForgotPasswordController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/pengaturan/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::get('/bahan-ajar/{bahanAjar}/download', BahanAjarDownloadController::class)->name('bahan-ajar.download');
    Route::get('/bahan-ajar/{bahanAjar}/lihat', [BahanAjarDownloadController::class, 'preview'])->name('bahan-ajar.preview');

    Route::prefix('pegawai')
        ->name('pegawai.')
        ->middleware('role:kepsek')
        ->controller(PegawaiController::class)
        ->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{user}', 'update')->name('update');
            Route::delete('/{user}', 'destroy')->name('destroy');
        });

    Route::prefix('jadwal-supervisi')
        ->name('jadwal-supervisi.')
        ->middleware('role:kepsek')
        ->controller(JadwalSupervisiController::class)
        ->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{jadwalSupervisi}', 'update')->name('update');
            Route::delete('/{jadwalSupervisi}', 'destroy')->name('destroy');
        });

    Route::prefix('penugasan')
        ->name('penugasan.')
        ->middleware('role:kepsek')
        ->controller(PenugasanController::class)
        ->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{penugasan}/bukti', 'downloadBukti')->name('bukti');
            Route::put('/{penugasan}', 'update')->name('update');
            Route::delete('/{penugasan}', 'destroy')->name('destroy');
        });

    foreach (['kepsek', 'guru'] as $role) {
        Route::prefix($role)->middleware('role:'.$role)->name($role.'.')->group(function (): void {
            Route::prefix('rekap-laporan/{laporan}')->whereIn('laporan', ['penugasan', 'supel', 'jurnal'])->name('rekap.')->controller(LaporanController::class)->group(function (): void {
                Route::get('/', 'index')->name('laporan');
                Route::get('/ekspor/{format}', 'index')->whereIn('format', ['pdf', 'xlsx'])->name('unduh');
                Route::get('/{id}/{format?}', 'show')->whereNumber('id')->where('format', 'pdf')->name('detail');
            });
            Route::prefix('rekap-laporan')->name('rekap.')->controller(RekapKehadiranController::class)->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/ekspor/{format}', 'export')->whereIn('format', ['pdf', 'xlsx'])->name('export');
                Route::get('/{id}', 'show')->whereNumber('id')->name('show');
                Route::get('/{id}/pdf', 'pdf')->whereNumber('id')->name('pdf');
            });
        });

        Route::prefix($role.'/presensi')->middleware('role:'.$role)->name($role.'.presensi.')->controller(PresensiController::class)->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('/preview', 'preview')->middleware('throttle:10,1')->name('preview');
            Route::post('/simpan', 'store')->name('store');
            Route::post('/batal', 'cancel')->name('cancel');
            Route::get('/{id}', 'show')->whereNumber('id')->name('show');
            Route::get('/{id}/pdf', 'pdf')->whereNumber('id')->name('pdf');
        });
    }

    Route::prefix('kepsek')
        ->name('kepsek.')
        ->middleware('role:kepsek')
        ->group(function (): void {
            Route::get('/dashboard', [KepsekDashboardController::class, 'index'])->name('dashboard');
            Route::get('/pelaksanaan-supel', [PelaksanaanSupelController::class, 'index'])
                ->middleware('permission:supervisi.manage')
                ->name('pelaksanaan-supel.index');
            Route::get('/pelaksanaan-supel/{jadwalSupervisi}', [PelaksanaanSupelController::class, 'show'])
                ->middleware('permission:supervisi.manage')
                ->name('pelaksanaan-supel.show');
            Route::put('/pelaksanaan-supel/{jadwalSupervisi}', [PelaksanaanSupelController::class, 'save'])
                ->middleware('permission:supervisi.manage')
                ->name('pelaksanaan-supel.save');
            Route::get('/dokumen-guru', [DokumenGuruController::class, 'index'])->name('dokumen-guru.index');
            Route::get('/dokumen-guru/{bahanAjar}/berkas', [DokumenGuruController::class, 'download'])
                ->can('view', 'bahanAjar')->name('dokumen-guru.download');
            Route::get('/anekdot', [KepsekCatatanAnekdotController::class, 'index'])
                ->middleware('permission:anekdot.view_all')
                ->name('anekdot.index');
            Route::prefix('arsip')->name('arsip.')->controller(ArsipSemesterController::class)->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/semester', 'semester')->name('semester');
                Route::get('/dokumen/{key}/{action}', 'file')->whereIn('action', ['lihat', 'unduh'])->name('active-file');
                Route::get('/konfirmasi', 'prepare')->name('prepare');
                Route::post('/finalisasi', 'store')->name('store');
                Route::get('/proses/{token}', 'progress')->name('progress');
                Route::post('/proses/{token}/batal', 'cancel')->name('cancel');
                Route::match(['get', 'post'], '/zip', 'zip')->name('zip');
                Route::get('/versi/{versi}/{action}', 'finalFile')->whereIn('action', ['lihat', 'unduh'])->name('file');
            });
            Route::get('/{module}', [KepsekDashboardController::class, 'module'])->name('module');
        });

    Route::prefix('guru')
        ->name('guru.')
        ->middleware('role:guru')
        ->group(function (): void {
            Route::get('/dashboard', [GuruDashboardController::class, 'index'])->name('dashboard');
            Route::get('/jurnal-harian', [JurnalHarianController::class, 'index'])->name('jurnal-harian.index');
            Route::post('/jurnal-harian', [JurnalHarianController::class, 'store'])->name('jurnal-harian.store');
            Route::get('/bahan-ajar', [BahanAjarController::class, 'index'])
                ->middleware('permission:bahan_ajar.upload')
                ->name('bahan-ajar.index');
            Route::post('/bahan-ajar', [BahanAjarController::class, 'store'])
                ->middleware('permission:bahan_ajar.upload')
                ->name('bahan-ajar.store');
            Route::delete('/bahan-ajar/{bahanAjar}', [BahanAjarController::class, 'destroy'])
                ->middleware('permission:bahan_ajar.upload')
                ->name('bahan-ajar.destroy');
            Route::get('/penugasan-tambahan', [PenugasanTambahanController::class, 'index'])
                ->middleware('permission:penugasan.submit_bukti')
                ->name('penugasan-tambahan.index');
            Route::post('/penugasan-tambahan/{penugasan}/bukti', [PenugasanTambahanController::class, 'submitBukti'])
                ->middleware('permission:penugasan.submit_bukti')
                ->name('penugasan-tambahan.submit-bukti');
            Route::get('/penugasan-tambahan/{penugasan}/bukti', [PenugasanTambahanController::class, 'downloadBukti'])
                ->name('penugasan-tambahan.download-bukti');
            Route::get('/anekdot', [CatatanAnekdotController::class, 'index'])->name('anekdot.index');
            Route::post('/anekdot', [CatatanAnekdotController::class, 'store'])->name('anekdot.store');

            Route::get('/{module}', [GuruDashboardController::class, 'module'])->name('module');
        });

    Route::prefix('staff')
        ->name('staff.')
        ->middleware('role:staff')
        ->group(function (): void {
            Route::get('/dashboard', [StaffDashboardController::class, 'index'])->name('dashboard');
            Route::get('/penugasan', [StaffPenugasanController::class, 'index'])->name('penugasan.index');
            Route::post('/penugasan/{penugasan}/bukti', [StaffPenugasanController::class, 'submitBukti'])
                ->middleware('permission:penugasan.submit_bukti')
                ->name('penugasan.submit-bukti');
            Route::get('/penugasan/{penugasan}/bukti', [StaffPenugasanController::class, 'downloadBukti'])
                ->name('penugasan.download-bukti');
        });
});
