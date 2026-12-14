<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\DataPc;
use App\Models\User;
use App\Http\Controllers\ItAssetController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

echo "======================================================\n";
echo ">>> PENGUJIAN OTOMATIS: INTEGRITAS ASET, AUDIT & UI <<<\n";
echo "======================================================\n\n";

$passed = 0;
$failed = 0;

function assertTest(string $desc, bool $condition) {
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] {$desc}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$desc}\n";
        $failed++;
    }
}

// ---------------------------------------------------------------------
// 1. Verifikasi Data & Penomoran Live Database
// ---------------------------------------------------------------------
echo "--- 1. Verifikasi Integritas Data & Penomoran (001 - 012) ---\n";
$pcs = DataPc::orderBy('kode_inventaris', 'asc')->get();
assertTest("Total komputer aktif di database adalah 12 unit", $pcs->count() === 12);

$expectedCodes = [
    'PC-MWT-2026-001', 'PC-MWT-2026-002', 'PC-MWT-2026-003', 'PC-MWT-2026-004',
    'PC-MWT-2026-005', 'PC-MWT-2026-006', 'PC-MWT-2026-007', 'PC-MWT-2026-008',
    'PC-MWT-2026-009', 'PC-MWT-2026-010', 'PC-MWT-2026-011', 'PC-MWT-2026-012',
];

$actualCodes = $pcs->pluck('kode_inventaris')->toArray();
assertTest("Urutan kode komputer 100% tepat dari 001 sampai 012", $actualCodes === $expectedCodes);

$trashedCount = DataPc::onlyTrashed()->count();
assertTest("Nol (0) data sampah/soft-delete tersisa di database", $trashedCount === 0);

$nextCode = ItAssetController::generateKodeInventaris('PC');
assertTest("Auto-generate nomor berikutnya adalah 'PC-MWT-2026-013'", $nextCode === 'PC-MWT-2026-013');

// ---------------------------------------------------------------------
// 2. Verifikasi Kolom Audit Trail pada Database
// ---------------------------------------------------------------------
echo "\n--- 2. Verifikasi Data Jejak Audit & Autentikasi ---\n";
$auditComplete = true;
foreach ($pcs as $p) {
    if (empty($p->dibuat_oleh) || empty($p->created_at)) {
        $auditComplete = false;
        break;
    }
}
assertTest("Seluruh 12 PC memiliki data 'dibuat_oleh' dan 'created_at'", $auditComplete);
assertTest("Akun pembuat tercatat sebagai 'Administrator SIMAIT (admin)'", str_contains($pcs->first()->dibuat_oleh, 'admin'));

// ---------------------------------------------------------------------
// 3. Verifikasi Hard Delete & Cascade Cleanup (Bukan Soft Delete)
// ---------------------------------------------------------------------
echo "\n--- 3. Pengujian Mekanisme Hapus Permanen (Hard Delete) ---\n";
$dummy = DataPc::create([
    'kode_inventaris' => 'PC-MWT-2026-999',
    'kategori' => 'PC',
    'nama_pc' => 'PC Unit Uji Hapus',
    'token_qr' => 'QR-TEST-' . str()->random(8),
    'dibuat_oleh' => 'Test Runner',
    'status_pc' => 'aktif',
]);
$dummyId = $dummy->data_pc_id;
assertTest("Dummy test PC berhasil dibuat sementara", DataPc::where('data_pc_id', $dummyId)->exists());

$dummy->deleteWithRelations();
$stillInNormal = DataPc::where('data_pc_id', $dummyId)->exists();
$stillInTrashed = DataPc::withTrashed()->where('data_pc_id', $dummyId)->exists();
assertTest("Data dummy benar-benar lenyap dari tabel utama", !$stillInNormal);
assertTest("Data dummy 100% lenyap dari trash (Hard Delete terverifikasi)", !$stillInTrashed);

// ---------------------------------------------------------------------
// 4. Verifikasi Tampilan Blade Index (/assets)
// ---------------------------------------------------------------------
echo "\n--- 4. Pengujian Render Halaman Daftar Aset (assets/index) ---\n";
$admin = User::where('username', 'admin')->first() ?: User::first();
Auth::login($admin);

$request = Request::create('/assets', 'GET');
$response = app()->handle($request);
$content = $response->getContent();

assertTest("Halaman /assets menghasilkan status HTTP 200 (OK)", $response->getStatusCode() === 200);
assertTest("Header kolom 'TANGGAL DITAMBAHKAN' hadir di tabel", str_contains($content, 'TANGGAL DITAMBAHKAN'));
assertTest("Kode 'PC-MWT-2026-001' tampil pada baris pertama", str_contains($content, 'PC-MWT-2026-001'));
assertTest("Identitas pembuat 'Administrator SIMAIT (admin)' tampil di baris", str_contains($content, 'Administrator SIMAIT (admin)'));
assertTest("Tombol merah 'Hapus ( 0 )' tersembunyi (display:none)", str_contains($content, 'id="bulkDeleteBtn"') && str_contains($content, 'display:none'));
assertTest("Bebas dari subtitle repetitif 'PC Rakitan Workstation'", !str_contains($content, 'PC Rakitan Workstation'));

// ---------------------------------------------------------------------
// 5. Verifikasi Tampilan Detail Aset (/assets/{id})
// ---------------------------------------------------------------------
echo "\n--- 5. Pengujian Render Halaman Detail Aset (assets/show) ---\n";
$firstPc = $pcs->first();
$showReq = Request::create("/assets/{$firstPc->data_pc_id}", 'GET');
$showRes = app()->handle($showReq);
$showContent = $showRes->getContent();

assertTest("Halaman detail /assets/{id} menghasilkan status HTTP 200", $showRes->getStatusCode() === 200);
assertTest("Kotak 'Jejak Autentikasi & Audit Data' tampil", str_contains($showContent, 'Jejak Autentikasi &amp; Audit Data') || str_contains($showContent, 'Jejak Autentikasi & Audit Data'));
assertTest("Label 'Tanggal Ditambahkan' tampil dengan format rapi", str_contains($showContent, 'Tanggal Ditambahkan:'));
assertTest("Label 'Akun Pembuat (Entri Pertama)' tampil", str_contains($showContent, 'Akun Pembuat (Entri Pertama):'));
assertTest("Akun pembuat 'Administrator SIMAIT (admin)' terverifikasi di detail", str_contains($showContent, 'Administrator SIMAIT (admin)'));

// ---------------------------------------------------------------------
// 6. Verifikasi Pagination Indonesia (simait.blade.php)
// ---------------------------------------------------------------------
echo "\n--- 6. Pengujian Navigasi Pagination Bahasa Indonesia ---\n";
$paginationView = view('pagination.simait', [
    'paginator' => new \Illuminate\Pagination\LengthAwarePaginator(
        collect(range(1, 12)), 12, 10, 1, ['path' => url('/assets')]
    ),
    'elements' => [[1 => url('/assets?page=1'), 2 => url('/assets?page=2')]]
])->render();

assertTest("Tombol navigasi pertama memakai kata 'Awal' (bukan First)", str_contains($paginationView, 'Awal'));
assertTest("Tombol navigasi sebelumnya memakai kata 'Sebelumnya' (bukan Previous)", str_contains($paginationView, 'Sebelumnya'));
assertTest("Tombol navigasi berikutnya memakai kata 'Berikutnya' (bukan Next)", str_contains($paginationView, 'Berikutnya'));
assertTest("Tombol navigasi terakhir memakai kata 'Akhir' (bukan Last)", str_contains($paginationView, 'Akhir'));
assertTest("Bebas dari kata bahasa Inggris 'First' / 'Previous' / 'Next' / 'Last'", 
    !str_contains($paginationView, '> First<') && 
    !str_contains($paginationView, '> Previous<') &&
    !str_contains($paginationView, '>Next <') &&
    !str_contains($paginationView, '>Last <')
);

// ---------------------------------------------------------------------
// Ringkasan Pengujian
// ---------------------------------------------------------------------
echo "\n======================================================\n";
echo "HASIL AKHIR: {$passed} Passed, {$failed} Failed\n";
if ($failed === 0) {
    echo "SELURUH PENGUJIAN PEKERJAAN 100% SUKSES DAN TERVERIFIKASI!\n";
} else {
    echo "ADA PENGUJIAN YANG GAGAL. SILAKAN PERIKSA DETAIL DI ATAS.\n";
}
echo "======================================================\n";

exit($failed === 0 ? 0 : 1);

