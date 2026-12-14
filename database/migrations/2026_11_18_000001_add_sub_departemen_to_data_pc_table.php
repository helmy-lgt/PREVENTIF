<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_pc', function (Blueprint $table) {
            if (! Schema::hasColumn('data_pc', 'sub_departemen')) {
                $table->string('sub_departemen', 150)->nullable()->after('departemen_pengguna');
            }
        });
    }

    public function down(): void
    {
        Schema::table('data_pc', function (Blueprint $table) {
            if (Schema::hasColumn('data_pc', 'sub_departemen')) {
                $table->dropColumn('sub_departemen');
            }
        });
    }
};
