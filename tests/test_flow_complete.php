<?php

putenv('APP_ENV=testing');
putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE=:memory:');

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

\Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PenilaianKondisiController;
use App\Models\AkunPengguna;
use App\Models\DataDepartemen;
use App\Models\DataKaryawan;
use App\Models\DataKerusakan;
use App\Models\DataPc;
use App\Models\FormulirPreventif;
use App\Models\HasilChecksheet;
use App\Models\JadwalPreventif;
use App\Models\User;
use App\Models\ValidasiPreventif;
use App\Services\WeightedProductService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TestRunner
{
    private int $passed = 0;
    private int $failed = 0;
    private array $errors = [];

    public function assert(bool $condition, string $message): void
    {
        if ($condition) {
            $this->passed++;
            echo "  [PASS] {$message}\n";
        } else {
            $this->failed++;
            $this->errors[] = $message;
            echo "  [FAIL] {$message}\n";
        }
    }

    public function section(string $title): void
    {
        echo "\n======================================================\n";
        echo ">>> {$title}\n";
        echo "======================================================\n";
    }

    public function summary(): bool
    {
        echo "\n------------------------------------------------------\n";
        echo "TEST SUMMARY: {$this->passed} Passed, {$this->failed} Failed\n";
        if ($this->failed > 0) {
            echo "Failed Tests:\n";
            foreach ($this->errors as $err) {
                echo "  - {$err}\n";
            }
            return false;
        }
        echo "ALL TESTS PASSED WITH 100% SUCCESS!\n";
        echo "------------------------------------------------------\n";
        return true;
    }
}

$t = new TestRunner();

// Helper untuk set request aktif pada container
$setRequest = function(string $uri, array $params = []) use ($app) {
    $req = Request::create($uri, 'GET', $params);
    $app->instance('request', $req);
    return $req;
};

// ==========================================================
// 1. DATABASE & MIGRATION TEST
// ==========================================================
$t->section("1. Verifikasi Database & Migrasi (In-Memory SQLite)");
Artisan::call('migrate:fresh');
$t->assert(
    DB::getSchemaBuilder()->hasTable('data_pc') && 
    DB::getSchemaBuilder()->hasColumn('data_pc', 'perlu_peremajaan'),
    "Tabel data_pc tersedia dan memiliki kolom 'perlu_peremajaan'"
);
$t->assert(DB::getSchemaBuilder()->hasTable('jadwal_preventif'), "Tabel jadwal_preventif tersedia");
$t->assert(DB::getSchemaBuilder()->hasTable('data_kerusakan'), "Tabel data_kerusakan tersedia");
$t->assert(DB::getSchemaBuilder()->hasTable('validasi_preventif'), "Tabel validasi_preventif tersedia");

// Setup user auth
$user = User::create([
    'name' => 'Admin Test',
    'email' => 'admin@test.com',
    'username' => 'admin',
    'password' => 'password',
    'role' => 'administrator',
]);
$akunPengguna = AkunPengguna::create([
    'nama_lengkap' => 'Admin Test',
    'nama_pengguna' => 'admin',
    'surel' => 'admin@test.com',
    'kata_sandi' => Hash::make('password'),
    'peran' => 'administrator',
    'status_akun' => 'aktif',
]);
Auth::login($user);
$t->assert(Auth::check() && Auth::id() === $user->id, "Autentikasi admin user berhasil diset");

// ==========================================================
// 2. DASBOR DENGAN DATA KOSONG (BASELINE 0 RECORDS)
// ==========================================================
$t->section("2. Pengujian Dasbor dengan Data Kosong (0 Unit)");
$setRequest('/dashboard');
$dashController = new DashboardController();
$dashView = $dashController();
$dashHtml = $dashView->render();

$t->assert(str_contains($dashHtml, 'Total PC'), "Dasbor menampilkan kartu 'Total PC'");
$t->assert(str_contains($dashHtml, 'PC Prima (Kondisi)'), "Dasbor menampilkan kartu 'PC Prima (Kondisi)'");
$t->assert(str_contains($dashHtml, 'SLA Penyelesaian'), "Dasbor menampilkan kartu 'SLA Penyelesaian'");
$t->assert(str_contains($dashHtml, 'Butuh Peremajaan'), "Dasbor menampilkan kartu 'Butuh Peremajaan'");
$t->assert(str_contains($dashHtml, 'kategori=kritis'), "Link kartu 'Butuh Peremajaan' mengarah ke penilaian-kondisi?kategori=kritis");
$t->assert(str_contains($dashHtml, 'kategori=prima'), "Link kartu 'PC Prima' mengarah ke penilaian-kondisi?kategori=prima");
$t->assert(str_contains($dashHtml, 'Semua unit layak pakai') || str_contains($dashHtml, 'Belum ada unit dievaluasi'), "Catatan kartu aman saat data kosong");

// ==========================================================
// 3. HALAMAN PENILAIAN DENGAN DATA KOSONG
// ==========================================================
$t->section("3. Pengujian Halaman Penilaian Kondisi dengan Data Kosong");
$penilaianController = new PenilaianKondisiController();
$wpService = app(WeightedProductService::class);

// GET /penilaian-kondisi
$reqAllEmpty = $setRequest('/penilaian-kondisi');
$viewAll = $penilaianController->index($reqAllEmpty, $wpService)->render();

$t->assert(!str_contains($viewAll, '&amp;amp;'), "Bebas dari double-escaping '&amp;amp;'");
$t->assert(str_contains($viewAll, 'Penilaian Kondisi PC &amp; Kelayakan Aset'), "Judul halaman HTML ter-escape rapi: 'Penilaian Kondisi PC & Kelayakan Aset'");
$t->assert(str_contains($viewAll, 'Belum Ada Komputer Aktif untuk Dinilai'), "Empty state saat 0 data komputer: 'Belum Ada Komputer Aktif untuk Dinilai'");

// GET /penilaian-kondisi?kategori=kritis saat 0 data kritis
$reqKritisEmpty = $setRequest('/penilaian-kondisi', ['kategori' => 'kritis']);
$viewKritisEmpty = $penilaianController->index($reqKritisEmpty, $wpService)->render();
$t->assert(str_contains($viewKritisEmpty, 'Tidak Ada PC yang Butuh Peremajaan'), "Empty state kategori kritis memberi pesan melegakan: 'Tidak Ada PC yang Butuh Peremajaan'");
$t->assert(str_contains($viewKritisEmpty, 'border-color:#dc2626'), "Kartu 'Butuh Peremajaan' memiliki highlight border aktif saat difilter");

// ==========================================================
// 4. SEED DATA KOMPUTER MULTI-KONDISI & SPK WEIGHTED PRODUCT
// ==========================================================
$t->section("4. Pengujian Algoritma Weighted Product (ISO 55001:2024)");

$deptIT = DataDepartemen::create([
    'kode_departemen' => 'D-IT',
    'nama_departemen' => 'Teknologi Informasi',
    'status_departemen' => 'aktif',
]);
$deptHR = DataDepartemen::create([
    'kode_departemen' => 'D-HR',
    'nama_departemen' => 'Human Resources',
    'status_departemen' => 'aktif',
]);

$pic1 = DataKaryawan::create([
    'nomor_induk_karyawan' => 'K001',
    'nama_karyawan' => 'Budi Santoso',
    'data_departemen_id' => $deptIT->data_departemen_id,
    'departemen' => 'Teknologi Informasi',
    'status_karyawan' => 'aktif',
]);
$pic2 = DataKaryawan::create([
    'nomor_induk_karyawan' => 'K002',
    'nama_karyawan' => 'Siti Rahma',
    'data_departemen_id' => $deptHR->data_departemen_id,
    'departemen' => 'Human Resources',
    'status_karyawan' => 'aktif',
]);

// PC 1: Baru 6 bulan, 0 trouble, checksheet preventif normal -> Kondisi Prima
$pcPrima = DataPc::create([
    'kode_inventaris' => 'PC-001',
    'nama_pc' => 'PC Admin IT',
    'departemen' => 'Teknologi Informasi',
    'status_pc' => 'aktif',
    'tanggal_perolehan' => now()->subMonths(6)->toDateString(),
    'karyawan_penanggung_jawab_id' => $pic1->data_karyawan_id,
    'token_qr' => 'QR-PC-TEST001',
    'perlu_peremajaan' => false,
]);

// PC 2: Usia 2.5 tahun, 1 trouble minor -> Kondisi Baik
$pcBaik = DataPc::create([
    'kode_inventaris' => 'PC-002',
    'nama_pc' => 'PC HRD Staff',
    'departemen' => 'Human Resources',
    'status_pc' => 'aktif',
    'tanggal_perolehan' => now()->subYears(2)->subMonths(6)->toDateString(),
    'karyawan_penanggung_jawab_id' => $pic2->data_karyawan_id,
    'token_qr' => 'QR-PC-TEST002',
    'perlu_peremajaan' => false,
]);
DataKerusakan::create([
    'nomor_laporan' => 'LAP-001',
    'data_pc_id' => $pcBaik->data_pc_id,
    'pelapor_karyawan_id' => $pic2->data_karyawan_id,
    'status_kerusakan' => 'selesai',
    'kategori_kerusakan' => 'software',
    'judul_kerusakan' => 'OS Error',
    'deskripsi_kerusakan' => 'Sistem operasi perlu install ulang',
    'biaya_perbaikan' => 150000,
    'tanggal_lapor' => now()->subMonths(3)->toDateString(),
]);

// PC 3: Usia 6 tahun, 6 kali kerusakan, total biaya 3.0 Juta -> KRITIS / BUTUH PEREMAJAAN
$pcKritis = DataPc::create([
    'kode_inventaris' => 'PC-003',
    'nama_pc' => 'PC Gudang Lama',
    'departemen' => 'Teknologi Informasi',
    'status_pc' => 'aktif',
    'tanggal_perolehan' => now()->subYears(6)->toDateString(),
    'karyawan_penanggung_jawab_id' => $pic1->data_karyawan_id,
    'token_qr' => 'QR-PC-TEST003',
    'perlu_peremajaan' => false,
]);
for ($i = 1; $i <= 6; $i++) {
    DataKerusakan::create([
        'nomor_laporan' => "LAP-00{$i}-PC3",
        'data_pc_id' => $pcKritis->data_pc_id,
        'pelapor_karyawan_id' => $pic1->data_karyawan_id,
        'status_kerusakan' => 'selesai',
        'kategori_kerusakan' => 'hardware',
        'judul_kerusakan' => "Kerusakan Harddisk & Power Supply ke-{$i}",
        'deskripsi_kerusakan' => "Komponen hardware rusak dan diganti ke-{$i}",
        'biaya_perbaikan' => 500000,
        'tanggal_lapor' => now()->subMonths($i)->toDateString(),
    ]);
}

$evalAll = $wpService->evaluateAll();
$summary = $evalAll['summary'];
$items = $evalAll['items'];

$t->assert($summary['total'] === 3, "Total komputer dinilai adalah 3 unit");
$t->assert($summary['prima'] >= 1, "Terdapat unit dengan status Prima (PC-001)");
$t->assert($summary['kritis'] >= 1, "Terdapat unit dengan status Kritis / Butuh Peremajaan (PC-003)");

// Verifikasi Vektor S dan V
$topRank = $items->first();
$bottomRank = $items->last();
$t->assert($topRank['kode_inventaris'] === 'PC-001', "Peringkat #1 teratas adalah PC-001 (Kondisi Prima, Skor {$topRank['health_score']}%)");
$t->assert($bottomRank['kode_inventaris'] === 'PC-003', "Peringkat terbawah adalah PC-003 (Kondisi Kritis, Skor {$bottomRank['health_score']}%)");
$t->assert($bottomRank['perlu_peremajaan'] === true, "PC-003 secara otomatis teridentifikasi perlu_peremajaan = true");

$sumVectorV = round($items->sum('vector_v'), 2);
$t->assert($sumVectorV >= 0.98 && $sumVectorV <= 1.02, "Jumlah total nilai Vektor V mendekati 1.0 (Hasil: {$sumVectorV})");

// ==========================================================
// 5. PENGUJIAN DASBOR SETELAH ADA DATA PC
// ==========================================================
$t->section("5. Pengujian Dasbor dengan Data Realtime");
$setRequest('/dashboard');
$dashViewSeeded = $dashController();
$dashHtmlSeeded = $dashViewSeeded->render();

$t->assert(str_contains($dashHtmlSeeded, 'PC Prima (Kondisi)'), "Kartu PC Prima hadir di dasbor");
$t->assert(str_contains($dashHtmlSeeded, 'Butuh Peremajaan'), "Kartu Butuh Peremajaan hadir di dasbor");
$t->assert(str_contains($dashHtmlSeeded, 'Prioritas penggantian'), "Catatan 'Prioritas penggantian' muncul pada kartu Butuh Peremajaan karena kritis > 0");

// ==========================================================
// 6. PENGUJIAN FILTER INTERAKTIF HALAMAN PENILAIAN
// ==========================================================
$t->section("6. Pengujian Filter Tab & Pencarian Penilaian");

// 6.1 Semua Unit
$reqAll = $setRequest('/penilaian-kondisi');
$respAll = $penilaianController->index($reqAll, $wpService)->render();
$t->assert(str_contains($respAll, 'PC-001') && str_contains($respAll, 'PC-002') && str_contains($respAll, 'PC-003'), "Filter 'Semua': 3 unit tampil lengkap di tabel");

// 6.2 Filter Kategori Kritis (Butuh Peremajaan)
$reqKritis = $setRequest('/penilaian-kondisi', ['kategori' => 'kritis']);
$respKritis = $penilaianController->index($reqKritis, $wpService)->render();
$t->assert(str_contains($respKritis, 'PC-003'), "Filter 'kritis': PC-003 (PC Gudang Lama) tampil");
$t->assert(!str_contains($respKritis, 'PC-001'), "Filter 'kritis': PC-001 (Prima) disaring keluar");
$t->assert(str_contains($respKritis, 'border-color:#dc2626'), "Kartu 'Butuh Peremajaan' aktif terhighlight merah");

// 6.3 Filter Kategori Prima
$reqPrima = $setRequest('/penilaian-kondisi', ['kategori' => 'prima']);
$respPrima = $penilaianController->index($reqPrima, $wpService)->render();
$t->assert(str_contains($respPrima, 'PC-001'), "Filter 'prima': PC-001 tampil");
$t->assert(!str_contains($respPrima, 'PC-003'), "Filter 'prima': PC-003 disaring keluar");
$t->assert(str_contains($respPrima, 'border-color:#10b981'), "Kartu 'Kondisi Prima' aktif terhighlight hijau");

// 6.4 Filter Pencarian (Query q)
$reqSearch = $setRequest('/penilaian-kondisi', ['q' => 'Gudang']);
$respSearch = $penilaianController->index($reqSearch, $wpService)->render();
$t->assert(str_contains($respSearch, 'PC Gudang Lama'), "Pencarian 'Gudang' menampilkan PC Gudang Lama");
$t->assert(!str_contains($respSearch, 'PC Admin IT'), "Pencarian 'Gudang' menyaring keluar PC Admin IT");

// 6.5 Filter Departemen
$reqDept = $setRequest('/penilaian-kondisi', ['departemen' => 'Human Resources']);
$respDept = $penilaianController->index($reqDept, $wpService)->render();
$t->assert(str_contains($respDept, 'PC-002'), "Filter Departemen 'Human Resources' menampilkan PC-002");
$t->assert(!str_contains($respDept, 'PC-001'), "Filter Departemen 'Human Resources' menyaring keluar PC-001");

// ==========================================================
// 7. PENGUJIAN SINKRONISASI STATUS PEREMAJAAN (SYNC ACTION)
// ==========================================================
$t->section("7. Pengujian Sinkronisasi Status Peremajaan ke Database");
$t->assert($pcKritis->fresh()->perlu_peremajaan === false, "Sebelum sinkronisasi: perlu_peremajaan PC-003 masih false");

$syncResponse = $penilaianController->syncPeremajaan($wpService);
$t->assert($syncResponse->isRedirect(route('penilaian.index')), "Sinkronisasi redirect kembali ke penilaian.index");

$t->assert($pcKritis->fresh()->perlu_peremajaan === true, "Setelah sinkronisasi: perlu_peremajaan PC-003 sukses diupdate menjadi TRUE (1)");
$t->assert($pcPrima->fresh()->perlu_peremajaan === false, "Setelah sinkronisasi: perlu_peremajaan PC-001 tetap FALSE (0)");

// ==========================================================
// 8. PENGUJIAN HALAMAN RINCIAN ANALISIS (SHOW DETAIL)
// ==========================================================
$t->section("8. Pengujian Halaman Rincian Analisis (penilaian.show)");
$setRequest('/penilaian-kondisi/' . $pcKritis->data_pc_id);
$showView = $penilaianController->show($pcKritis, $wpService)->render();

$t->assert(str_contains($showView, 'Analisis Kondisi PC: PC Gudang Lama'), "Judul rincian sesuai nama PC");
$t->assert(str_contains($showView, 'Nilai Preferensi Vektor V & Indeks'), "Bebas typo '&amp;' pada 'Nilai Preferensi Vektor V & Indeks'");
$t->assert(str_contains($showView, '1. Performance (Kinerja)'), "Pilar 1 (Performance) tampil");
$t->assert(str_contains($showView, '2. Keandalan Bebas Trouble'), "Pilar 2 (Keandalan Bebas Trouble) tampil");
$t->assert(str_contains($showView, '3. Bebas Waktu Terhenti'), "Pilar 3 (Bebas Waktu Terhenti) tampil");
$t->assert(str_contains($showView, '4. Kebugaran Siklus Usia'), "Pilar 4 (Kebugaran Siklus Usia) tampil");

// ==========================================================
// 9. PENGUJIAN EXPORT EXCEL
// ==========================================================
$t->section("9. Pengujian Fitur Export Excel");
try {
    $exportResponse = $penilaianController->exportExcel($wpService);
    $t->assert($exportResponse->getStatusCode() === 200, "Export Excel menghasilkan HTTP 200");
    $headers = $exportResponse->headers->all();
    $t->assert(
        isset($headers['content-disposition']) && str_contains($headers['content-disposition'][0], '.xlsx'),
        "Export Excel menghasilkan file binary berekstensi .xlsx"
    );
} catch (\Throwable $e) {
    $t->assert(false, "Export Excel gagal dengan exception: " . $e->getMessage());
}

// ==========================================================
// HASIL AKHIR
// ==========================================================
$success = $t->summary();
exit($success ? 0 : 1);
