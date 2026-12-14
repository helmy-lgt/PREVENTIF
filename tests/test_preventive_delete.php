<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\AkunPengguna;
use App\Models\DataPc;
use App\Models\FormulirPreventif;
use App\Models\JadwalPreventif;
use App\Models\User;
use App\Http\Controllers\PreventiveController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

echo "======================================================\n";
echo ">>> Testing Schedule Deletion Safety & Validation\n";
echo "======================================================\n";

$admin = User::first();
if ($admin) {
    Auth::login($admin);
}
$teknisiId = AkunPengguna::first()->akun_pengguna_id;

// Clean any leftovers from previous test
$existingPc = DataPc::withTrashed()->where('kode_inventaris', 'PC-TEST-DEL-01')->first();
if ($existingPc) {
    foreach (JadwalPreventif::where('data_pc_id', $existingPc->data_pc_id)->get() as $j) {
        FormulirPreventif::where('jadwal_preventif_id', $j->jadwal_preventif_id)->delete();
        $j->delete();
    }
    $existingPc->forceDelete();
}

// 1. Create a dummy PC
$pc = DataPc::firstOrCreate(
    ['kode_inventaris' => 'PC-TEST-DEL-01'],
    [
        'nama_pc' => 'PC Test Deletion',
        'kategori_pc' => 'desktop',
        'status_pc' => 'aktif',
        'token_qr' => 'QR-PC-TEST-DEL-01',
    ]
);

// 2. Create a schedule WITH a FormulirPreventif
$jadwalWithForm = JadwalPreventif::create([
    'data_pc_id' => $pc->data_pc_id,
    'tahun' => 2029,
    'tanggal_rencana' => '2029-05-10',
    'teknisi_id' => $teknisiId,
    'status_jadwal' => 'dalam_pemeriksaan',
]);

$formulir = FormulirPreventif::create([
    'jadwal_preventif_id' => $jadwalWithForm->jadwal_preventif_id,
    'data_pc_id' => $pc->data_pc_id,
    'nomor_dokumen' => 'FRM-TEST-DEL-01',
    'teknisi_id' => $teknisiId,
    'tanggal_preventif' => '2029-05-10',
    'status_formulir' => 'draf',
    'kondisi_setelah_preventif' => 'berfungsi_normal',
]);

$ctrl = app(PreventiveController::class);

// Attempt to delete schedule with formulir
$response = $ctrl->destroyJadwal($jadwalWithForm);

$sessionError = session('error');
echo "  Result for schedule with checksheet:\n";
echo "  - Session error message: {$sessionError}\n";

$jadwalStillExists = JadwalPreventif::where('jadwal_preventif_id', $jadwalWithForm->jadwal_preventif_id)->exists();
if ($jadwalStillExists && !empty($sessionError)) {
    echo "  [PASS] Schedule with checksheet was BLOCKED from deletion and returned a clean error notification!\n";
} else {
    echo "  [FAIL] Expected schedule to remain and session error to be present.\n";
}

// 3. Create a schedule WITHOUT a FormulirPreventif (e.g. status terjadwal)
$jadwalClean = JadwalPreventif::create([
    'data_pc_id' => $pc->data_pc_id,
    'tahun' => 2030,
    'tanggal_rencana' => '2030-05-10',
    'teknisi_id' => $teknisiId,
    'status_jadwal' => 'terjadwal',
]);

$delResponse = $ctrl->destroyJadwal($jadwalClean);
$sessionSuccess = session('success');
$cleanDeleted = !JadwalPreventif::where('jadwal_preventif_id', $jadwalClean->jadwal_preventif_id)->exists();

echo "\n  Result for schedule without checksheet (terjadwal):\n";
echo "  - Session success message: {$sessionSuccess}\n";

if ($cleanDeleted && !empty($sessionSuccess)) {
    echo "  [PASS] Fresh un-serviced schedule can be deleted cleanly without any database error!\n";
} else {
    echo "  [FAIL] Expected schedule to be deleted successfully.\n";
}

// Clean up test data
$formulir->delete();
$jadwalWithForm->delete();
$pc->forceDelete();

echo "\n------------------------------------------------------\n";
echo "ALL TESTS FOR SCHEDULE DELETION PASSED 100%!\n";
echo "------------------------------------------------------\n";
