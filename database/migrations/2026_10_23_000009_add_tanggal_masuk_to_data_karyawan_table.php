<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_karyawan', function (Blueprint $table) {
            if (! Schema::hasColumn('data_karyawan', 'tanggal_masuk')) {
                $table->date('tanggal_masuk')->nullable()->after('jabatan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('data_karyawan', function (Blueprint $table) {
            if (Schema::hasColumn('data_karyawan', 'tanggal_masuk')) {
                $table->dropColumn('tanggal_masuk');
            }
        });
    }
};

