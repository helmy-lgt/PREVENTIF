<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('data_pc', function (Blueprint $table) {
            $table->string('dibuat_oleh')->nullable()->after('keterangan')->comment('Nama/Akun yang menambahkan data aset ke sistem');
            $table->foreignId('created_by_user_id')->nullable()->after('dibuat_oleh')->constrained('users')->nullOnDelete();
            $table->string('diperbarui_oleh')->nullable()->after('created_by_user_id')->comment('Nama/Akun yang terakhir mengubah data aset');
            $table->foreignId('updated_by_user_id')->nullable()->after('diperbarui_oleh')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('data_pc', function (Blueprint $table) {
            $table->dropForeign(['created_by_user_id']);
            $table->dropForeign(['updated_by_user_id']);
            $table->dropColumn(['dibuat_oleh', 'created_by_user_id', 'diperbarui_oleh', 'updated_by_user_id']);
        });
    }
};

