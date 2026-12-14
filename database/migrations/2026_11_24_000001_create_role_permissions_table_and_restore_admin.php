<?php

use App\Support\RolePermissionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pengaturan_hak_akses')) {
            Schema::create('pengaturan_hak_akses', function (Blueprint $table) {
                $table->id();
                $table->string('peran', 50);
                $table->string('kode_izin', 80);
                $table->boolean('diizinkan')->default(true);
                $table->timestamps();

                $table->unique(['peran', 'kode_izin'], 'role_perm_unique');
            });
        }

        // Isi matriks hak akses default untuk Koor IT & Teknisi IT
        $now = now();
        $rows = [];
        foreach (RolePermissionService::definitions() as $def) {
            foreach (['ketua_it', 'teknisi'] as $roleKey) {
                $exists = DB::table('pengaturan_hak_akses')
                    ->where('peran', $roleKey)
                    ->where('kode_izin', $def['code'])
                    ->exists();

                if (! $exists) {
                    $rows[] = [
                        'peran' => $roleKey,
                        'kode_izin' => $def['code'],
                        'diizinkan' => (bool) $def['default'][$roleKey],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }
        if (! empty($rows)) {
            DB::table('pengaturan_hak_akses')->insert($rows);
        }

        // Pulihkan akun Administrator sistem (@admin) apabila terhapus & pastikan statusnya aktif
        if (Schema::hasTable('akun_pengguna') && Schema::hasTable('users')) {
            $adminHash = Hash::make('admin123');

            $existingAkun = DB::table('akun_pengguna')->where('nama_pengguna', 'admin')->first();
            if (! $existingAkun) {
                DB::table('akun_pengguna')->insert([
                    'data_karyawan_id' => null,
                    'nama_lengkap' => 'Administrator SIMAIT',
                    'nama_pengguna' => 'admin',
                    'surel' => 'admin@simait.local',
                    'kata_sandi' => $adminHash,
                    'peran' => 'administrator',
                    'status_akun' => 'aktif',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $adminHash = $existingAkun->kata_sandi ?: $adminHash;
                DB::table('akun_pengguna')
                    ->where('nama_pengguna', 'admin')
                    ->update([
                        'peran' => 'administrator',
                        'status_akun' => 'aktif',
                        'updated_at' => $now,
                    ]);
            }

            $existingUser = DB::table('users')->where('username', 'admin')->first();
            if (! $existingUser) {
                DB::table('users')->insert([
                    'name' => $existingAkun->nama_lengkap ?? 'Administrator SIMAIT',
                    'email' => $existingAkun->surel ?? 'admin@simait.local',
                    'username' => 'admin',
                    'password' => $adminHash,
                    'role' => 'administrator',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('users')
                    ->where('username', 'admin')
                    ->update([
                        'role' => 'administrator',
                        'updated_at' => $now,
                    ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_hak_akses');
    }
};
