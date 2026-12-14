<?php

namespace Database\Seeders;

use App\Models\AkunPengguna;
use App\Models\DaftarChecksheet;
use App\Models\DataDepartemen;
use App\Models\User;
use App\Models\VersiChecksheet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Database seeder dinonaktifkan untuk environment non-testing (misal: MySQL db_preventif1 lokal).
     * Namun pada environment 'testing' (in-memory SQLite), seeder wajib mengisi data dasar
     * agar automated testing dan audit end-to-end berjalan 100% valid.
     */
    public function run(): void
    {
        // Proteksi database aktual: Jangan sentuh jika bukan environment testing!
        if (! app()->environment('testing')) {
            return;
        }

        // 1. Akun Pengguna & Auth Users
        $adminAkun = AkunPengguna::firstOrCreate(
            ['nama_pengguna' => 'admin'],
            [
                'nama_lengkap' => 'Administrator SIMAIT',
                'surel' => 'admin@simait.local',
                'kata_sandi' => Hash::make('admin123'),
                'peran' => 'administrator',
                'status_akun' => 'aktif',
            ]
        );
        User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator SIMAIT',
                'email' => 'admin@simait.local',
                'password' => Hash::make('admin123'),
                'role' => 'administrator',
            ]
        );

        $teknisiAkun = AkunPengguna::firstOrCreate(
            ['nama_pengguna' => 'teknisi1'],
            [
                'nama_lengkap' => 'Teknisi 1',
                'surel' => 'teknisi1@simait.local',
                'kata_sandi' => Hash::make('teknisi123'),
                'peran' => 'teknisi',
                'status_akun' => 'aktif',
            ]
        );
        User::firstOrCreate(
            ['username' => 'teknisi1'],
            [
                'name' => 'Teknisi 1',
                'email' => 'teknisi1@simait.local',
                'password' => Hash::make('teknisi123'),
                'role' => 'teknisi',
            ]
        );

        $ketuaAkun = AkunPengguna::firstOrCreate(
            ['nama_pengguna' => 'ketua_it'],
            [
                'nama_lengkap' => 'Kepala Bagian IT',
                'surel' => 'ketua_it@simait.local',
                'kata_sandi' => Hash::make('ketua123'),
                'peran' => 'ketua_it',
                'status_akun' => 'aktif',
            ]
        );
        User::firstOrCreate(
            ['username' => 'ketua_it'],
            [
                'name' => 'Kepala Bagian IT',
                'email' => 'ketua_it@simait.local',
                'password' => Hash::make('ketua123'),
                'role' => 'koordinator',
            ]
        );

        // 2. Departemen Awal
        DataDepartemen::firstOrCreate(
            ['kode_departemen' => 'IT'],
            ['nama_departemen' => 'Teknologi Informasi', 'status_departemen' => 'aktif']
        );
        DataDepartemen::firstOrCreate(
            ['kode_departemen' => 'LOG'],
            ['nama_departemen' => 'Logistik', 'status_departemen' => 'aktif']
        );

        // 3. Versi & Daftar Checksheet Preventif
        $versi = VersiChecksheet::firstOrCreate(
            ['nama_versi' => 'Standar Pemeliharaan PC 2026'],
            [
                'nomor_revisi' => 'Rev.00',
                'status_aktif' => true,
                'tanggal_berlaku' => '2026-01-01',
            ]
        );

        $hardwareItems = [
            ['urutan' => 1, 'kriteria_pengecekan' => 'Kondisi fisik CPU, casing luar & kebersihan debu', 'standar' => 'Bebas kotoran & debu tebal'],
            ['urutan' => 2, 'kriteria_pengecekan' => 'Pemeriksaan kipas pendingin & sirkulasi udara', 'standar' => 'Kipas berputar normal tanpa bising'],
            ['urutan' => 3, 'kriteria_pengecekan' => 'Kerapihan dan kondisi kabel power & display', 'standar' => 'Kabel utuh, tersambung kokoh'],
            ['urutan' => 4, 'kriteria_pengecekan' => 'Kondisi fisik monitor, keyboard, dan mouse', 'standar' => 'Tombol dan sensor berfungsi normal'],
        ];

        foreach ($hardwareItems as $hw) {
            DaftarChecksheet::firstOrCreate(
                ['kategori' => 'perangkat_keras', 'urutan' => $hw['urutan']],
                [
                    'versi_checksheet_id' => $versi->versi_checksheet_id,
                    'kriteria_pengecekan' => $hw['kriteria_pengecekan'],
                    'standar' => $hw['standar'],
                    'wajib_diisi' => true,
                    'status_aktif' => true,
                ]
            );
        }

        $softwareItems = [
            ['urutan' => 1, 'kriteria_pengecekan' => 'Pembersihan file temporary dan cache OS', 'standar' => 'File sementara dihapus, disk lega'],
            ['urutan' => 2, 'kriteria_pengecekan' => 'Pemeriksaan status antivirus & pembaruan definisi', 'standar' => 'Antivirus aktif dan terupdate'],
            ['urutan' => 3, 'kriteria_pengecekan' => 'Pengujian performa booting & beban aplikasi startup', 'standar' => 'Booting lancar tanpa notifikasi hang'],
            ['urutan' => 4, 'kriteria_pengecekan' => 'Koneksi jaringan LAN / WiFi dan akses intranet', 'standar' => 'Koneksi stabil dan IP valid'],
        ];

        foreach ($softwareItems as $sw) {
            DaftarChecksheet::firstOrCreate(
                ['kategori' => 'perangkat_lunak', 'urutan' => $sw['urutan']],
                [
                    'versi_checksheet_id' => $versi->versi_checksheet_id,
                    'kriteria_pengecekan' => $sw['kriteria_pengecekan'],
                    'standar' => $sw['standar'],
                    'wajib_diisi' => true,
                    'status_aktif' => true,
                ]
            );
        }
    }
}
