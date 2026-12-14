<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_departemen', function (Blueprint $table) {
            $table->id('data_departemen_id');
            $table->string('kode_departemen', 30)->unique();
            $table->string('nama_departemen', 150)->unique();
            $table->string('lokasi_gedung', 150)->nullable();
            $table->text('keterangan')->nullable();
            $table->enum('status_departemen', ['aktif', 'tidak_aktif'])->default('aktif');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('data_karyawan', function (Blueprint $table) {
            $table->foreignId('data_departemen_id')
                ->nullable()
                ->after('nama_karyawan')
                ->constrained('data_departemen', 'data_departemen_id')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('data_karyawan', function (Blueprint $table) {
            $table->dropForeign(['data_departemen_id']);
            $table->dropColumn('data_departemen_id');
        });

        Schema::dropIfExists('data_departemen');
    }
};
