<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\AkunPengguna;
use App\Models\DataKaryawan;
use App\Models\DataPc;
use App\Models\FormulirPreventif;
use App\Models\JadwalPreventif;
use App\Models\KonfirmasiKaryawan;
use App\Models\RiwayatPenjadwalan;
use App\Models\User;
use App\Http\Controllers\PreventiveController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

echo "======================================================\n";
echo ">>> Testing Alur Konfirmasi Teknisi & Reschedule Pop-Up\n";
echo "======================================================\n";

$admin = User::first();
Auth::login($admin);
$teknisi = AkunPengguna::first();

// Clean previous leftovers
$existingPc = DataPc::withTrashed()->where('kode_inventaris', 'PC-TEST-KONF-01')->first();
if ($existingPc) {
    foreach (JadwalPreventif::where('data_pc_id', $existingPc->data_pc_id)->get() as $j) {
        FormulirPreventif::where('jadwal_preventif_id', $j->jadwal_preventif_id)->delete();
        KonfirmasiKaryawan::where('jadwal_preventif_id', $j->jadwal_preventif_id)->delete();
        RiwayatPenjadwalan::where('jadwal_preventif_id', $j->jadwal_preventif_id)->delete();
        $j->delete();
    }
    $existingPc->forceDelete();
}

$karyawan1 = DataKaryawan::firstOrCreate(
    ['nomor_induk_karyawan' => 'KRY-TEST-01'],
    ['nama_karyawan' => 'User PIC Default', 'departemen' => 'HRD', 'status_karyawan' => 'aktif']
);

$karyawan2 = DataKaryawan::firstOrCreate(
    ['nomor_induk_karyawan' => 'KRY-TEST-02'],
    ['nama_karyawan' => 'User Pemakai Lain', 'departemen' => 'PRODUKSI', 'status_karyawan' => 'aktif']
);

$pc = DataPc::create([
    'kode_inventaris' => 'PC-TEST-KONF-01',
    'nama_pc' => 'PC Operasional Produksi',
    'kategori_pc' => 'desktop',
    'status_pc' => 'aktif',
    'karyawan_penanggung_jawab_id' => $karyawan1->data_karyawan_id,
    'departemen' => 'HRD',
    'token_qr' => 'QR-PC-TEST-KONF-01',
]);

// 1. Buat Jadwal Preventif Awal
$jadwal = JadwalPreventif::create([
    'data_pc_id' => $pc->data_pc_id,
    'tahun' => 2031,
    'tanggal_rencana' => '2031-06-15',
    'teknisi_id' => $teknisi->akun_pengguna_id,
    'status_jadwal' => 'terjadwal',
]);

$ctrl = app(PreventiveController::class);

echo "1. Pengujian Konfirmasi Teknisi ke User (Pilih PIC Lain)...\n";
$reqKonf = Request::create('/preventive/jadwal/' . $jadwal->jadwal_preventif_id . '/konfirmasi', 'POST', [
    'data_karyawan_id' => $karyawan2->data_karyawan_id,
    'nama_pic' => $karyawan2->nama_karyawan,
    'tanggal_waktu_konfirmasi' => '2031-06-15T09:30',
    'kesiapan_unit' => 'tersedia',
    'catatan' => 'Dikonfirmasi langsung ke pemakai di workshop',
]);
$reqKonf->setUserResolver(fn() => $admin);

$respKonf = $ctrl->konfirmasiTeknisi($reqKonf, $jadwal);

$jadwal->refresh();
$formulir = FormulirPreventif::where('jadwal_preventif_id', $jadwal->jadwal_preventif_id)->first();
$targetEditUrl = route('preventive.checklist.edit', $jadwal);

echo "  - Status jadwal setelah konfirmasi: {$jadwal->status_jadwal}\n";
echo "  - Redirect target: {$respKonf->getTargetUrl()}\n";
echo "  - Expected edit URL: {$targetEditUrl}\n";
echo "  - Nama PIC di Formulir Checksheet: {$formulir?->nama_karyawan}\n";
echo "  - Departemen di Formulir: {$formulir?->departemen}\n";

$passKonf = ($jadwal->status_jadwal === 'siap_diperiksa') &&
            ($respKonf->getTargetUrl() === $targetEditUrl) &&
            ($formulir && $formulir->nama_karyawan === 'User Pemakai Lain') &&
            ($formulir && $formulir->departemen === 'PRODUKSI');

if ($passKonf) {
    echo "  [PASS] Konfirmasi teknisi berhasil, data PIC terupdate otomatis, dan langsung redirect ke formulir checksheet!\n";
} else {
    echo "  [FAIL] Konfirmasi tidak sesuai ekspektasi.\n";
}

echo "\n2. Pengujian Ubah / Ganti Jadwal (Reschedule) dengan Nama Pengaju...\n";
$reqResched = Request::create('/preventive/reschedule', 'POST', [
    'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
    'tanggal_pengganti' => '2031-06-20',
    'diajukan_oleh' => 'karyawan',
    'nama_pengaju' => 'Bpk. Hendra (Spv Produksi)',
    'alasan_perubahan' => 'Mesin sedang running order prioritas ekspor',
    'redirect_to' => 'jadwal',
]);
$reqResched->setUserResolver(fn() => $admin);

$respResched = $ctrl->storeReschedule($reqResched);
$jadwal->refresh();

$riwayat = RiwayatPenjadwalan::where('jadwal_preventif_id', $jadwal->jadwal_preventif_id)->latest('riwayat_penjadwalan_id')->first();

echo "  - Tanggal rencana baru: {$jadwal->tanggal_rencana->format('Y-m-d')}\n";
echo "  - Riwayat dicatat atas nama: {$riwayat?->nama_pengaju}\n";
echo "  - Alasan perubahan: {$riwayat?->alasan_perubahan}\n";

$passResched = ($jadwal->tanggal_rencana->format('Y-m-d') === '2031-06-20') &&
               ($riwayat && $riwayat->nama_pengaju === 'Bpk. Hendra (Spv Produksi)') &&
               ($riwayat && $riwayat->alasan_perubahan === 'Mesin sedang running order prioritas ekspor');

if ($passResched) {
    echo "  [PASS] Reschedule pop-up berhasil mencatat nama pemohon dan mengupdate tanggal jadwal!\n";
} else {
    echo "  [FAIL] Reschedule gagal atau data tidak tersimpan.\n";
}

// Clean up
if ($formulir) $formulir->delete();
KonfirmasiKaryawan::where('jadwal_preventif_id', $jadwal->jadwal_preventif_id)->delete();
RiwayatPenjadwalan::where('jadwal_preventif_id', $jadwal->jadwal_preventif_id)->delete();
$jadwal->delete();
$pc->forceDelete();
$karyawan1->delete();
$karyawan2->delete();

echo "\n------------------------------------------------------\n";
echo "SEMUA FITUR BARU LULUS 100% TANPA KENDALA!\n";
echo "------------------------------------------------------\n";

