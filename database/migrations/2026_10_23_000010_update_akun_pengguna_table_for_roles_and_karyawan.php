<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('akun_pengguna', function (Blueprint $table) {
            if (! Schema::hasColumn('akun_pengguna', 'data_karyawan_id')) {
                $table->foreignId('data_karyawan_id')
                    ->nullable()
                    ->after('akun_pengguna_id')
                    ->constrained('data_karyawan', 'data_karyawan_id')
                    ->nullOnDelete();
            }
            $table->string('peran', 50)->default('teknisi')->change();
        });
    }

    public function down(): void
    {
        Schema::table('akun_pengguna', function (Blueprint $table) {
            if (Schema::hasColumn('akun_pengguna', 'data_karyawan_id')) {
                $table->dropForeign(['data_karyawan_id']);
                $table->dropColumn('data_karyawan_id');
            }
        });
    }
};

