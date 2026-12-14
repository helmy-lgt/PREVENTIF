<?php

putenv('APP_ENV=testing');
putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE=:memory:');

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

\Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());

use App\Http\Controllers\KaryawanController;
use App\Models\AkunPengguna;
use App\Models\DataDepartemen;
use App\Models\DataKaryawan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;

echo "======================================================\n";
echo ">>> Pengujian Filter Departemen, Relasi & Auto-Sync\n";
echo "======================================================\n";

Artisan::call('migrate:fresh', ['--force' => true]);

$user = \App\Models\User::create([
    'name' => 'Admin Test',
    'email' => 'admin.test@mwt.co.id',
    'username' => 'admin_test',
    'password' => 'password',
    'role' => 'administrator',
]);
Auth::login($user);

$passCount = 0;
$failCount = 0;

function assertCondition(bool $condition, string $desc) {
    global $passCount, $failCount;
    if ($condition) {
        echo "  [PASS] {$desc}\n";
        $passCount++;
    } else {
        echo "  [FAIL] {$desc}\n";
        $failCount++;
    }
}

// 1. Seed Master Departemen
$ppic = DataDepartemen::create([
    'kode_departemen' => 'PPIC',
    'nama_departemen' => 'PRODUCTION PLANNING AND INVENTORY CONTROL',
    'lokasi_gedung' => 'Kantor Pusat Lt. 1',
    'status_departemen' => 'aktif',
]);

$eng = DataDepartemen::create([
    'kode_departemen' => 'ENG',
    'nama_departemen' => 'ENGINEERING',
    'lokasi_gedung' => 'Kantor Pusat Lt. 2',
    'status_departemen' => 'aktif',
]);

$prod = DataDepartemen::create([
    'kode_departemen' => 'PROD',
    'nama_departemen' => 'PRODUKSI',
    'lokasi_gedung' => 'Plant 1',
    'keterangan' => 'STAMPING, WELDING, MACHINING, PACKING',
    'status_departemen' => 'aktif',
]);

assertCondition($ppic->exists && $eng->exists && $prod->exists, "Master departemen PPIC, ENG, dan PROD berhasil dibuat");

// 2. Seed Data Karyawan (dengan format eksisting: departemen='PPIC' tapi data_departemen_id=null, dan STAMPING/WELDING)
$ade = DataKaryawan::create([
    'nomor_induk_karyawan' => '230501.1404.PPIC',
    'nama_karyawan' => 'ADE',
    'departemen' => 'PPIC',
    'data_departemen_id' => null,
    'jabatan' => 'Staff',
    'tanggal_masuk' => '2023-05-01',
    'lokasi_kerja' => 'Kantor Pusat',
    'status_karyawan' => 'aktif',
]);

$aldi = DataKaryawan::create([
    'nomor_induk_karyawan' => '230501.1606.PPIC',
    'nama_karyawan' => 'ALDI (FG)',
    'departemen' => 'PPIC',
    'data_departemen_id' => null,
    'jabatan' => 'Staff',
    'tanggal_masuk' => '2023-05-01',
    'lokasi_kerja' => 'Kantor Pusat',
    'status_karyawan' => 'aktif',
]);

$agung = DataKaryawan::create([
    'nomor_induk_karyawan' => '230501.1711.ENG',
    'nama_karyawan' => 'AGUNG',
    'departemen' => 'ENG',
    'data_departemen_id' => null,
    'jabatan' => 'Staff',
    'tanggal_masuk' => '2023-05-01',
    'lokasi_kerja' => 'Kantor Pusat',
    'status_karyawan' => 'aktif',
]);

$bangun = DataKaryawan::create([
    'nomor_induk_karyawan' => '230501.2101.STAM',
    'nama_karyawan' => 'BANGUN',
    'departemen' => 'STAMPING',
    'sub_departemen' => null,
    'data_departemen_id' => null,
    'jabatan' => 'Staff',
    'tanggal_masuk' => '2023-05-01',
    'lokasi_kerja' => 'Kantor Pusat',
    'status_karyawan' => 'aktif',
]);

$winda = DataKaryawan::create([
    'nomor_induk_karyawan' => '230501.3903.STAM',
    'nama_karyawan' => 'WINDA',
    'departemen' => 'STAMPING',
    'sub_departemen' => null,
    'data_departemen_id' => null,
    'jabatan' => 'Staff',
    'tanggal_masuk' => '2023-05-01',
    'lokasi_kerja' => 'Kantor Pusat',
    'status_karyawan' => 'aktif',
]);

assertCondition(DataKaryawan::count() === 5, "5 karyawan awal berhasil disiapkan (termasuk BANGUN & WINDA dari STAMPING)");

// 3. Jalankan syncMissingDepartemenIds
KaryawanController::syncMissingDepartemenIds();

$ade->refresh();
$aldi->refresh();
$agung->refresh();
$bangun->refresh();
$winda->refresh();

assertCondition($ade->data_departemen_id === $ppic->data_departemen_id, "ADE otomatis terhubung ke data_departemen_id PPIC ({$ppic->data_departemen_id})");
assertCondition($aldi->data_departemen_id === $ppic->data_departemen_id, "ALDI otomatis terhubung ke data_departemen_id PPIC ({$ppic->data_departemen_id})");
assertCondition($agung->data_departemen_id === $eng->data_departemen_id, "AGUNG otomatis terhubung ke data_departemen_id ENG ({$eng->data_departemen_id})");

assertCondition($bangun->departemen === 'PROD', "BANGUN: departemen otomatis ternormalisasi ke 'PROD' (bukan lagi STAMPING)");
assertCondition($bangun->data_departemen_id === $prod->data_departemen_id, "BANGUN: terhubung ke data_departemen_id PROD ({$prod->data_departemen_id})");
assertCondition($bangun->sub_departemen === 'STAMPING', "BANGUN: sub_departemen otomatis tersimpan sebagai 'STAMPING'");

assertCondition($winda->departemen === 'PROD', "WINDA: departemen otomatis ternormalisasi ke 'PROD'");
assertCondition($winda->sub_departemen === 'STAMPING', "WINDA: sub_departemen otomatis tersimpan sebagai 'STAMPING'");

// 4. Test Filter dengan Kode Singkat ('PPIC')
$ctrl = new KaryawanController();
$reqKode = Request::create('/karyawan', 'GET', ['departemen' => 'PPIC']);
$viewKode = $ctrl->index($reqKode);
$resKode = $viewKode->getData()['karyawans'];

assertCondition($resKode->total() === 2, "Filter dengan KODE 'PPIC' mengembalikan tepat 2 karyawan (Hasil: {$resKode->total()})");
$namaKode = $resKode->pluck('nama_karyawan')->all();
assertCondition(in_array('ADE', $namaKode) && in_array('ALDI (FG)', $namaKode), "Hasil filter kode memuat ADE dan ALDI (FG)");
assertCondition(!in_array('AGUNG', $namaKode), "Hasil filter kode menyaring keluar AGUNG (ENG)");

// 5. Test Filter dengan Nama Lengkap ('PRODUCTION PLANNING AND INVENTORY CONTROL')
$reqNama = Request::create('/karyawan', 'GET', ['departemen' => 'PRODUCTION PLANNING AND INVENTORY CONTROL']);
$viewNama = $ctrl->index($reqNama);
$resNama = $viewNama->getData()['karyawans'];

assertCondition($resNama->total() === 2, "Filter dengan NAMA LENGKAP mengembalikan tepat 2 karyawan (Hasil: {$resNama->total()})");
$namaLengkap = $resNama->pluck('nama_karyawan')->all();
assertCondition(in_array('ADE', $namaLengkap) && in_array('ALDI (FG)', $namaLengkap), "Hasil filter nama lengkap memuat ADE dan ALDI (FG)");
assertCondition($resNama->total() === $resKode->total(), "Jumlah hasil filter kode 'PPIC' SAMA PERSIS dengan filter nama lengkap!");

// 6. Test Filter Departemen ENG
$reqEng = Request::create('/karyawan', 'GET', ['departemen' => 'ENG']);
$resEng = $ctrl->index($reqEng)->getData()['karyawans'];
assertCondition($resEng->total() === 1, "Filter dengan 'ENG' mengembalikan 1 karyawan");
assertCondition($resEng->first()->nama_karyawan === 'AGUNG', "Karyawan yang dikembalikan adalah AGUNG");

// 7. Test Dropdown Options
$options = $viewKode->getData()['departemenList'];
assertCondition(count($options) >= 2, "Dropdown departemen terisi opsi terstruktur (" . count($options) . " opsi)");
$foundPpic = false;
foreach ($options as $opt) {
    if ($opt['kode'] === 'PPIC') {
        $foundPpic = true;
        assertCondition($opt['label'] === 'PPIC', "Label dropdown PPIC: {$opt['label']}");
    }
}
assertCondition($foundPpic, "Opsi PPIC tersedia dalam dropdown filter");

// 8. Test Store Karyawan Baru dengan Kode Departemen
$storeReq = Request::create('/karyawan', 'POST', [
    'nama_karyawan' => 'BUDI SANTOSO',
    'departemen' => 'PPIC',
    'data_departemen_id' => $ppic->data_departemen_id,
    'jabatan' => 'Staff',
    'tanggal_masuk' => '2024-01-15',
    'status_karyawan' => 'aktif',
]);
$ctrl->store($storeReq);

$budi = DataKaryawan::where('nama_karyawan', 'BUDI SANTOSO')->first();
assertCondition($budi !== null, "Karyawan baru BUDI SANTOSO berhasil ditambahkan");
assertCondition($budi?->data_departemen_id === $ppic->data_departemen_id, "BUDI SANTOSO otomatis terhubung ke data_departemen_id PPIC");
assertCondition($budi?->departemen === 'PPIC', "Departemen BUDI SANTOSO tersimpan sebagai kode 'PPIC'");
assertCondition(str_ends_with($budi?->nomor_induk_karyawan ?? '', '.PPIC'), "NIK otomatis ter-generate dengan akhiran kode .PPIC ({$budi?->nomor_induk_karyawan})");

// 9. Test Filter Departemen PROD (Menampilkan seluruh bagian Produksi termasuk STAMPING)
$reqProd = Request::create('/karyawan', 'GET', ['departemen' => 'PROD']);
$resProd = $ctrl->index($reqProd)->getData()['karyawans'];
assertCondition($resProd->total() === 2, "Filter dengan 'PROD' mengembalikan 2 karyawan Produksi (BANGUN & WINDA)");
$namaProd = $resProd->pluck('nama_karyawan')->all();
assertCondition(in_array('BANGUN', $namaProd) && in_array('WINDA', $namaProd), "Karyawan STAMPING (BANGUN & WINDA) masuk ke bawah departemen PROD");

// 10. Verifikasi Opsi Filter: STAMPING tidak muncul sebagai departemen tersendiri
$prodOptions = $ctrl->index($reqProd)->getData()['departemenList'];
$deptCodes = array_column($prodOptions, 'kode');
assertCondition(in_array('PROD', $deptCodes), "PROD muncul di daftar departemen");
assertCondition(!in_array('STAMPING', $deptCodes), "STAMPING TIDAK muncul sebagai departemen independen di filter dropdown");

// 11. Verifikasi Tampilan Kolom: Kolom Kontak diganti menjadi Sub Dept
$app->instance('request', $reqProd);
$html = $ctrl->index($reqProd)->render();
assertCondition(str_contains($html, 'Sub Dept'), "Tabel karyawan memuat kolom 'Sub Dept'");
assertCondition(!str_contains($html, '<th>Kontak</th>'), "Tabel karyawan TIDAK lagi memuat '<th>Kontak</th>'");
assertCondition(str_contains($html, 'STAMPING'), "Tabel menampilkan badge Sub Dept 'STAMPING' untuk karyawan terkait");

echo "\n------------------------------------------------------\n";
echo "HASIL AKHIR: {$passCount} Passed, {$failCount} Failed\n";
echo "------------------------------------------------------\n";

if ($failCount > 0) {
    exit(1);
}
