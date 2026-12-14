<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        $primaryKeys = [
            'akun_pengguna' => 'akun_pengguna_id',
            'data_karyawan' => 'data_karyawan_id',
            'data_pc' => 'data_pc_id',
            'jadwal_preventif' => 'jadwal_preventif_id',
            'riwayat_penjadwalan' => 'riwayat_penjadwalan_id',
            'formulir_preventif' => 'formulir_preventif_id',
            'daftar_checksheet' => 'daftar_checksheet_id',
            'hasil_checksheet' => 'hasil_checksheet_id',
            'foto_pemeriksaan' => 'foto_pemeriksaan_id',
            'validasi_preventif' => 'validasi_preventif_id',
            'riwayat_status_preventif' => 'riwayat_status_preventif_id',
        ];

        foreach ($primaryKeys as $table => $column) {
            Schema::table($table, function (Blueprint $blueprint) use ($column) {
                $blueprint->renameColumn('id', $column);
            });
        }

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        $primaryKeys = [
            'akun_pengguna' => 'akun_pengguna_id',
            'data_karyawan' => 'data_karyawan_id',
            'data_pc' => 'data_pc_id',
            'jadwal_preventif' => 'jadwal_preventif_id',
            'riwayat_penjadwalan' => 'riwayat_penjadwalan_id',
            'formulir_preventif' => 'formulir_preventif_id',
            'daftar_checksheet' => 'daftar_checksheet_id',
            'hasil_checksheet' => 'hasil_checksheet_id',
            'foto_pemeriksaan' => 'foto_pemeriksaan_id',
            'validasi_preventif' => 'validasi_preventif_id',
            'riwayat_status_preventif' => 'riwayat_status_preventif_id',
        ];

        foreach ($primaryKeys as $table => $column) {
            Schema::table($table, function (Blueprint $blueprint) use ($column) {
                $blueprint->renameColumn($column, 'id');
            });
        }

        Schema::enableForeignKeyConstraints();
    }
};
