<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_pc', function (Blueprint $table) {
            $table->string('kategori')->default('PC')->after('kode_inventaris');
            $table->string('alias')->nullable()->after('model');
            $table->string('departemen_pemilik')->nullable()->after('alias');
            $table->string('status_penggunaan')->nullable()->after('departemen_pemilik');
            $table->string('kondisi')->nullable()->after('status_penggunaan');
            $table->boolean('perlu_peremajaan')->default(false)->after('kondisi');
            $table->string('departemen_pengguna')->nullable()->after('departemen');
            $table->string('area_aset')->nullable()->after('lokasi_perangkat');
            $table->date('tanggal_beli')->nullable()->after('tanggal_perolehan');
            $table->string('negara_asal')->nullable()->after('tanggal_beli');
            $table->string('kepemilikan_aset')->nullable()->after('negara_asal');
            $table->decimal('nilai_perolehan', 15, 2)->nullable()->after('kepemilikan_aset');
            $table->string('gambar_aset')->nullable()->after('nilai_perolehan');
            $table->text('detail_spek')->nullable()->after('gambar_aset');
            $table->string('ssd_gb')->nullable()->after('penyimpanan');
            $table->string('hdd_gb')->nullable()->after('ssd_gb');
            $table->string('vga')->nullable()->after('hdd_gb');
            $table->string('mac_address')->nullable()->after('vga');
            $table->json('data_lainnya')->nullable()->after('keterangan');
            $table->boolean('is_draft')->default(false)->after('data_lainnya');
        });
    }

    public function down(): void
    {
        Schema::table('data_pc', function (Blueprint $table) {
            $table->dropColumn([
                'kategori',
                'alias',
                'departemen_pemilik',
                'status_penggunaan',
                'kondisi',
                'perlu_peremajaan',
                'departemen_pengguna',
                'area_aset',
                'tanggal_beli',
                'negara_asal',
                'kepemilikan_aset',
                'nilai_perolehan',
                'gambar_aset',
                'detail_spek',
                'ssd_gb',
                'hdd_gb',
                'vga',
                'mac_address',
                'data_lainnya',
                'is_draft',
            ]);
        });
    }
};
