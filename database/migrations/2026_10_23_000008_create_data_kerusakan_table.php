<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_kerusakan', function (Blueprint $table) {
            $table->bigIncrements('data_kerusakan_id');
            $table->string('nomor_laporan', 30)->unique();
            $table->foreignId('data_pc_id')->constrained('data_pc', 'data_pc_id')->cascadeOnDelete();
            $table->foreignId('pelapor_karyawan_id')->nullable()->constrained('data_karyawan', 'data_karyawan_id')->nullOnDelete();
            $table->foreignId('teknisi_id')->nullable()->constrained('akun_pengguna', 'akun_pengguna_id')->nullOnDelete();
            $table->dateTime('tanggal_lapor');
            $table->enum('kategori_kerusakan', ['hardware', 'software', 'jaringan', 'operasional', 'lainnya'])->default('hardware');
            $table->enum('tingkat_urgensi', ['rendah', 'sedang', 'tinggi', 'kritis'])->default('sedang');
            $table->string('judul_kerusakan', 150);
            $table->text('deskripsi_kerusakan');
            $table->text('penyebab_kerusakan')->nullable();
            $table->text('tindakan_perbaikan')->nullable();
            $table->enum('status_kerusakan', ['dilaporkan', 'dalam_perbaikan', 'menunggu_sparepart', 'selesai', 'dibatalkan'])->default('dilaporkan');
            $table->dateTime('tanggal_selesai')->nullable();
            $table->decimal('biaya_perbaikan', 12, 2)->default(0);
            $table->boolean('akibat_keterlambatan_preventif')->default(false);
            $table->enum('rekomendasi', ['lanjut_digunakan', 'jadwalkan_preventif', 'perlu_peremajaan', 'afkir'])->default('lanjut_digunakan');
            $table->string('foto_kerusakan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_kerusakan');
    }
};
