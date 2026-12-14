<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akun_pengguna', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap');
            $table->string('nama_pengguna')->unique();
            $table->string('surel')->nullable()->unique();
            $table->string('kata_sandi');
            $table->enum('peran', ['teknisi', 'ketua_it']);
            $table->enum('status_akun', ['aktif', 'tidak_aktif'])->default('aktif');
            $table->timestamp('terakhir_masuk')->nullable();
            $table->timestamps();
        });

        Schema::create('data_karyawan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_induk_karyawan')->unique();
            $table->string('nama_karyawan');
            $table->string('departemen')->nullable();
            $table->string('jabatan')->nullable();
            $table->string('lokasi_kerja')->nullable();
            $table->string('nomor_telepon')->nullable();
            $table->string('surel')->nullable();
            $table->enum('status_karyawan', ['aktif', 'tidak_aktif'])->default('aktif');
            $table->timestamps();
        });

        Schema::create('data_pc', function (Blueprint $table) {
            $table->id();
            $table->string('kode_inventaris')->unique();
            $table->string('nama_pc');
            $table->string('merek')->nullable();
            $table->string('model')->nullable();
            $table->string('nomor_seri')->nullable()->unique();
            $table->string('sistem_operasi')->nullable();
            $table->string('prosesor')->nullable();
            $table->string('ram')->nullable();
            $table->string('penyimpanan')->nullable();
            $table->foreignId('karyawan_penanggung_jawab_id')->nullable()->constrained('data_karyawan')->nullOnDelete();
            $table->string('departemen')->nullable();
            $table->string('lokasi_perangkat')->nullable();
            $table->date('tanggal_perolehan')->nullable();
            $table->enum('status_pc', ['aktif', 'rusak', 'tidak_digunakan', 'dipensiunkan'])->default('aktif');
            $table->string('token_qr')->unique();
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('jadwal_preventif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('data_pc_id')->constrained('data_pc')->restrictOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->date('tanggal_rencana');
            $table->date('tanggal_realisasi')->nullable();
            $table->foreignId('teknisi_id')->constrained('akun_pengguna')->restrictOnDelete();
            $table->enum('status_jadwal', ['terjadwal', 'menunggu_konfirmasi_karyawan', 'siap_diperiksa', 'tidak_tersedia', 'menunggu_penjadwalan_ulang', 'terlambat', 'dalam_pemeriksaan', 'menunggu_validasi_karyawan', 'menunggu_validasi_ketua_it', 'selesai', 'ditolak'])->default('terjadwal');
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->unique(['data_pc_id', 'tahun']);
        });

        Schema::create('riwayat_penjadwalan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_preventif_id')->constrained('jadwal_preventif')->cascadeOnDelete();
            $table->date('tanggal_sebelumnya');
            $table->date('tanggal_pengganti');
            $table->text('alasan_perubahan');
            $table->enum('diajukan_oleh', ['teknisi', 'karyawan']);
            $table->foreignId('karyawan_id')->nullable()->constrained('data_karyawan')->nullOnDelete();
            $table->foreignId('diproses_oleh')->constrained('akun_pengguna')->restrictOnDelete();
            $table->timestamp('diproses_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('formulir_preventif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_preventif_id')->unique()->constrained('jadwal_preventif')->restrictOnDelete();
            $table->foreignId('data_pc_id')->constrained('data_pc')->restrictOnDelete();
            $table->foreignId('teknisi_id')->constrained('akun_pengguna')->restrictOnDelete();
            $table->string('nomor_dokumen')->unique();
            $table->string('nama_karyawan')->nullable();
            $table->string('departemen')->nullable();
            $table->date('tanggal_preventif');
            $table->boolean('jenis_pc_laptop')->default(true);
            $table->boolean('jenis_cctv_nvr_dvr')->default(false);
            $table->boolean('jenis_printer_scanner')->default(false);
            $table->boolean('jenis_software')->default(false);
            $table->boolean('tindakan_pembersihan_perangkat')->default(false);
            $table->boolean('tindakan_pemeriksaan_jaringan')->default(false);
            $table->boolean('tindakan_pembaruan_sistem')->default(false);
            $table->boolean('tindakan_peningkatan_perangkat')->default(false);
            $table->boolean('tindakan_lainnya')->default(false);
            $table->text('rincian_tindakan_lainnya')->nullable();
            $table->enum('kondisi_setelah_preventif', ['berfungsi_normal', 'ada_masalah'])->nullable();
            $table->text('rincian_masalah')->nullable();
            $table->text('kesimpulan')->nullable();
            $table->enum('status_formulir', ['draf', 'selesai_diisi', 'menunggu_validasi_karyawan', 'menunggu_validasi_ketua_it', 'selesai', 'perlu_pemeriksaan_ulang'])->default('draf');
            $table->timestamps();
        });

        Schema::create('daftar_checksheet', function (Blueprint $table) {
            $table->id();
            $table->enum('kategori', ['perangkat_keras', 'perangkat_lunak']);
            $table->unsignedInteger('urutan');
            $table->text('kriteria_pengecekan');
            $table->text('standar');
            $table->boolean('wajib_diisi')->default(true);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
            $table->unique(['kategori', 'urutan']);
        });

        Schema::create('hasil_checksheet', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formulir_preventif_id')->constrained('formulir_preventif')->cascadeOnDelete();
            $table->foreignId('daftar_checksheet_id')->constrained('daftar_checksheet')->restrictOnDelete();
            $table->enum('kondisi_sebelum', ['baik', 'perlu_perhatian', 'tidak_normal', 'tidak_dapat_diperiksa', 'tidak_berlaku'])->nullable();
            $table->enum('kondisi_sesudah', ['baik', 'perlu_perhatian', 'tidak_normal', 'tidak_dapat_diperiksa', 'tidak_berlaku'])->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->unique(['formulir_preventif_id', 'daftar_checksheet_id'], 'hasil_checksheet_formulir_item_unik');
        });

        Schema::create('foto_pemeriksaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hasil_checksheet_id')->constrained('hasil_checksheet')->cascadeOnDelete();
            $table->enum('jenis_foto', ['sebelum', 'sesudah']);
            $table->string('lokasi_berkas');
            $table->string('nama_berkas');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('validasi_preventif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formulir_preventif_id')->constrained('formulir_preventif')->cascadeOnDelete();
            $table->enum('jenis_validasi', ['karyawan', 'ketua_it']);
            $table->foreignId('karyawan_id')->nullable()->constrained('data_karyawan')->nullOnDelete();
            $table->foreignId('validator_id')->nullable()->constrained('akun_pengguna')->nullOnDelete();
            $table->string('nama_validator');
            $table->string('nomor_induk_validator')->nullable();
            $table->string('token_qr')->unique();
            $table->enum('status_validasi', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->text('catatan')->nullable();
            $table->timestamp('divalidasi_pada')->nullable();
            $table->timestamps();
            $table->unique(['formulir_preventif_id', 'jenis_validasi'], 'validasi_preventif_formulir_jenis_unik');
        });

        Schema::create('riwayat_status_preventif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_preventif_id')->constrained('jadwal_preventif')->cascadeOnDelete();
            $table->string('status_sebelumnya')->nullable();
            $table->string('status_baru');
            $table->foreignId('diubah_oleh')->nullable()->constrained('akun_pengguna')->nullOnDelete();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status_preventif');
        Schema::dropIfExists('validasi_preventif');
        Schema::dropIfExists('foto_pemeriksaan');
        Schema::dropIfExists('hasil_checksheet');
        Schema::dropIfExists('daftar_checksheet');
        Schema::dropIfExists('formulir_preventif');
        Schema::dropIfExists('riwayat_penjadwalan');
        Schema::dropIfExists('jadwal_preventif');
        Schema::dropIfExists('data_pc');
        Schema::dropIfExists('data_karyawan');
        Schema::dropIfExists('akun_pengguna');
    }
};
