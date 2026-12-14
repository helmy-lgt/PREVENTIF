<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$cols = Illuminate\Support\Facades\Schema::getColumnListing('data_pc');
echo "Columns: " . implode(', ', $cols) . "\n\n";

$pcs = App\Models\DataPc::limit(3)->get(['data_pc_id', 'kode_inventaris', 'created_at', 'updated_at']);
foreach ($pcs as $p) {
    echo "ID: {$p->data_pc_id} | Kode: {$p->kode_inventaris} | Created: {$p->created_at}\n";
}

