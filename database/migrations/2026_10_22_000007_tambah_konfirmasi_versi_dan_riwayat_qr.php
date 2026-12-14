<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('versi_checksheet', function (Blueprint $table) {
            $table->bigIncrements('versi_checksheet_id');
            $table->string('nama_versi');
            $table->string('nomor_revisi')->default('Rev.00');
            $table->date('tanggal_berlaku')->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('daftar_checksheet', function (Blueprint $table) {
            $table->unsignedBigInteger('versi_checksheet_id')->nullable()->after('daftar_checksheet_id');
            $table->foreign('versi_checksheet_id', 'checksheet_versi_fk')->references('versi_checksheet_id')->on('versi_checksheet')->nullOnDelete();
        });

        Schema::create('konfirmasi_karyawan', function (Blueprint $table) {
            $table->bigIncrements('konfirmasi_karyawan_id');
            $table->foreignId('jadwal_preventif_id')->constrained('jadwal_preventif', 'jadwal_preventif_id')->cascadeOnDelete();
            $table->foreignId('data_karyawan_id')->constrained('data_karyawan', 'data_karyawan_id')->restrictOnDelete();
            $table->enum('status_konfirmasi', ['menunggu', 'tersedia', 'tidak_tersedia', 'menyetujui_tanggal_baru'])->default('menunggu');
            $table->timestamp('tanggal_konfirmasi')->nullable();
            $table->date('tanggal_usulan_baru')->nullable();
            $table->text('alasan_ketidaksesuaian')->nullable();
            $table->string('token_qr')->unique();
            $table->timestamps();
        });

        Schema::create('riwayat_pemindaian_qr', function (Blueprint $table) {
            $table->bigIncrements('riwayat_pemindaian_qr_id');
            $table->foreignId('validasi_preventif_id')->constrained('validasi_preventif', 'validasi_preventif_id')->cascadeOnDelete();
            $table->enum('jenis_pemindaian', ['validasi_karyawan', 'validasi_ketua_it']);
            $table->string('nama_pemindai')->nullable();
            $table->string('nomor_induk_pemindai')->nullable();
            $table->string('alamat_ip')->nullable();
            $table->text('perangkat_pemindai')->nullable();
            $table->enum('hasil_pemindaian', ['berhasil', 'gagal', 'token_kadaluarsa', 'token_sudah_digunakan']);
            $table->timestamp('dipindai_pada');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_pemindaian_qr');
        Schema::dropIfExists('konfirmasi_karyawan');
        Schema::table('daftar_checksheet', function (Blueprint $table) {
            $table->dropForeign('checksheet_versi_fk');
            $table->dropColumn('versi_checksheet_id');
        });
        Schema::dropIfExists('versi_checksheet');
    }
};
