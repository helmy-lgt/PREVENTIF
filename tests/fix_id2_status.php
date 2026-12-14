<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\JadwalPreventif;
use App\Models\FormulirPreventif;
use App\Models\HasilChecksheet;
use App\Models\FotoPemeriksaan;
use App\Models\RiwayatStatusPreventif;

$j = JadwalPreventif::find(2);
if (!$j) {
    echo "Jadwal 2 not found\n";
    exit;
}

// 1. Delete draft formulir #4
$formulir = FormulirPreventif::where('jadwal_preventif_id', 2)->first();
if ($formulir && $formulir->status_formulir === 'draf') {
    $hasilIds = HasilChecksheet::where('formulir_preventif_id', $formulir->formulir_preventif_id)->pluck('hasil_checksheet_id');
    FotoPemeriksaan::whereIn('hasil_checksheet_id', $hasilIds)->delete();
    HasilChecksheet::where('formulir_preventif_id', $formulir->formulir_preventif_id)->delete();
    $formulir->delete();
    echo "Deleted draft formulir #{$formulir->formulir_preventif_id}\n";
}

// 2. Set status to menunggu_penjadwalan_ulang (waiting for 30 Oct 2026)
$j->status_jadwal = 'menunggu_penjadwalan_ulang';
$j->tanggal_rencana = '2026-10-30';
$j->save();

RiwayatStatusPreventif::create([
    'jadwal_preventif_id' => $j->jadwal_preventif_id,
    'status_sebelumnya' => 'dalam_pemeriksaan',
    'status_baru' => 'menunggu_penjadwalan_ulang',
    'diubah_oleh' => 1,
    'keterangan' => 'Reset status ke menunggu_penjadwalan_ulang (target tanggal 30 Okt 2026)',
]);

echo "Jadwal 2 updated: status = {$j->status_jadwal}, tanggal_rencana = {$j->tanggal_rencana->format('Y-m-d')}\n";

