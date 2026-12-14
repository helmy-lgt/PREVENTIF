<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartemenController;
use App\Http\Controllers\ItAssetController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\KerusakanController;
use App\Http\Controllers\ModulePageController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PenilaianKondisiController;
use App\Http\Controllers\PreventiveController;
use App\Http\Controllers\TemplatePmController;
use App\Http\Controllers\ValidasiQrController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->to(auth()->user()->defaultHomeRoute());
    }

    return response()
        ->view('auth.login')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache')
        ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
});

Route::get('/login', function () {
    if (auth()->check()) {
        return redirect()->to(auth()->user()->defaultHomeRoute());
    }

    return response()
        ->view('auth.login')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache')
        ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
})->name('login');

Route::post('/login', [AuthController::class, 'login'])->name('login.process');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Halaman publik/internal pemindaian QR (dapat diakses karyawan saat scan QR maupun teknisi/koor IT)
Route::get('/qr/verifikasi/{token}', [ValidasiQrController::class, 'verifikasiToken'])->name('qr.verifikasi');
Route::post('/preventive/konfirmasi/{konfirmasi}', [PreventiveController::class, 'prosesKonfirmasi'])->name('preventive.konfirmasi.proses');
Route::post('/validasi/karyawan/{validasi}', [ValidasiQrController::class, 'prosesValidasiKaryawan'])->name('validasi.karyawan.proses');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    // Data Aset (PC & Laptop) dengan pemisahan hak akses Lihat, Kelola, Hapus, & Analitik WP
    Route::get('/assets/export', [ItAssetController::class, 'exportExcel'])->middleware('permission:assets.view')->name('assets.export');
    Route::get('/assets/export-wp', [ItAssetController::class, 'exportWp'])->middleware('permission:penilaian.view')->name('assets.export.wp');
    Route::get('/assets/template', [ItAssetController::class, 'downloadTemplate'])->middleware('permission:assets.manage')->name('assets.template');
    Route::post('/assets/import', [ItAssetController::class, 'importExcel'])->middleware('permission:assets.manage')->name('assets.import');
    Route::post('/assets/bulk-action', [ItAssetController::class, 'bulkAction'])->middleware('permission:assets.delete')->name('assets.bulk');

    Route::get('/assets', [ItAssetController::class, 'index'])->middleware('permission:assets.view')->name('assets.index');
    Route::get('/assets/create', [ItAssetController::class, 'create'])->middleware('permission:assets.manage')->name('assets.create');
    Route::post('/assets', [ItAssetController::class, 'store'])->middleware('permission:assets.manage')->name('assets.store');
    Route::get('/assets/{asset}', [ItAssetController::class, 'show'])->middleware('permission:assets.view')->name('assets.show');
    Route::get('/assets/{asset}/edit', [ItAssetController::class, 'edit'])->middleware('permission:assets.manage')->name('assets.edit');
    Route::match(['put', 'patch'], '/assets/{asset}', [ItAssetController::class, 'update'])->middleware('permission:assets.manage')->name('assets.update');
    Route::delete('/assets/{asset}', [ItAssetController::class, 'destroy'])->middleware('permission:assets.delete')->name('assets.destroy');

    // Data Kerusakan
    Route::get('/kerusakan', [KerusakanController::class, 'index'])->middleware('permission:kerusakan.view')->name('kerusakan.index');
    Route::get('/kerusakan/create', [KerusakanController::class, 'create'])->middleware('permission:kerusakan.manage')->name('kerusakan.create');
    Route::post('/kerusakan', [KerusakanController::class, 'store'])->middleware('permission:kerusakan.manage')->name('kerusakan.store');
    Route::get('/kerusakan/{kerusakan}/tindakan', [KerusakanController::class, 'tindakan'])->middleware('permission:kerusakan.manage')->name('kerusakan.tindakan');
    Route::put('/kerusakan/{kerusakan}/tindakan', [KerusakanController::class, 'simpanTindakan'])->middleware('permission:kerusakan.manage')->name('kerusakan.simpan-tindakan');
    Route::post('/kerusakan/{kerusakan}/selesai', [KerusakanController::class, 'selesaikanCepat'])->middleware('permission:kerusakan.manage')->name('kerusakan.selesai');
    Route::get('/kerusakan/{kerusakan}/edit', [KerusakanController::class, 'edit'])->middleware('permission:kerusakan.manage')->name('kerusakan.edit');
    Route::match(['put', 'patch'], '/kerusakan/{kerusakan}', [KerusakanController::class, 'update'])->middleware('permission:kerusakan.manage')->name('kerusakan.update');
    Route::delete('/kerusakan/{kerusakan}', [KerusakanController::class, 'destroy'])->middleware('permission:kerusakan.manage')->name('kerusakan.destroy');
    Route::get('/kerusakan/{kerusakan}', [KerusakanController::class, 'show'])->middleware('permission:kerusakan.view')->name('kerusakan.show');

    // Master Karyawan
    Route::middleware('permission:master.karyawan')->group(function () {
        Route::get('/karyawan/export', [KaryawanController::class, 'exportExcel'])->name('karyawan.export');
        Route::get('/karyawan/template', [KaryawanController::class, 'downloadTemplate'])->name('karyawan.template');
        Route::post('/karyawan/import', [KaryawanController::class, 'importExcel'])->name('karyawan.import');
        Route::post('/karyawan/bulk-action', [KaryawanController::class, 'bulkAction'])->name('karyawan.bulk');
        Route::resource('karyawan', KaryawanController::class);
    });

    // Master Departemen
    Route::middleware('permission:master.departemen')->group(function () {
        Route::post('/departemen/bulk-action', [DepartemenController::class, 'bulkAction'])->name('departemen.bulk');
        Route::resource('departemen', DepartemenController::class)->parameters(['departemen' => 'departemen']);
    });

    // Master Template Preventive (Fokus saat ini: PC & Laptop)
    Route::middleware('permission:preventive.jadwal,settings.manage')->prefix('master/template-pm')->name('template-pm.')->group(function () {
        Route::get('/', [TemplatePmController::class, 'index'])->name('index');
        Route::post('/', [TemplatePmController::class, 'store'])->name('store');
        Route::get('/{template}/edit', [TemplatePmController::class, 'edit'])->name('edit');
        Route::put('/{template}', [TemplatePmController::class, 'update'])->name('update');
        Route::post('/{template}/toggle', [TemplatePmController::class, 'toggle'])->name('toggle');
        Route::post('/{template}/bagi-mingguan', [TemplatePmController::class, 'distributeWeekly'])->name('distribute');
        Route::delete('/{template}', [TemplatePmController::class, 'destroy'])->name('destroy');

        Route::post('/{template}/butir', [TemplatePmController::class, 'storeItem'])->name('items.store');
        Route::put('/{template}/butir/{item}', [TemplatePmController::class, 'updateItem'])->name('items.update');
        Route::post('/{template}/butir/{item}/toggle', [TemplatePmController::class, 'toggleItem'])->name('items.toggle');
        Route::delete('/{template}/butir/{item}', [TemplatePmController::class, 'destroyItem'])->name('items.destroy');
    });

    // Penilaian Kondisi PC (SPK Weighted Product / ISO 55001)
    Route::middleware('permission:penilaian.view')->group(function () {
        Route::get('/penilaian-kondisi', [PenilaianKondisiController::class, 'index'])->name('penilaian.index');
        Route::get('/penilaian-kondisi/export', [PenilaianKondisiController::class, 'exportExcel'])->name('penilaian.export');
        Route::post('/penilaian-kondisi/sync', [PenilaianKondisiController::class, 'syncPeremajaan'])->name('penilaian.sync');
        Route::get('/penilaian-kondisi/{pc}', [PenilaianKondisiController::class, 'show'])->name('penilaian.show');
    });

    // Pemeliharaan Preventif
    Route::get('/preventive/{page}', ModulePageController::class)
        ->where('page', 'jadwal|konfirmasi|checklist|reschedule')
        ->middleware('permission:preventive.jadwal,preventive.checklist')
        ->name('preventive.page');

    Route::middleware('permission:preventive.jadwal')->group(function () {
        Route::post('/preventive/jadwal/bulk-action', [PreventiveController::class, 'bulkAction'])->name('preventive.jadwal.bulk');
        Route::post('/preventive/jadwal/{jadwal}/konfirmasi', [PreventiveController::class, 'konfirmasiTeknisi'])->name('preventive.jadwal.konfirmasi');
        Route::post('/preventive/jadwal/{jadwal}/setujui-reschedule', [PreventiveController::class, 'approveReschedule'])->name('preventive.jadwal.approve-reschedule');
        Route::delete('/preventive/jadwal/{jadwal}', [PreventiveController::class, 'destroyJadwal'])->name('preventive.jadwal.destroy');
        Route::post('/preventive/reschedule', [PreventiveController::class, 'storeReschedule'])->name('preventive.reschedule.store');
        Route::get('/preventive/excel/template', [PreventiveController::class, 'downloadTemplateExcel'])->name('preventive.excel.template');
        Route::post('/preventive/excel/import', [PreventiveController::class, 'importExcel'])->name('preventive.excel.import');
    });

    Route::middleware('permission:preventive.checklist')->group(function () {
        Route::get('/preventive/checklist/{jadwal}/isi', [PreventiveController::class, 'editChecklist'])->name('preventive.checklist.edit');
        Route::post('/preventive/checklist/{jadwal}/isi', [PreventiveController::class, 'simpanChecklist'])->name('preventive.checklist.store');
        Route::get('/preventive/formulir/{formulir}/cetak', [PreventiveController::class, 'cetakFormulir'])->name('preventive.formulir.cetak');
    });

    // Validasi Preventif & QR
    Route::get('/validasi/{page}', ModulePageController::class)
        ->where('page', 'validasi-karyawan|validasi-ketua|pemindaian-qr')
        ->middleware('permission:validasi.ketua,qr.scan')
        ->name('validation.page');

    Route::post('/validasi/ketua/{validasi}', [ValidasiQrController::class, 'prosesValidasiKetua'])
        ->middleware('permission:validasi.ketua')
        ->name('validasi.ketua.proses');

    Route::post('/qr/pindai', [ValidasiQrController::class, 'pindaiToken'])
        ->middleware('permission:qr.scan')
        ->name('qr.pindai');

    // Pengaturan Sistem, Akun & Hak Akses
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('settings');
        Route::post('/pengaturan/akun', [PengaturanController::class, 'storeAkun'])->name('settings.akun.store');
        Route::put('/pengaturan/akun/{akun}', [PengaturanController::class, 'updateAkun'])->name('settings.akun.update');
        Route::delete('/pengaturan/akun/{akun}', [PengaturanController::class, 'destroyAkun'])->name('settings.akun.destroy');
        Route::post('/pengaturan/akun/{akun}/toggle', [PengaturanController::class, 'toggleAkun'])->name('settings.akun.toggle');
        Route::put('/pengaturan/hak-akses', [PengaturanController::class, 'updatePermissions'])->name('settings.permissions.update');
        Route::post('/pengaturan/karyawan', [PengaturanController::class, 'storeKaryawan'])->name('settings.karyawan.store');
        Route::post('/pengaturan/checksheet', [PengaturanController::class, 'storeChecksheet'])->name('settings.checksheet.store');
    });
});
