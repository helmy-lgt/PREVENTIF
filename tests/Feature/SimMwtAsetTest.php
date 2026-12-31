<?php

namespace Tests\Feature;

use App\Models\DataPc;
use App\Services\SimMwtAset;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Dua arah aset PREVENTIF <-> sim-mwt, dengan tabel minimal di SQLite memori.
 * Tidak memakai migrasi proyek (memakai SHOW INDEX, khusus MySQL/MariaDB).
 */
class SimMwtAsetTest extends TestCase
{
    public function test_tambah_menulis_ke_sim_mwt_dan_perubahan_di_sana_ikut_tersinkron(): void
    {
        $memori = ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''];
        config([
            'database.default' => 'lokal',
            'database.connections.lokal' => $memori,
            'database.connections.simmwt' => $memori,
            'database.connections.simmwt_asset' => $memori,
        ]);
        Storage::fake('simmwt');

        $tabel = function (?string $koneksi, string $nama, string $kunci, array $kolom) {
            Schema::connection($koneksi)->create($nama, function (Blueprint $t) use ($kunci, $kolom) {
                $t->id($kunci);
                foreach ($kolom as $k) {
                    $t->string($k)->nullable();
                }
            });
        };
        $waktu = ['created_at', 'updated_at', 'deleted_at'];

        $tabel('simmwt', 'departemen', 'id', ['nama', 'kode', 'nomor', 'id_departemen_induk']);
        $tabel('simmwt', 'plant', 'id', ['nama', 'kode', 'nomor']);
        $tabel('simmwt', 'departemen_area', 'id', ['area', 'line']);
        $tabel('simmwt', 'karyawan', 'id', ['nik', 'nama_lengkap']);
        $tabel('simmwt_asset', 'asset_categories', 'asset_category_id', ['asset_category_name', 'asset_category_number', 'kode', ...$waktu]);
        $tabel('simmwt_asset', 'asset_images', 'asset_image_id', ['asset_id', 'asset_image_path', ...$waktu]);
        $tabel('simmwt_asset', 'asset_qr_images', 'asset_qr_image_id', ['asset_id', 'asset_qr_image_path', ...$waktu]);
        $tabel('simmwt_asset', 'assets', 'asset_id', [
            'asset_number', 'asset_name', 'asset_brand', 'asset_model', 'asset_serial_number', 'tanggal_pengoperasian',
            'department_id', 'user_department_id', 'asset_use', 'asset_condition', 'asset_pic', 'asset_pic_nik', 'plant_id',
            'id_departemen_area', 'asset_purchase_date', 'garansi_berakhir_at', 'asset_country', 'asset_category_id',
            'standar_perangkat_id', 'asset_ownership', 'asset_value', 'perlu_peremajaan', 'asset_description',
            'asset_borrow_from', 'alias', 'extra_data', 'dilepas_pada', ...$waktu,
        ]);
        $tabel(null, 'data_departemen', 'data_departemen_id', ['kode_departemen', 'nama_departemen', 'status_departemen', ...$waktu]);
        $tabel(null, 'data_karyawan', 'data_karyawan_id', ['nomor_induk_karyawan', 'nama_karyawan', 'departemen', 'status_karyawan', ...$waktu]);
        $tabel(null, 'data_pc', 'data_pc_id', [...(new DataPc)->getFillable(), ...$waktu]);

        DB::connection('simmwt')->table('departemen')->insert(['id' => 1, 'nama' => 'IT', 'kode' => 'IT', 'nomor' => '22']);
        DB::connection('simmwt')->table('plant')->insert(['id' => 1, 'nama' => 'Plant 1', 'kode' => 'P1', 'nomor' => '01']);
        DB::connection('simmwt_asset')->table('asset_categories')->insert(['asset_category_id' => 4, 'asset_category_name' => 'Laptop', 'kode' => 'LAPTOP']);
        DB::connection('simmwt_asset')->table('assets')->insert(['asset_category_id' => 4, 'asset_number' => 'LAMA-0007', 'dilepas_pada' => '2026-01-01']);

        $pc = SimMwtAset::tambah([
            'asset_category_id' => 4, 'asset_brand' => 'asus', 'asset_model' => 'Vivo Book',
            'department_id' => 1, 'user_department_id' => 1, 'asset_use' => 'Spare', 'asset_condition' => 'Baru',
            'asset_ownership' => 'Perusahaan', 'plant_id' => 1, 'asset_purchase_date' => '2026-12-30', 'asset_value' => 1000,
            'spesifikasi' => ['ram' => '16', 'processor' => 'i5'],
        ]);

        // nomor plant + tahun + nomor departemen + urut (lanjut dari yang terbesar di kategori itu)
        $this->assertSame('0126220008', $pc->kode_inventaris);
        $this->assertSame('LAPTOP-IT-P1-VIVO-BOOK-ASUS', $pc->nama_pc);
        $this->assertSame(['Cadangan', '16 GB', 'i5'], [$pc->status_penggunaan, $pc->ram, $pc->prosesor]);
        Storage::disk('simmwt')->assertExists('asset/images/qr/0126220008.png');

        \App\Models\DataDepartemen::query()->delete(); // dihapus di PREVENTIF: sinkron tidak boleh membuatnya lagi
        DB::connection('simmwt_asset')->table('assets')->where('asset_number', '0126220008')->update(['asset_use' => 'Rusak']);
        SimMwtAset::sinkron();

        $this->assertSame('rusak', $pc->fresh()->status_pc);
        $this->assertSame(1, \App\Models\DataDepartemen::withTrashed()->count());
        $this->assertSame(1, DataPc::count(), 'aset yang sudah dilepas tidak diimpor');
    }
}
