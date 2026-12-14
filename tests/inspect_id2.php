<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\DataPc;
use App\Models\JadwalPreventif;
use App\Models\DataKerusakan;
use Illuminate\Support\Facades\DB;

$trashed = DataPc::onlyTrashed()->get();
echo "Trashed count: " . $trashed->count() . "\n";
foreach ($trashed as $t) {
    echo "Trashed ID: {$t->data_pc_id} | Kode: {$t->kode_inventaris}\n";
    // Bersihkan relasi jika ada
    JadwalPreventif::where('data_pc_id', $t->data_pc_id)->delete();
    DataKerusakan::where('data_pc_id', $t->data_pc_id)->delete();
    $t->forceDelete();
}
echo "Trashed PCs force-deleted completely.\n";

// Sekarang renumber active PCs dari 001
$active = DataPc::whereNull('deleted_at')->orderBy('data_pc_id')->get();
echo "Active PCs to renumber: " . $active->count() . "\n";

// Langkah 1: Berikan temporary kode unik agar tidak bentrok unique constraint saat swapping
foreach ($active as $p) {
    $p->update(['kode_inventaris' => 'TEMP-' . $p->data_pc_id . '-' . str()->random(5)]);
}

// Langkah 2: Berikan nomor urut baru dari 001
$seq = 1;
foreach ($active as $p) {
    $kategoriPrefix = (strtoupper(trim((string) $p->kategori)) === 'LAPTOP') ? 'LP-MWT' : 'PC-MWT';
    $newKode = sprintf('%s-2026-%03d', $kategoriPrefix, $seq);
    $p->update(['kode_inventaris' => $newKode]);
    echo "ID {$p->data_pc_id}: {$newKode} ({$p->nama_pc})\n";
    $seq++;
}

echo "SUCCESS: ALL PCs RENUMBERED FROM 001!\n";
