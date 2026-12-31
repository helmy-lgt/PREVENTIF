<?php

namespace Tests\Feature;

use App\Models\DaftarChecksheet;
use App\Models\DataDepartemen;
use App\Models\DataKaryawan;
use App\Models\DataKerusakan;
use App\Models\DataPc;
use App\Models\FormulirPreventif;
use App\Models\JadwalPreventif;
use App\Models\KonfirmasiKaryawan;
use App\Models\User;
use App\Models\ValidasiPreventif;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_protected_routes_including_assets(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('Masuk ke SIMAIT');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/assets')->assertRedirect('/login');
        $this->get('/preventive/jadwal')->assertRedirect('/login');
        $this->get('/validasi/validasi-karyawan')->assertRedirect('/login');
        $this->get('/pengaturan')->assertRedirect('/login');
        $this->get('/karyawan')->assertRedirect('/login');
        $this->get('/departemen')->assertRedirect('/login');
    }

    public function test_full_preventive_maintenance_and_qr_validation_workflow(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();

        // 1. Login & buka Dashboard
        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Selamat datang di SIMAIT')
            ->assertSee('Trouble PC')
            ->assertSee('Trouble PC &amp; Kerusakan', false);

        // 2. Tambah Data PC baru beserta PIC baru & jadwal otomatis
        $this->actingAs($admin)
            ->post(route('assets.store'), [
                'nama_pc' => 'PC Gudang Logistik 01',
                'merek' => 'Asus',
                'model' => 'ExpertCenter D5',
                'sistem_operasi' => 'Windows 11 Pro',
                'prosesor' => 'Intel Core i5-12400',
                'ram' => '16 GB',
                'penyimpanan' => 'SSD 512 GB',
                'pic_nama_baru' => 'Bambang Wijaya',
                'pic_nik_baru' => 'MWT-LOG-099',
                'departemen' => 'Logistik',
                'lokasi_perangkat' => 'Gudang Utama',
                'status_pc' => 'aktif',
                'tanggal_rencana_preventif' => now()->addDays(3)->toDateString(),
            ])
            ->assertRedirect(route('assets.index'));

        $pc = DataPc::where('nama_pc', 'PC Gudang Logistik 01')->firstOrFail();
        $jadwal = JadwalPreventif::where('data_pc_id', $pc->data_pc_id)->firstOrFail();
        $konfirmasi = KonfirmasiKaryawan::where('jadwal_preventif_id', $jadwal->jadwal_preventif_id)->firstOrFail();

        // 3. Halaman Detail PC & semua halaman modul dapat diakses
        $this->actingAs($admin)->get(route('assets.show', $pc))->assertStatus(200);
        $this->actingAs($admin)->get(route('preventive.page', ['page' => 'jadwal']))->assertStatus(200);
        $this->actingAs($admin)->get(route('preventive.page', ['page' => 'konfirmasi']))->assertStatus(200);
        $this->actingAs($admin)->get(route('preventive.page', ['page' => 'checklist']))->assertStatus(200);
        $this->actingAs($admin)->get(route('preventive.page', ['page' => 'reschedule']))->assertStatus(200);
        $this->actingAs($admin)->get(route('validation.page', ['page' => 'validasi-karyawan']))->assertStatus(200);
        $this->actingAs($admin)->get(route('validation.page', ['page' => 'validasi-ketua']))->assertStatus(200);
        $this->actingAs($admin)->get(route('validation.page', ['page' => 'pemindaian-qr']))->assertStatus(200);
        $this->actingAs($admin)->get(route('settings'))->assertStatus(200);
        $this->actingAs($admin)->get(route('karyawan.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('karyawan.create'))->assertStatus(200);
        $this->actingAs($admin)->get(route('assets.create'))->assertStatus(200);
        $this->actingAs($admin)->get(route('assets.edit', $pc))->assertStatus(200);
        $this->actingAs($admin)->get(route('karyawan.show', $pc->karyawan_penanggung_jawab_id))->assertStatus(200);
        $this->actingAs($admin)->get(route('karyawan.edit', $pc->karyawan_penanggung_jawab_id))->assertStatus(200);
        $this->get(route('qr.verifikasi', $konfirmasi->token_qr))->assertStatus(200);

        // 4. Konfirmasi Karyawan (Tersedia)
        $this->actingAs($admin)
            ->post(route('preventive.konfirmasi.proses', $konfirmasi), [
                'token_qr' => $konfirmasi->token_qr,
                'status_konfirmasi' => 'tersedia',
            ])
            ->assertRedirect();

        $this->assertEquals('siap_diperiksa', $jadwal->fresh()->status_jadwal);

        // 5. Buka & Isi Checksheet Pemeriksaan
        $this->actingAs($admin)
            ->get(route('preventive.checklist.edit', $jadwal))
            ->assertStatus(200);

        $hasilPayload = [];
        foreach (DaftarChecksheet::all() as $item) {
            $hasilPayload[$item->daftar_checksheet_id] = [
                'kondisi_sebelum' => 'baik',
                'kondisi_sesudah' => 'baik',
                'catatan' => 'Dicek & dibersihkan',
            ];
        }

        $this->actingAs($admin)
            ->post(route('preventive.checklist.store', $jadwal), [
                'tanggal_preventif' => today()->toDateString(),
                'nama_karyawan' => 'Bambang Wijaya',
                'departemen' => 'Logistik',
                'jenis_pc_laptop' => 1,
                'tindakan_pembersihan_perangkat' => 1,
                'kondisi_setelah_preventif' => 'berfungsi_normal',
                'kesimpulan' => 'Perangkat berfungsi normal.',
                'aksi' => 'ajukan_validasi',
                'hasil' => $hasilPayload,
            ])
            ->assertRedirect(route('preventive.page', ['page' => 'checklist']));

        $formulir = FormulirPreventif::where('jadwal_preventif_id', $jadwal->jadwal_preventif_id)->firstOrFail();
        $valKaryawan = ValidasiPreventif::where('formulir_preventif_id', $formulir->formulir_preventif_id)
            ->where('jenis_validasi', 'karyawan')
            ->firstOrFail();
        $valKetua = ValidasiPreventif::where('formulir_preventif_id', $formulir->formulir_preventif_id)
            ->where('jenis_validasi', 'ketua_it')
            ->firstOrFail();

        // 6. Validasi QR Karyawan
        $this->post(route('validasi.karyawan.proses', $valKaryawan), [
            'token_qr' => $valKaryawan->token_qr,
            'status_validasi' => 'disetujui',
            'nama_validator' => 'Bambang Wijaya',
            'nomor_induk_validator' => 'MWT-LOG-099',
            'catatan' => 'Sudah dicek',
        ])->assertRedirect();

        $this->assertEquals('menunggu_validasi_ketua_it', $jadwal->fresh()->status_jadwal);

        // 7. Validasi QR Ketua IT
        $this->actingAs($admin)
            ->post(route('validasi.ketua.proses', $valKetua), [
                'status_validasi' => 'disetujui',
                'catatan' => 'Disahkan Ketua IT',
            ])
            ->assertRedirect();

        $this->assertEquals('selesai', $jadwal->fresh()->status_jadwal);
        $this->assertEquals('selesai', $formulir->fresh()->status_formulir);

        // 8. Cetak Formulir & Halaman Verifikasi QR
        $this->actingAs($admin)
            ->get(route('preventive.formulir.cetak', $formulir))
            ->assertStatus(200)
            ->assertSee('FORM PREVENTIF ASSET IT')
            ->assertSee('CHECKSHEET PREVENTIF ASSET IT')
            ->assertSee('HAL. 1/2')
            ->assertSee('HAL. 2/2')
            ->assertSee('JENIS DEVICE')
            ->assertSee('DETAIL DEVICE')
            ->assertSee('JENIS TINDAKAN PREVENTIF')
            ->assertSee('Form-IT-06 Rev.00');

        $this->get(route('qr.verifikasi', $valKaryawan->token_qr))->assertStatus(200);
        $this->get(route('qr.verifikasi', $pc->token_qr))->assertStatus(200);
    }

    public function test_asset_sidebar_menu_and_form_rendering(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('assets.index'));
        $response->assertStatus(200);
        $response->assertSee('Data Aset');
        $response->assertSee('Komputer');

        $formResponse = $this->actingAs($admin)->get(route('assets.create'));
        $formResponse->assertStatus(200);
        $formResponse->assertSee('Kategori terpilih:');
        $formResponse->assertSee('Ganti kategori');
        $formResponse->assertSee('Masukkan brand aset');
        $formResponse->assertSee('Perlu Peremajaan');
        $formResponse->assertSee('Nilai Perolehan');
        $formResponse->assertSee('Spesifikasi Komputer & Laptop');
        $formResponse->assertSee('Data Lainnya (opsional)');
        $formResponse->assertSee('Simpan Draft');
    }

    public function test_asset_creation_with_screenshot_matching_fields_and_employee_linking(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();

        $postData = [
            'kategori' => 'PC',
            'merek' => 'Lenovo',
            'model' => 'ThinkCentre M70s Gen 3',
            'nomor_seri' => 'MJ09XYZ123',
            'alias' => 'PC Accounting Lead',
            'departemen_pemilik' => 'Finance & Accounting',
            'status_penggunaan' => 'Digunakan',
            'kondisi' => 'Baik',
            'perlu_peremajaan' => '1',
            'pic_pengguna' => 'Siti Rahma (MWT-FIN-012)',
            'pic_nama_baru' => '',
            'departemen_pengguna' => 'Finance & Accounting',
            'lokasi_aset' => 'Kantor Pusat',
            'area_aset' => 'Kantor Finance & Accounting',
            'tanggal_beli' => '2025-06-15',
            'negara_asal' => 'Jepang',
            'kepemilikan_aset' => 'Milik Perusahaan',
            'nilai_perolehan' => '14.500.000',
            'detail_spek' => 'Unit workstation performa tinggi untuk pembukuan ERP.',
            'prosesor' => 'Intel Core i5-12500 @ 3.0GHz',
            'ram' => '16 GB',
            'ssd_gb' => '512',
            'hdd_gb' => '1024',
            'vga' => 'Intel UHD Graphics 770',
            'sistem_operasi' => 'Windows 11 Pro 64-bit',
            'mac_address' => '3C:52:82:44:55:66',
            'data_lainnya_kunci' => ['Plat Nomor Meja', 'ID Layar Monitor'],
            'data_lainnya_nilai' => ['DSK-FIN-04', 'MON-DELL-24-09'],
        ];

        $response = $this->actingAs($admin)
            ->post(route('assets.store'), $postData)
            ->assertRedirect(route('assets.index'));

        $asset = DataPc::where('nomor_seri', 'MJ09XYZ123')->firstOrFail();
        $this->assertEquals('PC Accounting Lead', $asset->nama_pc);
        $this->assertEquals('Lenovo', $asset->merek);
        $this->assertEquals('ThinkCentre M70s Gen 3', $asset->model);
        $this->assertEquals('Finance & Accounting', $asset->departemen_pemilik);
        $this->assertEquals('Digunakan', $asset->status_penggunaan);
        $this->assertEquals('Baik', $asset->kondisi);
        $this->assertTrue($asset->perlu_peremajaan);
        $this->assertEquals(14500000.00, (float) $asset->nilai_perolehan);
        $this->assertEquals('SSD 512 GB + HDD 1024 GB', $asset->penyimpanan);
        $this->assertEquals('3C:52:82:44:55:66', $asset->mac_address);
        $this->assertCount(2, $asset->data_lainnya);
        $this->assertFalse($asset->is_draft);

        // Check show page
        $this->actingAs($admin)
            ->get(route('assets.show', $asset))
            ->assertStatus(200)
            ->assertSee('PC Accounting Lead')
            ->assertSee('ThinkCentre M70s Gen 3')
            ->assertSee('Rp 14.500.000')
            ->assertSee('3C:52:82:44:55:66')
            ->assertSee('DSK-FIN-04');
    }

    public function test_asset_save_as_draft(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();

        $postData = [
            'kategori' => 'PC',
            'merek' => 'HP',
            'model' => 'ProDesk 400 G7',
            'nomor_seri' => 'HP-DRAFT-999',
            'alias' => 'PC Cadangan IT',
            'status_penggunaan' => 'Cadangan',
            'kondisi' => 'Baik',
            'action' => 'draft',
        ];

        $this->actingAs($admin)
            ->post(route('assets.store'), $postData)
            ->assertRedirect(route('assets.index'));

        $asset = DataPc::where('nomor_seri', 'HP-DRAFT-999')->firstOrFail();
        $this->assertTrue($asset->is_draft);
    }

    public function test_master_departemen_crud_and_navigation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        DataDepartemen::create([
            'kode_departemen' => 'FIN',
            'nama_departemen' => 'Finance & Accounting',
            'status_departemen' => 'aktif',
        ]);

        // 1. Sidebar shows Master group with Karyawan and Departemen
        $res = $this->actingAs($admin)->get(route('departemen.index'));
        $res->assertStatus(200);
        $res->assertSee('Master');
        $res->assertSee('Karyawan');
        $res->assertSee('Departemen');
        $res->assertSee('Finance &amp; Accounting', false);

        // 2. Create new department
        $this->actingAs($admin)
            ->post(route('departemen.store'), [
                'kode_departemen' => 'QA',
                'nama_departemen' => 'Quality Assurance',
                'lokasi_gedung' => 'Plant 1 Lt. 2',
                'keterangan' => 'Divisi penjamin mutu produk',
                'status_departemen' => 'aktif',
            ])
            ->assertRedirect(route('departemen.index'));

        $qa = DataDepartemen::where('kode_departemen', 'QA')->firstOrFail();
        $this->assertEquals('Quality Assurance', $qa->nama_departemen);

        // 3. Edit department
        $this->actingAs($admin)->get(route('departemen.edit', $qa))->assertStatus(200);
        $this->actingAs($admin)
            ->put(route('departemen.update', $qa), [
                'kode_departemen' => 'QA',
                'nama_departemen' => 'Quality Assurance & QC',
                'lokasi_gedung' => 'Plant 1 Lt. 2 Gedung Barat',
                'keterangan' => 'Divisi QA dan QC terintegrasi',
                'status_departemen' => 'aktif',
            ])
            ->assertRedirect(route('departemen.index'));

        $this->assertEquals('Quality Assurance & QC', $qa->fresh()->nama_departemen);

        // 4. Delete department
        $this->actingAs($admin)
            ->delete(route('departemen.destroy', $qa))
            ->assertRedirect(route('departemen.index'));

        $this->assertSoftDeleted('data_departemen', ['kode_departemen' => 'QA']);

        // 5. Bulk delete departments
        $deptIds = DataDepartemen::limit(2)->pluck('data_departemen_id')->toArray();
        $this->actingAs($admin)
            ->post(route('departemen.bulk'), [
                'bulk_action' => 'delete',
                'ids' => $deptIds,
            ])
            ->assertRedirect(route('departemen.index'));

        foreach ($deptIds as $dId) {
            $this->assertSoftDeleted('data_departemen', ['data_departemen_id' => $dId]);
        }
    }

    public function test_notifications_and_per_page_pagination(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();

        // 1. Check topbar notification bell
        $res = $this->actingAs($admin)->get(route('dashboard'));
        $res->assertStatus(200);
        $res->assertSee('Notifikasi Sistem');

        // 2. Check per_page parameter in pagination
        $resAssets = $this->actingAs($admin)->get(route('assets.index', ['per_page' => 30]));
        $resAssets->assertStatus(200);
        $resAssets->assertSee('Tampilkan:');
        $resAssets->assertSee('per halaman');
    }

    public function test_karyawan_export_import_and_bulk_delete(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();

        // 1. Export Excel
        $export = $this->actingAs($admin)->get(route('karyawan.export'));
        $export->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', $export->headers->get('content-type'));

        // 2. Download template
        $template = $this->actingAs($admin)->get(route('karyawan.template'));
        $template->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', $template->headers->get('content-type'));

        // 3. Import File (Supports CSV & Excel via PhpSpreadsheet)
        $csvContent = "NIK,Nama Karyawan,Departemen,Tanggal Masuk,Jabatan,Lokasi Kerja,Nomor Telepon,Email,Status\n" .
                      "NIK-IMP-001,Karyawan Import 1,Logistik & Gudang,2026-10-01,Staff Gudang,Gudang Logistik,0811223344,imp1@mwt.co.id,aktif\n" .
                      "NIK-IMP-002,Karyawan Import 2,IT / Sistem Informasi,2026-10-05,Staff IT,Gedung Utama,0811223345,imp2@mwt.co.id,aktif";

        $file = UploadedFile::fake()->createWithContent('import.csv', $csvContent);

        $importRes = $this->actingAs($admin)->post(route('karyawan.import'), [
            'file_excel' => $file,
        ]);
        $importRes->assertRedirect(route('karyawan.index'));

        // 3a. Import File WITHOUT NIK column (NIK automatically generated by system)
        $csvWithoutNik = "Nama Karyawan,Departemen,Tanggal Masuk,Jabatan\n" .
                         "Budi Tanpa NIK,IT / Sistem Informasi,2026-10-15,Staff IT";
        $fileNoNik = UploadedFile::fake()->createWithContent('import_no_nik.csv', $csvWithoutNik);
        $this->actingAs($admin)->post(route('karyawan.import'), ['file_excel' => $fileNoNik])
            ->assertRedirect(route('karyawan.index'));

        $autoKaryawan = DataKaryawan::where('nama_karyawan', 'Budi Tanpa NIK')->firstOrFail();
        $this->assertNotEmpty($autoKaryawan->nomor_induk_karyawan);
        $this->assertStringContainsString('IT', $autoKaryawan->nomor_induk_karyawan);

        // 3b. Verify invalid karyawan row missing required fields
        $invalidKaryawan = UploadedFile::fake()->createWithContent('invalid_karyawan.csv', "NIK,Nama Karyawan,Departemen\n,Ahmad,");
        $this->actingAs($admin)->post(route('karyawan.import'), ['file_excel' => $invalidKaryawan])
            ->assertSessionHasErrors(['file_excel']);

        // 3c. Verify import modal on karyawan index view
        $viewKaryawan = $this->actingAs($admin)->get(route('karyawan.index'));
        $viewKaryawan->assertSee('Import Data Karyawan (Excel)');

        $this->assertDatabaseHas('data_karyawan', ['nomor_induk_karyawan' => 'NIK-IMP-001']);
        $this->assertDatabaseHas('data_karyawan', ['nomor_induk_karyawan' => 'NIK-IMP-002']);

        // 4. Bulk Delete Selected
        $k1 = DataKaryawan::where('nomor_induk_karyawan', 'NIK-IMP-001')->firstOrFail();
        $this->actingAs($admin)->post(route('karyawan.bulk'), [
            'bulk_action' => 'delete',
            'ids' => [$k1->data_karyawan_id],
        ])->assertRedirect(route('karyawan.index'));

        $this->assertDatabaseMissing('data_karyawan', ['nomor_induk_karyawan' => 'NIK-IMP-001']);

        // 5. Bulk Delete All
        $this->actingAs($admin)->post(route('karyawan.bulk'), [
            'bulk_action' => 'delete',
            'all_data' => '1',
        ])->assertRedirect(route('karyawan.index'));

        $this->assertEquals(0, DataKaryawan::count());
    }

    public function test_asset_export_import_and_bulk_delete(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();

        // 1. Export Excel
        $export = $this->actingAs($admin)->get(route('assets.export'));
        $export->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', $export->headers->get('content-type'));

        // 2. Download template
        $template = $this->actingAs($admin)->get(route('assets.template'));
        $template->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', $template->headers->get('content-type'));

        // 3. Import File (New format: PIC on left, Kategori required, Departemen auto from PIC)
        $csvContent = "Kode Inventaris,Kategori,Nama PIC Karyawan,Merek,Model,Nomor Seri,Alias,Lokasi Aset,Area Aset,Status Penggunaan,Kondisi,Perlu Peremajaan,Tanggal Beli,Kepemilikan Aset,Nilai Perolehan,Processor,RAM,SSD GB,HDD GB,VGA,Sistem Operasi,MAC Address\n" .
                      "PC-IMP-001,PC,Bambang,Dell,OptiPlex 3080,SN-IMP-001,PC Staff 1,Kantor Pusat,Ruang Logistik,Digunakan,Baik,0,2025-01-01,Milik Perusahaan,12000000,Intel i5,8 GB,512,0,Intel UHD,Windows 11,AA:BB:CC:DD:EE:01";

        $file = UploadedFile::fake()->createWithContent('import_assets.csv', $csvContent);

        $this->actingAs($admin)->post(route('assets.import'), [
            'file_excel' => $file,
        ])->assertRedirect(route('assets.index'));

        $this->assertDatabaseHas('data_pc', ['kode_inventaris' => 'PC-IMP-001']);

        // 3b. Verify invalid row with missing required fields (e.g. missing Kategori or PIC) fails validation
        $invalidContent = "Kode Inventaris,Kategori,Nama PIC Karyawan,Merek,Model,Nomor Seri,Alias,Lokasi Aset,Area Aset,Status Penggunaan,Kondisi,Perlu Peremajaan,Tanggal Beli,Kepemilikan Aset,Nilai Perolehan\n" .
                          ",,,,,,Gudang Utama,,Digunakan,Baik,0,2025-01-01,Milik Perusahaan,";
        $invalidFile = UploadedFile::fake()->createWithContent('invalid_assets.csv', $invalidContent);
        $this->actingAs($admin)->post(route('assets.import'), [
            'file_excel' => $invalidFile,
        ])->assertSessionHasErrors(['file_excel']);

        // 3c. Verify import modal exists on assets index view
        $viewRes = $this->actingAs($admin)->get(route('assets.index'));
        $viewRes->assertSee('Import Data Komputer (Excel)');
        $viewRes->assertSee('Template Excel');

        // 4. Bulk Delete Selected
        $asset = DataPc::where('kode_inventaris', 'PC-IMP-001')->firstOrFail();
        $this->actingAs($admin)->post(route('assets.bulk'), [
            'bulk_action' => 'delete',
            'ids' => [$asset->data_pc_id],
        ])->assertRedirect(route('assets.index'));

        $this->assertDatabaseMissing('data_pc', ['kode_inventaris' => 'PC-IMP-001']);
    }

    public function test_kerusakan_module_crud_and_preventive_correlation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $dept = DataDepartemen::firstOrCreate(
            ['kode_departemen' => 'IT'],
            ['nama_departemen' => 'IT / Sistem Informasi', 'status_departemen' => 'aktif']
        );
        $karyawan = DataKaryawan::create([
            'nomor_induk_karyawan' => '261023.BU01.IT',
            'nama_karyawan' => 'Budi Test',
            'data_departemen_id' => $dept->data_departemen_id,
            'departemen' => $dept->nama_departemen,
            'status_karyawan' => 'aktif',
        ]);
        $pc = DataPc::create([
            'kode_inventaris' => 'PC-MWT-TEST',
            'token_qr' => \Illuminate\Support\Str::random(32),
            'nama_pc' => 'PC Test 01',
            'kategori' => 'pc',
            'karyawan_penanggung_jawab_id' => $karyawan->data_karyawan_id,
            'departemen' => $dept->nama_departemen,
            'status_pc' => 'aktif',
            'kondisi' => 'baik',
        ]);

        // 1. Index view
        $res = $this->actingAs($admin)->get(route('kerusakan.index'));
        $res->assertStatus(200);
        $res->assertSee('Data Kerusakan');
        $res->assertSee('Terlambat Preventif');

        // 2. Create view
        $createRes = $this->actingAs($admin)->get(route('kerusakan.create'));
        $createRes->assertStatus(200);
        $createRes->assertSee('Lapor Kerusakan / Trouble PC');

        // 3. Store trouble report
        $postData = [
            'data_pc_id' => $pc->data_pc_id,
            'pelapor_karyawan_id' => $karyawan->data_karyawan_id,
            'tanggal_lapor' => now()->format('Y-m-d H:i:s'),
            'kategori_kerusakan' => 'hardware',
            'tingkat_urgensi' => 'kritis',
            'judul_kerusakan' => 'Power Supply Meledak & Bau Gosong',
            'deskripsi_kerusakan' => 'Terdengar bunyi letupan dari bagian belakang casing dan bau hangus.',
            'status_kerusakan' => 'dilaporkan',
            'akibat_keterlambatan_preventif' => 1,
            'rekomendasi' => 'perlu_peremajaan',
        ];

        $storeRes = $this->actingAs($admin)->post(route('kerusakan.store'), $postData);
        $kerusakan = DataKerusakan::where('judul_kerusakan', 'Power Supply Meledak & Bau Gosong')->firstOrFail();
        $storeRes->assertRedirect(route('kerusakan.show', $kerusakan));

        $this->assertTrue($kerusakan->akibat_keterlambatan_preventif);
        $this->assertTrue($pc->fresh()->perlu_peremajaan);

        // 4. Show view
        $showRes = $this->actingAs($admin)->get(route('kerusakan.show', $kerusakan));
        $showRes->assertStatus(200);
        $showRes->assertSee('Power Supply Meledak & Bau Gosong');
        $showRes->assertSee('Kerusakan Terkait Keterlambatan Preventif');

        // 5. Update handling
        $updateData = array_merge($postData, [
            'status_kerusakan' => 'selesai',
            'tindakan_perbaikan' => 'Penggantian PSU 500W 80+ Bronze baru.',
            'biaya_perbaikan' => 450000,
        ]);
        $this->actingAs($admin)->put(route('kerusakan.update', $kerusakan), $updateData)
            ->assertRedirect(route('kerusakan.show', $kerusakan));

        $this->assertEquals('selesai', $kerusakan->fresh()->status_kerusakan);
        $this->assertEquals(450000, (int) $kerusakan->fresh()->biaya_perbaikan);

        // 6. Verify trouble appears on asset show view
        $assetShow = $this->actingAs($admin)->get(route('assets.show', $pc));
        $assetShow->assertStatus(200);
        $assetShow->assertSee('Riwayat Kerusakan');
        $assetShow->assertSee('Power Supply Meledak');

        // 7. Destroy
        $this->actingAs($admin)->delete(route('kerusakan.destroy', $kerusakan))
            ->assertRedirect(route('kerusakan.index'));

        $this->assertDatabaseMissing('data_kerusakan', ['data_kerusakan_id' => $kerusakan->data_kerusakan_id]);
    }

    public function test_settings_accounts_crud_and_deletion(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();

        // 1. View settings page
        $res = $this->actingAs($admin)->get(route('settings'));
        $res->assertStatus(200);
        $res->assertSee('Manajemen Akun Pengguna Sistem');
        $res->assertSee('Tambah Akun Baru');

        // 2. Prevent self-deletion & verify admin is system account (not linked to karyawan)
        $adminAkun = \App\Models\AkunPengguna::where('nama_pengguna', 'admin')->firstOrFail();
        $this->assertNull($adminAkun->data_karyawan_id, 'Admin sistem tidak boleh terhubung ke data karyawan');
        $delSelf = $this->actingAs($admin)->delete(route('settings.akun.destroy', $adminAkun));
        $delSelf->assertSessionHas('error');
        $this->assertDatabaseHas('akun_pengguna', ['nama_pengguna' => 'admin']);

        // 3. Delete non-self account without operational data (teknisi1)
        $teknisiAkun = \App\Models\AkunPengguna::where('nama_pengguna', 'teknisi1')->firstOrFail();
        $delTeknisi = $this->actingAs($admin)->delete(route('settings.akun.destroy', $teknisiAkun));
        $delTeknisi->assertSessionHas('success');
        $this->assertDatabaseMissing('akun_pengguna', ['nama_pengguna' => 'teknisi1']);
        $this->assertDatabaseMissing('users', ['username' => 'teknisi1']);

        // 4. Update an account
        $ketuaAkun = \App\Models\AkunPengguna::where('nama_pengguna', 'ketua_it')->firstOrFail();
        $upRes = $this->actingAs($admin)->put(route('settings.akun.update', $ketuaAkun), [
            'peran' => 'administrator',
            'nama_lengkap' => 'Hendra Wijaya Updated',
            'status_akun' => 'tidak_aktif',
        ]);
        $upRes->assertSessionHas('success');
        $this->assertEquals('Hendra Wijaya Updated', $ketuaAkun->fresh()->nama_lengkap);
        $this->assertEquals('tidak_aktif', $ketuaAkun->fresh()->status_akun);

        // 5. Test creation of pure Administrator Account (tanpa karyawan)
        $newAdminRes = $this->actingAs($admin)->post(route('settings.akun.store'), [
            'peran' => 'administrator',
            'nama_lengkap' => 'Super Administrator 2',
            'nama_pengguna' => 'admin2',
            'surel' => 'admin2@simait.local',
            'kata_sandi' => 'admin12345',
            'status_akun' => 'aktif',
        ]);
        $newAdminRes->assertRedirect(route('settings'));
        $createdAdmin = \App\Models\AkunPengguna::where('nama_pengguna', 'admin2')->firstOrFail();
        $this->assertNull($createdAdmin->data_karyawan_id, 'Akun admin baru tidak memiliki link karyawan');

        // 6. Test creation of Operational User (Staf IT) wajib terkoneksi ke Data Karyawan
        $dept = DataDepartemen::firstOrCreate(['kode_departemen' => 'IT'], ['nama_departemen' => 'IT Support']);
        $karyawan = DataKaryawan::create([
            'nomor_induk_karyawan' => 'STAF.IT.01',
            'nama_karyawan' => 'Doni Teknisi',
            'data_departemen_id' => $dept->data_departemen_id,
            'status_karyawan' => 'aktif',
        ]);

        // Gagal jika tanpa data_karyawan_id
        $failStaffRes = $this->actingAs($admin)->post(route('settings.akun.store'), [
            'peran' => 'staf_it',
            'nama_pengguna' => 'doni_it',
            'kata_sandi' => 'doni12345',
            'status_akun' => 'aktif',
        ]);
        $failStaffRes->assertSessionHasErrors('data_karyawan_id');

        // Sukses jika ada data_karyawan_id
        $okStaffRes = $this->actingAs($admin)->post(route('settings.akun.store'), [
            'peran' => 'staf_it',
            'data_karyawan_id' => $karyawan->data_karyawan_id,
            'nama_pengguna' => 'doni_it',
            'kata_sandi' => 'doni12345',
            'status_akun' => 'aktif',
        ]);
        $okStaffRes->assertRedirect(route('settings'));
        $createdStaff = \App\Models\AkunPengguna::where('nama_pengguna', 'doni_it')->firstOrFail();
        $this->assertEquals($karyawan->data_karyawan_id, $createdStaff->data_karyawan_id);
    }

    public function test_penilaian_kondisi_wp_and_iso55001_evaluation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();

        // 0. Akses halaman saat belum ada PC sama sekali (kondisi database kosong)
        $emptyRes = $this->actingAs($admin)->get(route('penilaian.index'));
        $emptyRes->assertStatus(200);
        $emptyRes->assertSee('Belum ada data PC aktif untuk dinilai');

        $dept = DataDepartemen::firstOrCreate(
            ['kode_departemen' => 'IT'],
            ['nama_departemen' => 'IT / Sistem Informasi', 'status_departemen' => 'aktif']
        );

        $karyawan = DataKaryawan::create([
            'nomor_induk_karyawan' => '261026.WP01.IT',
            'nama_karyawan' => 'Ahmad WP',
            'data_departemen_id' => $dept->data_departemen_id,
            'departemen' => $dept->nama_departemen,
            'status_karyawan' => 'aktif',
            'tanggal_masuk' => '2026-01-01',
        ]);

        $pc1 = DataPc::create([
            'kode_inventaris' => 'PC-WP-001',
            'token_qr' => \Illuminate\Support\Str::random(32),
            'nama_pc' => 'PC Prima Lab',
            'kategori' => 'pc',
            'karyawan_penanggung_jawab_id' => $karyawan->data_karyawan_id,
            'departemen' => $dept->nama_departemen,
            'status_pc' => 'aktif',
            'kondisi' => 'baik',
            'tanggal_beli' => now()->subMonths(6)->toDateString(),
        ]);

        $pc2 = DataPc::create([
            'kode_inventaris' => 'PC-WP-002',
            'token_qr' => \Illuminate\Support\Str::random(32),
            'nama_pc' => 'PC Tua Rusak',
            'kategori' => 'pc',
            'karyawan_penanggung_jawab_id' => $karyawan->data_karyawan_id,
            'departemen' => $dept->nama_departemen,
            'status_pc' => 'aktif',
            'kondisi' => 'kurang',
            'tanggal_beli' => now()->subYears(6)->toDateString(),
        ]);

        // Tambah data kerusakan berat pada pc2
        DataKerusakan::create([
            'nomor_laporan' => 'TRB-WP-001',
            'data_pc_id' => $pc2->data_pc_id,
            'pelapor_karyawan_id' => $karyawan->data_karyawan_id,
            'tanggal_lapor' => now(),
            'kategori_kerusakan' => 'hardware',
            'tingkat_urgensi' => 'kritis',
            'judul_kerusakan' => 'Motherboard korslet & PSU terbakar',
            'deskripsi_kerusakan' => 'Asap keluar dari casing',
            'status_kerusakan' => 'selesai',
            'biaya_perbaikan' => 2000000,
        ]);

        // 1. Akses halaman Penilaian Kondisi (WP)
        $res = $this->actingAs($admin)->get(route('penilaian.index'));
        $res->assertStatus(200);
        $res->assertSee('Penilaian Kondisi PC');
        $res->assertSee('Weighted Product');
        $res->assertSee('ISO 55001:2024');
        $res->assertSee('PC-WP-001');
        $res->assertSee('PC-WP-002');

        // 2. Akses halaman rincian hitung satu PC
        $showRes = $this->actingAs($admin)->get(route('penilaian.show', $pc1));
        $showRes->assertStatus(200);
        $showRes->assertSee('Analisis Kondisi PC: PC Prima Lab');
        $showRes->assertSee('Perhitungan Vektor S');
        $showRes->assertSee('Langkah-Langkah Perhitungan');

        // 3. Export Excel Penilaian
        $expRes = $this->actingAs($admin)->get(route('penilaian.export'));
        $expRes->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', $expRes->headers->get('content-type'));

        // 4. Sinkronisasi Peremajaan
        $syncRes = $this->actingAs($admin)->post(route('penilaian.sync'));
        $syncRes->assertRedirect(route('penilaian.index'));
        $syncRes->assertSessionHas('success');

        // 5. Verifikasi di halaman Detail Aset PC
        $assetRes = $this->actingAs($admin)->get(route('assets.show', $pc1));
        $assetRes->assertStatus(200);
        $assetRes->assertSee('Indeks Kondisi (ISO 55001)');
        $assetRes->assertSee('Metode Weighted Product');
    }

    public function test_sla_preventive_calculation_and_dashboard_card(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();

        $dept = DataDepartemen::firstOrCreate(
            ['kode_departemen' => 'IT'],
            ['nama_departemen' => 'IT Support', 'status_departemen' => 'aktif']
        );

        $karyawan = DataKaryawan::create([
            'nomor_induk_karyawan' => 'SLA.001',
            'nama_karyawan' => 'User SLA Test',
            'data_departemen_id' => $dept->data_departemen_id,
            'departemen' => $dept->nama_departemen,
            'status_karyawan' => 'aktif',
            'tanggal_masuk' => '2026-01-01',
        ]);

        $pc1 = DataPc::create([
            'kode_inventaris' => 'PC-SLA-001',
            'token_qr' => \Illuminate\Support\Str::random(32),
            'nama_pc' => 'PC SLA Workstation 1',
            'kategori' => 'pc',
            'karyawan_penanggung_jawab_id' => $karyawan->data_karyawan_id,
            'departemen' => $dept->nama_departemen,
            'status_pc' => 'aktif',
            'kondisi' => 'baik',
        ]);

        $pc2 = DataPc::create([
            'kode_inventaris' => 'PC-SLA-002',
            'token_qr' => \Illuminate\Support\Str::random(32),
            'nama_pc' => 'PC SLA Workstation 2',
            'kategori' => 'pc',
            'karyawan_penanggung_jawab_id' => $karyawan->data_karyawan_id,
            'departemen' => $dept->nama_departemen,
            'status_pc' => 'aktif',
            'kondisi' => 'baik',
        ]);

        $teknisi = \App\Models\AkunPengguna::firstOrFail();

        // 1. Jadwal selesai tepat waktu
        $j1 = JadwalPreventif::create([
            'data_pc_id' => $pc1->data_pc_id,
            'teknisi_id' => $teknisi->akun_pengguna_id,
            'tahun' => 2026,
            'tanggal_rencana' => '2026-06-10',
            'tanggal_realisasi' => '2026-06-10',
            'status_jadwal' => 'selesai',
        ]);

        // 2. Jadwal selesai terlambat 3 hari
        $j2 = JadwalPreventif::create([
            'data_pc_id' => $pc2->data_pc_id,
            'teknisi_id' => $teknisi->akun_pengguna_id,
            'tahun' => 2026,
            'tanggal_rencana' => '2026-06-15',
            'tanggal_realisasi' => '2026-06-18',
            'status_jadwal' => 'selesai',
        ]);

        $this->assertEquals('met', $j1->sla_info['key']);
        $this->assertEquals('breached', $j2->sla_info['key']);

        $metrics = JadwalPreventif::calculateSlaMetrics(2026);
        $this->assertArrayHasKey('sla_rate', $metrics);
        $this->assertArrayHasKey('sla_rate_formatted', $metrics);
        $this->assertArrayHasKey('due_count', $metrics);
        $this->assertArrayHasKey('on_time_count', $metrics);
        $this->assertEquals(2, $metrics['due_count']);
        $this->assertEquals(1, $metrics['on_time_count']);
        $this->assertEquals(1, $metrics['breached_count']);
        $this->assertEquals(50.0, $metrics['sla_rate']);
        $this->assertEquals('50,0', $metrics['sla_rate_formatted']);

        // 3. Verifikasi di halaman Dashboard
        $dashRes = $this->actingAs($admin)->get('/dashboard');
        $dashRes->assertStatus(200);
        $dashRes->assertSee('SLA Penyelesaian');
        $dashRes->assertSee('50,0%');
        $dashRes->assertSee('1 dari 2 tiket tepat waktu');

        // 4. Verifikasi di halaman Jadwal Preventive
        $jadwalRes = $this->actingAs($admin)->get('/preventive/jadwal');
        $jadwalRes->assertStatus(200);
        $jadwalRes->assertSee('SLA Kepatuhan');
        $jadwalRes->assertSee('Tepat Waktu');
        $jadwalRes->assertSee('Terlambat 3 hr');
    }

    public function test_comprehensive_end_to_end_system_audit(): void
    {
        $this->seed(DatabaseSeeder::class);

        // 1. Audit Login Authentication & Failure Handling
        $badLogin = $this->post(route('login.process'), [
            'username' => 'admin',
            'password' => 'passwordsalah',
        ]);
        $badLogin->assertSessionHasErrors('username');
        $this->assertGuest();

        $goodLogin = $this->post(route('login.process'), [
            'username' => 'admin',
            'password' => 'admin123',
        ]);
        $goodLogin->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $admin = User::where('username', 'admin')->firstOrFail();

        // 2. Audit Semua Endpoint Navigasi Utama (HTTP 200 OK)
        $routes = [
            route('dashboard'),
            route('assets.index'),
            route('assets.create'),
            route('kerusakan.index'),
            route('kerusakan.create'),
            route('penilaian.index'),
            route('preventive.page', ['page' => 'jadwal']),
            route('preventive.page', ['page' => 'konfirmasi']),
            route('preventive.page', ['page' => 'checklist']),
            route('preventive.page', ['page' => 'reschedule']),
            route('validation.page', ['page' => 'validasi-karyawan']),
            route('validation.page', ['page' => 'validasi-ketua']),
            route('validation.page', ['page' => 'pemindaian-qr']),
            route('karyawan.index'),
            route('karyawan.create'),
            route('departemen.index'),
            route('departemen.create'),
            route('settings'),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($admin)->get($url);
            $this->assertEquals(200, $response->getStatusCode(), "Endpoint {$url} gagal diakses.");
        }

        // 3. Audit Siklus Lengkap: Reschedule Jadwal Preventif
        $dept = DataDepartemen::firstOrCreate(
            ['kode_departemen' => 'PROD'],
            ['nama_departemen' => 'Produksi', 'status_departemen' => 'aktif']
        );

        $karyawan = DataKaryawan::create([
            'nomor_induk_karyawan' => 'E2E.001',
            'nama_karyawan' => 'Operator Produksi',
            'data_departemen_id' => $dept->data_departemen_id,
            'departemen' => $dept->nama_departemen,
            'status_karyawan' => 'aktif',
            'tanggal_masuk' => '2026-01-01',
        ]);

        $pc = DataPc::create([
            'kode_inventaris' => 'PC-E2E-001',
            'token_qr' => \Illuminate\Support\Str::random(32),
            'nama_pc' => 'PC Workstation Produksi',
            'kategori' => 'pc',
            'karyawan_penanggung_jawab_id' => $karyawan->data_karyawan_id,
            'departemen' => $dept->nama_departemen,
            'status_pc' => 'aktif',
            'kondisi' => 'baik',
        ]);

        $teknisi = \App\Models\AkunPengguna::where('nama_pengguna', 'teknisi1')->firstOrFail();

        $jadwal = JadwalPreventif::create([
            'data_pc_id' => $pc->data_pc_id,
            'teknisi_id' => $teknisi->akun_pengguna_id,
            'tahun' => 2026,
            'tanggal_rencana' => '2026-07-01',
            'status_jadwal' => 'terjadwal',
        ]);

        // Ajukan reschedule
        $rescheduleRes = $this->actingAs($admin)->post(route('preventive.reschedule.store'), [
            'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
            'tanggal_pengganti' => '2026-07-15',
            'diajukan_oleh' => 'teknisi',
            'alasan_perubahan' => 'PC sedang digunakan untuk audit produksi tahunan.',
        ]);
        $rescheduleRes->assertRedirect();

        $jadwal->refresh();
        $this->assertEquals('2026-07-15', $jadwal->tanggal_rencana->toDateString());
        $this->assertDatabaseHas('riwayat_penjadwalan', [
            'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
            'tanggal_pengganti' => '2026-07-15 00:00:00',
        ]);

        // Verifikasi pada tampilan tabel jadwal menampilkan badge 'Jadwal Baru'
        $jadwalView = $this->actingAs($admin)->get(route('preventive.page', ['page' => 'jadwal']));
        $jadwalView->assertStatus(200);
        $jadwalView->assertSee('Jadwal Baru');

        // 4. Audit Multi-Peran: Teknisi & Ketua IT
        $teknisiUser = User::where('username', 'teknisi1')->firstOrFail();
        $ketuaUser = User::where('username', 'ketua_it')->firstOrFail();

        $this->actingAs($teknisiUser)->get(route('dashboard'))->assertStatus(200);
        $this->actingAs($ketuaUser)->get(route('dashboard'))->assertStatus(200);

        // 5. Audit Fitur Pengaturan: Checksheet & Toggle Akun
        $checksheetRes = $this->actingAs($admin)
            ->from(route('settings'))
            ->post(route('settings.checksheet.store'), [
                'kategori' => 'perangkat_keras',
                'kriteria_pengecekan' => 'Cek Suhu Prosessor & Fan Cooler',
                'standar' => 'Suhu idle < 50C, kipas berputar lancar tanpa bunyi kasar',
                'wajib_diisi' => 1,
                'status_aktif' => 1,
            ]);
        $checksheetRes->assertRedirect(route('settings'));
        $this->assertDatabaseHas('daftar_checksheet', [
            'kriteria_pengecekan' => 'Cek Suhu Prosessor & Fan Cooler',
        ]);

        // Toggle status akun
        $toggleRes = $this->actingAs($admin)
            ->from(route('settings'))
            ->post(route('settings.akun.toggle', $teknisi));
        $toggleRes->assertRedirect(route('settings'));
        $this->assertEquals('tidak_aktif', $teknisi->fresh()->status_akun);

        // 6. Audit Pemindaian Token QR via Form Pindai
        $scanOk = $this->actingAs($admin)->post(route('qr.pindai'), [
            'token_qr' => $pc->token_qr,
        ]);
        $scanOk->assertRedirect(route('qr.verifikasi', $pc->token_qr));

        $verifyOk = $this->actingAs($admin)->get(route('qr.verifikasi', $pc->token_qr));
        $verifyOk->assertStatus(200);
        $verifyOk->assertSee($pc->nama_pc);

        $verifyBad = $this->actingAs($admin)->get(route('qr.verifikasi', 'TOKEN_TIDAK_ADA_DI_DATABASE'));
        $verifyBad->assertRedirect(route('validation.page', ['page' => 'pemindaian-qr']));
        $verifyBad->assertSessionHasErrors('token_qr');

        // 7. Audit Logout
        $logoutRes = $this->actingAs($admin)->post(route('logout'));
        $logoutRes->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
