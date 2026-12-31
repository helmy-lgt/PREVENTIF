<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Konfirmasi jadwal dan validasi karyawan bisa diakses tanpa login,
 * jadi keduanya wajib menolak permintaan tanpa token QR yang cocok.
 */
class TokenQrPublikTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Migrasi proyek tidak jalan di sqlite, jadi cukup tabel yang disentuh.
        config([
            'database.default' => 'uji',
            'database.connections.uji' => ['driver' => 'sqlite', 'database' => ':memory:'],
        ]);

        Schema::create('konfirmasi_karyawan', function ($t) {
            $t->increments('konfirmasi_karyawan_id');
            $t->string('token_qr');
        });
        Schema::create('validasi_preventif', function ($t) {
            $t->increments('validasi_preventif_id');
            $t->integer('formulir_preventif_id')->nullable();
            $t->string('jenis_validasi');
            $t->string('status_validasi');
            $t->string('token_qr');
        });
        Schema::create('formulir_preventif', fn ($t) => $t->increments('formulir_preventif_id'));

        DB::table('konfirmasi_karyawan')->insert(['token_qr' => 'QR-KONF-ASLI']);
        DB::table('validasi_preventif')->insert([
            'jenis_validasi' => 'karyawan', 'status_validasi' => 'menunggu', 'token_qr' => 'QR-VAL-ASLI',
        ]);
    }

    public function test_tanpa_token_yang_cocok_ditolak(): void
    {
        foreach (['/preventive/konfirmasi/1' => 'QR-KONF-ASLI', '/validasi/karyawan/1' => 'QR-VAL-ASLI'] as $url => $token) {
            $this->post($url)->assertForbidden();
            $this->post($url, ['token_qr' => 'QR-SALAH'])->assertForbidden();
            // Token benar lolos ke validasi isian (isian sengaja kosong).
            $this->post($url, ['token_qr' => $token])->assertSessionHasErrors();
        }
    }
}
