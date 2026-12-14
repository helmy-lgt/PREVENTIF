<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "======================================================\n";
echo ">>> Menghitung Data Preventif Sebelum Dihapus\n";
echo "======================================================\n";

$tables = [
    'foto_pemeriksaan',
    'hasil_checksheet',
    'riwayat_pemindaian_qr',
    'validasi_preventif',
    'formulir_preventif',
    'konfirmasi_karyawan',
    'riwayat_status_preventif',
    'riwayat_penjadwalan',
    'jadwal_preventif',
];

foreach ($tables as $t) {
    if (Schema::hasTable($t)) {
        $count = DB::table($t)->count();
        echo "  - {$t}: {$count} data\n";
    }
}

echo "\n======================================================\n";
echo ">>> Mengosongkan Data Preventif (Reset dari Awal)\n";
echo "======================================================\n";

DB::statement('SET FOREIGN_KEY_CHECKS=0;');

foreach ($tables as $t) {
    if (Schema::hasTable($t)) {
        DB::table($t)->truncate();
        echo "  [BERSIH] Tabel '{$t}' berhasil di-truncate (kosong).\n";
    }
}

DB::statement('SET FOREIGN_KEY_CHECKS=1;');

echo "\n======================================================\n";
echo ">>> Verifikasi Status Setelah Penghapusan\n";
echo "======================================================\n";

$allEmpty = true;
foreach ($tables as $t) {
    if (Schema::hasTable($t)) {
        $count = DB::table($t)->count();
        echo "  - {$t}: {$count} data\n";
        if ($count > 0) $allEmpty = false;
    }
}

if ($allEmpty) {
    echo "\n[SUKSES] Seluruh data pemeliharaan preventif, checksheet, validasi QR, dan jadwal berhasil dibersihkan total!\n";
    echo "Master Komputer (Data PC), Karyawan, Departemen, dan Akun Pengguna tetap utuh 100%.\n";
    echo "Sistem siap digunakan untuk testing alur preventif dari awal.\n";
} else {
    echo "\n[PERINGATAN] Masih ada tabel yang belum kosong!\n";
}

