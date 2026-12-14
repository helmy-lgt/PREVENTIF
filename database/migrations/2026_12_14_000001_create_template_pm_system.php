<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('template_pm')) {
            Schema::create('template_pm', function (Blueprint $table) {
                $table->bigIncrements('template_pm_id');
                $table->string('nama_template', 120);
                $table->string('kategori_aset', 50);
                $table->unsignedSmallInteger('interval_bulan')->default(12);
                $table->date('tanggal_mulai');
                $table->unsignedSmallInteger('lead_hari')->default(7);
                $table->foreignId('teknisi_default_id')
                    ->nullable()
                    ->constrained('akun_pengguna', 'akun_pengguna_id')
                    ->nullOnDelete();
                $table->foreignId('versi_checksheet_id')
                    ->nullable()
                    ->constrained('versi_checksheet', 'versi_checksheet_id')
                    ->nullOnDelete();
                $table->boolean('aktif')->default(true);
                $table->text('keterangan')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('daftar_checksheet', 'template_pm_id')) {
            Schema::table('daftar_checksheet', function (Blueprint $table) {
                $table->foreignId('template_pm_id')
                    ->nullable()
                    ->after('versi_checksheet_id')
                    ->constrained('template_pm', 'template_pm_id')
                    ->nullOnDelete();
            });
        }

        // Ganti index unik global (kategori, urutan) menjadi non-unik per template agar tiap template bebas memiliki urutan sendiri
        $hasOldCsUnique = collect(DB::select("SHOW INDEX FROM daftar_checksheet WHERE Key_name = 'daftar_checksheet_kategori_urutan_unique'"))->isNotEmpty();
        if ($hasOldCsUnique) {
            Schema::table('daftar_checksheet', function (Blueprint $table) {
                $table->dropUnique('daftar_checksheet_kategori_urutan_unique');
            });
        }
        $hasTplCsIdx = collect(DB::select("SHOW INDEX FROM daftar_checksheet WHERE Key_name = 'daftar_checksheet_tpl_kat_urut_idx'"))->isNotEmpty();
        if (! $hasTplCsIdx) {
            Schema::table('daftar_checksheet', function (Blueprint $table) {
                $table->index(['template_pm_id', 'kategori', 'urutan'], 'daftar_checksheet_tpl_kat_urut_idx');
            });
        }

        if (! Schema::hasColumn('jadwal_preventif', 'template_pm_id')) {
            Schema::table('jadwal_preventif', function (Blueprint $table) {
                $table->foreignId('template_pm_id')
                    ->nullable()
                    ->after('data_pc_id')
                    ->constrained('template_pm', 'template_pm_id')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('jadwal_preventif', 'periode_ke')) {
            Schema::table('jadwal_preventif', function (Blueprint $table) {
                $table->unsignedSmallInteger('periode_ke')
                    ->default(1)
                    ->after('tahun');
            });
        }

        // Pastikan kolom data_pc_id punya index sendiri sebelum drop unique (data_pc_id, tahun) untuk mendukung >1 siklus per tahun
        $hasDataPcIdx = collect(DB::select("SHOW INDEX FROM jadwal_preventif WHERE Key_name = 'jadwal_preventif_data_pc_idx'"))->isNotEmpty();
        if (! $hasDataPcIdx) {
            Schema::table('jadwal_preventif', function (Blueprint $table) {
                $table->index('data_pc_id', 'jadwal_preventif_data_pc_idx');
            });
        }

        $hasOldJadwalUnique = collect(DB::select("SHOW INDEX FROM jadwal_preventif WHERE Key_name = 'jadwal_preventif_data_pc_id_tahun_unique'"))->isNotEmpty();
        if ($hasOldJadwalUnique) {
            Schema::table('jadwal_preventif', function (Blueprint $table) {
                $table->dropUnique('jadwal_preventif_data_pc_id_tahun_unique');
            });
        }

        $hasNewJadwalUnique = collect(DB::select("SHOW INDEX FROM jadwal_preventif WHERE Key_name = 'jadwal_pc_tahun_periode_unik'"))->isNotEmpty();
        if (! $hasNewJadwalUnique) {
            Schema::table('jadwal_preventif', function (Blueprint $table) {
                $table->unique(['data_pc_id', 'tahun', 'periode_ke'], 'jadwal_pc_tahun_periode_unik');
            });
        }
    }

    public function down(): void
    {
        // Pertahankan kolom/data bila rollback tidak dibutuhkan; sediakan rollback aman untuk struktur baru
        if (Schema::hasTable('jadwal_preventif')) {
            $hasNewJadwalUnique = collect(DB::select("SHOW INDEX FROM jadwal_preventif WHERE Key_name = 'jadwal_pc_tahun_periode_unik'"))->isNotEmpty();
            if ($hasNewJadwalUnique) {
                Schema::table('jadwal_preventif', function (Blueprint $table) {
                    $table->dropUnique('jadwal_pc_tahun_periode_unik');
                });
            }
            if (Schema::hasColumn('jadwal_preventif', 'template_pm_id')) {
                Schema::table('jadwal_preventif', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('template_pm_id');
                });
            }
            if (Schema::hasColumn('jadwal_preventif', 'periode_ke')) {
                Schema::table('jadwal_preventif', function (Blueprint $table) {
                    $table->dropColumn('periode_ke');
                });
            }
        }

        if (Schema::hasTable('daftar_checksheet')) {
            $hasTplCsIdx = collect(DB::select("SHOW INDEX FROM daftar_checksheet WHERE Key_name = 'daftar_checksheet_tpl_kat_urut_idx'"))->isNotEmpty();
            if ($hasTplCsIdx) {
                Schema::table('daftar_checksheet', function (Blueprint $table) {
                    $table->dropIndex('daftar_checksheet_tpl_kat_urut_idx');
                });
            }
            if (Schema::hasColumn('daftar_checksheet', 'template_pm_id')) {
                Schema::table('daftar_checksheet', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('template_pm_id');
                });
            }
        }

        Schema::dropIfExists('template_pm');
    }
};
