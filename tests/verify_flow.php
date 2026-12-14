<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\JadwalPreventif;
use App\Models\FormulirPreventif;
use App\Models\DataKaryawan;
use App\Models\KonfirmasiKaryawan;

echo "=== 1. VERIFIKASI JADWAL ID 2 (INDRI) ===\n";
$j2 = JadwalPreventif::with(['dataPc.karyawan', 'formulir', 'riwayatPenjadwalan'])->find(2);
if ($j2) {
    echo "ID: {$j2->jadwal_preventif_id}\n";
    echo "Kode PC: {$j2->dataPc->kode_inventaris}\n";
    echo "PIC: " . ($j2->dataPc->karyawan->nama_karyawan ?? '-') . "\n";
    echo "Tanggal Rencana: {$j2->tanggal_rencana->format('d M Y')}\n";
    echo "Status: {$j2->status_jadwal}\n";
    echo "Formulir: " . ($j2->formulir ? 'ADA' : 'TIDAK ADA (bersih)') . "\n";
}

echo "\n=== 2. VERIFIKASI ANTREAN SIAP DIPERIKSA (CHECKLIST) ===\n";
$schedulesReady = JadwalPreventif::with(['dataPc.karyawan', 'teknisi', 'formulir'])
    ->whereIn('status_jadwal', ['siap_diperiksa', 'dalam_pemeriksaan'])
    ->whereDate('tanggal_rencana', '<=', today())
    ->orderBy('tanggal_rencana')
    ->get();

echo "Jumlah antrean siap diperiksa: " . $schedulesReady->count() . "\n";
foreach ($schedulesReady as $s) {
    echo "  - [{$s->dataPc->kode_inventaris}] Tanggal: {$s->tanggal_rencana->format('d M Y')}, Status: {$s->status_jadwal}\n";
}
$indriInQueue = $schedulesReady->contains('jadwal_preventif_id', 2);
echo "Apakah PC INDRI (30 Okt 2026) masuk antrean? " . ($indriInQueue ? 'YA (SALAH!)' : 'TIDAK (BENAR - SUDAH LOLOS FILTER TANGGAL & STATUS!)') . "\n";

echo "\n=== 3. VERIFIKASI TOKEN QR KONFIRMASI ===\n";
$allJadwal = JadwalPreventif::all();
$tanpaToken = 0;
foreach ($allJadwal as $j) {
    $hasToken = KonfirmasiKaryawan::where('jadwal_preventif_id', $j->jadwal_preventif_id)->exists();
    if (!$hasToken) {
        $tanpaToken++;
    }
}
echo "Total Jadwal: " . $allJadwal->count() . ", Tanpa Token QR: {$tanpaToken}\n";

echo "\n=== SEMUA VERIFIKASI SELESAI ===\n";

