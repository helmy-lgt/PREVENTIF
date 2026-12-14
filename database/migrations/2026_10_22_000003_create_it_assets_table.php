<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('it_assets', function (Blueprint $table) {
            $table->id();
            $table->string('inventory_code')->unique();
            $table->string('name');
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('serial_number')->nullable()->unique();
            $table->string('processor')->nullable();
            $table->unsignedInteger('ram_gb')->nullable();
            $table->string('storage')->nullable();
            $table->string('pic_name');
            $table->string('department')->nullable();
            $table->date('acquired_at')->nullable();
            $table->enum('status', ['Aktif', 'Dipinjamkan', 'Rusak', 'Tidak Aktif'])->default('Aktif');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('maintenance_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('it_asset_id')->constrained('it_assets')->cascadeOnDelete();
            $table->enum('semester', ['I', 'II']);
            $table->date('target_date');
            $table->string('technician')->nullable();
            $table->enum('status', ['Terjadwal', 'Dijadwal Ulang', 'Siap Diperiksa', 'Dalam Pemeriksaan', 'Selesai'])->default('Terjadwal');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['it_asset_id', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_schedules');
        Schema::dropIfExists('it_assets');
    }
};
