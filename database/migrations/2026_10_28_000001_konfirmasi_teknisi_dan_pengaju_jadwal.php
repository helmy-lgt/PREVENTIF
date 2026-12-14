<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('riwayat_penjadwalan')) {
            Schema::table('riwayat_penjadwalan', function (Blueprint $table) {
                if (!Schema::hasColumn('riwayat_penjadwalan', 'nama_pengaju')) {
                    $table->string('nama_pengaju')->nullable()->after('diajukan_oleh');
                }
            });
        }

        if (Schema::hasTable('konfirmasi_karyawan')) {
            Schema::table('konfirmasi_karyawan', function (Blueprint $table) {
                if (!Schema::hasColumn('konfirmasi_karyawan', 'nama_pic')) {
                    $table->string('nama_pic')->nullable()->after('data_karyawan_id');
                }
                if (!Schema::hasColumn('konfirmasi_karyawan', 'catatan')) {
                    $table->text('catatan')->nullable()->after('alasan_ketidaksesuaian');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('riwayat_penjadwalan')) {
            Schema::table('riwayat_penjadwalan', function (Blueprint $table) {
                if (Schema::hasColumn('riwayat_penjadwalan', 'nama_pengaju')) {
                    $table->dropColumn('nama_pengaju');
                }
            });
        }

        if (Schema::hasTable('konfirmasi_karyawan')) {
            Schema::table('konfirmasi_karyawan', function (Blueprint $table) {
                if (Schema::hasColumn('konfirmasi_karyawan', 'nama_pic')) {
                    $table->dropColumn('nama_pic');
                }
                if (Schema::hasColumn('konfirmasi_karyawan', 'catatan')) {
                    $table->dropColumn('catatan');
                }
            });
        }
    }
};

