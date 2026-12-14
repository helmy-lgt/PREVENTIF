<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$pcs = App\Models\DataPc::with('karyawan')->orderBy('kode_inventaris', 'asc')->get();
foreach ($pcs as $p) {
    $user = $p->karyawan?->nama_karyawan ?: ($p->nama_pengguna ?: $p->pic_pengguna);
    $dept = $p->departemen ?: ($p->karyawan?->departemen ?: '-');
    echo "{$p->kode_inventaris} | {$p->nama_pc} | {$user} | {$dept}\n";
}
