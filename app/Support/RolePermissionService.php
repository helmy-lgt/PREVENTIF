<?php

namespace App\Support;

use App\Models\PengaturanHakAkses;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RolePermissionService
{
    /**
     * Dua peran operasional yang dapat diatur hak aksesnya oleh Administrator.
     */
    public const CONFIGURABLE_ROLES = [
        'ketua_it' => 'Koor IT',
        'teknisi' => 'Teknisi IT',
    ];

    /**
     * Cache izin per request PHP agar pembacaan izin cepat tanpa stale cache.
     *
     * @var array<string, array<string, bool>>|null
     */
    private static ?array $runtimeMatrix = null;

    private static ?bool $tableExists = null;

    /**
     * Daftar definisi hak akses lengkap beserta grup, label, dan nilai bawaan.
     *
     * @return array<int, array{code: string, group: string, label: string, desc: string, default: array{ketua_it: bool, teknisi: bool}}>
     */
    public static function definitions(): array
    {
        return [
            [
                'code' => 'dashboard.view',
                'group' => 'Utama & Analitik',
                'label' => 'Dashboard Utama',
                'desc' => 'Melihat ringkasan KPI, grafik jadwal, dan status operasional.',
                'default' => ['ketua_it' => true, 'teknisi' => true],
            ],
            [
                'code' => 'penilaian.view',
                'group' => 'Utama & Analitik',
                'label' => 'Penilaian Kondisi & Peremajaan (WP)',
                'desc' => 'Akses analisis kelayakan aset SPK WP, ekspor WP, dan sinkronisasi peremajaan.',
                'default' => ['ketua_it' => true, 'teknisi' => false],
            ],
            [
                'code' => 'assets.view',
                'group' => 'Data Aset (PC & Laptop)',
                'label' => 'Lihat & Export Data Aset',
                'desc' => 'Melihat daftar PC/Laptop, detail QR aset, dan export Excel aset.',
                'default' => ['ketua_it' => true, 'teknisi' => true],
            ],
            [
                'code' => 'assets.manage',
                'group' => 'Data Aset (PC & Laptop)',
                'label' => 'Tambah, Edit & Import Aset',
                'desc' => 'Menambah unit baru, mengubah data spesifikasi, dan import Excel aset.',
                'default' => ['ketua_it' => true, 'teknisi' => true],
            ],
            [
                'code' => 'assets.delete',
                'group' => 'Data Aset (PC & Laptop)',
                'label' => 'Hapus Aset & Aksi Massal',
                'desc' => 'Menghapus data aset satuan maupun melalui aksi hapus massal.',
                'default' => ['ketua_it' => true, 'teknisi' => true],
            ],
            [
                'code' => 'kerusakan.view',
                'group' => 'Data Kerusakan',
                'label' => 'Lihat Laporan Kerusakan',
                'desc' => 'Melihat daftar tiket trouble serta rincian histori penanganannya.',
                'default' => ['ketua_it' => true, 'teknisi' => true],
            ],
            [
                'code' => 'kerusakan.manage',
                'group' => 'Data Kerusakan',
                'label' => 'Lapor, Tangani & Hapus Kerusakan',
                'desc' => 'Membuat tiket baru, mengisi tindakan perbaikan, menyelesaikan, dan menghapus laporan.',
                'default' => ['ketua_it' => true, 'teknisi' => true],
            ],
            [
                'code' => 'preventive.jadwal',
                'group' => 'Pemeliharaan Preventif',
                'label' => 'Jadwal, Konfirmasi & Reschedule',
                'desc' => 'Mengelola jadwal tahunan, konfirmasi ketersediaan, reschedule, dan import riwayat.',
                'default' => ['ketua_it' => true, 'teknisi' => true],
            ],
            [
                'code' => 'preventive.checklist',
                'group' => 'Pemeliharaan Preventif',
                'label' => 'Isi Checklist & Cetak Berita Acara',
                'desc' => 'Mengisi form checksheet pemeriksaan dan mencetak formulir hasil preventif.',
                'default' => ['ketua_it' => true, 'teknisi' => true],
            ],
            [
                'code' => 'validasi.ketua',
                'group' => 'Validasi & QR',
                'label' => 'Validasi / Pengesahan Koor IT',
                'desc' => 'Menyetujui atau menolak pengesahan akhir checksheet oleh Koordinator IT.',
                'default' => ['ketua_it' => true, 'teknisi' => false],
            ],
            [
                'code' => 'qr.scan',
                'group' => 'Validasi & QR',
                'label' => 'Pemindaian & Riwayat QR',
                'desc' => 'Verifikasi cepat token QR, riwayat pemindaian, dan log validasi karyawan.',
                'default' => ['ketua_it' => true, 'teknisi' => true],
            ],
            [
                'code' => 'master.karyawan',
                'group' => 'Master Data',
                'label' => 'Master Data Karyawan',
                'desc' => 'Melihat, menambah, mengedit, import/export, dan menghapus data karyawan.',
                'default' => ['ketua_it' => true, 'teknisi' => false],
            ],
            [
                'code' => 'master.departemen',
                'group' => 'Master Data',
                'label' => 'Master Data Departemen',
                'desc' => 'Melihat, menambah, mengedit, dan menghapus data master departemen.',
                'default' => ['ketua_it' => true, 'teknisi' => false],
            ],
            [
                'code' => 'settings.manage',
                'group' => 'Sistem',
                'label' => 'Pengaturan Sistem & Manajemen Akun',
                'desc' => 'Mengelola akun Koor/Teknisi IT, kriteria checksheet, dan konfigurasi izin.',
                'default' => ['ketua_it' => true, 'teknisi' => false],
            ],
        ];
    }

    /**
     * Normalisasi string peran dari DB / form menjadi peran kanonik internal.
     */
    public static function normalizeRole(?string $rawRole): string
    {
        $key = strtolower(trim((string) $rawRole));

        return match ($key) {
            'administrator', 'admin' => 'administrator',
            'ketua_it', 'kepala_bagian_it', 'koordinator', 'koor_it' => 'ketua_it',
            default => 'teknisi',
        };
    }

    /**
     * Konversi ke nilai kolom `users.role` (enum: administrator, teknisi, pic, koordinator).
     */
    public static function toUserTableRole(?string $rawRole): string
    {
        return match (self::normalizeRole($rawRole)) {
            'administrator' => 'administrator',
            'ketua_it' => 'koordinator',
            default => 'teknisi',
        };
    }

    /**
     * Label tampilan standar di seluruh antarmuka.
     */
    public static function roleLabel(?string $rawRole): string
    {
        return match (self::normalizeRole($rawRole)) {
            'administrator' => 'Administrator',
            'ketua_it' => 'Koor IT',
            default => 'Teknisi IT',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function allCodes(): array
    {
        return array_column(self::definitions(), 'code');
    }

    /**
     * @return array<string, array<string, bool>>
     */
    public static function defaultMatrix(): array
    {
        $matrix = [
            'ketua_it' => [],
            'teknisi' => [],
        ];

        foreach (self::definitions() as $def) {
            $matrix['ketua_it'][$def['code']] = (bool) $def['default']['ketua_it'];
            $matrix['teknisi'][$def['code']] = (bool) $def['default']['teknisi'];
        }

        return $matrix;
    }

    public static function clearRuntimeCache(): void
    {
        self::$runtimeMatrix = null;
        self::$tableExists = null;
    }

    private static function hasPermissionTable(): bool
    {
        if (self::$tableExists !== null) {
            return self::$tableExists;
        }

        try {
            self::$tableExists = Schema::hasTable('pengaturan_hak_akses');
        } catch (\Throwable) {
            self::$tableExists = false;
        }

        return self::$tableExists;
    }

    /**
     * Memastikan seluruh kode izin default tersedia pada tabel database.
     */
    public static function ensureSeeded(): void
    {
        if (! self::hasPermissionTable()) {
            return;
        }

        $existing = PengaturanHakAkses::query()
            ->get(['peran', 'kode_izin'])
            ->mapWithKeys(fn ($r) => [$r->peran . '|' . $r->kode_izin => true])
            ->all();

        $now = now();
        $missing = [];
        foreach (self::definitions() as $def) {
            foreach (array_keys(self::CONFIGURABLE_ROLES) as $roleKey) {
                $compound = $roleKey . '|' . $def['code'];
                if (! isset($existing[$compound])) {
                    $missing[] = [
                        'peran' => $roleKey,
                        'kode_izin' => $def['code'],
                        'diizinkan' => (bool) $def['default'][$roleKey],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        if (! empty($missing)) {
            PengaturanHakAkses::insert($missing);
            self::$runtimeMatrix = null;
        }
    }

    /**
     * Mengembalikan matriks [role => [code => bool]] dari DB (auto-seed bila ada definisi baru).
     *
     * @return array<string, array<string, bool>>
     */
    public static function matrix(): array
    {
        if (self::$runtimeMatrix !== null) {
            return self::$runtimeMatrix;
        }

        $matrix = self::defaultMatrix();

        if (! self::hasPermissionTable()) {
            return self::$runtimeMatrix = $matrix;
        }

        self::ensureSeeded();

        $rows = PengaturanHakAkses::query()->get(['peran', 'kode_izin', 'diizinkan']);
        foreach ($rows as $row) {
            if (isset($matrix[$row->peran]) && array_key_exists($row->kode_izin, $matrix[$row->peran])) {
                $matrix[$row->peran][$row->kode_izin] = (bool) $row->diizinkan;
            }
        }

        return self::$runtimeMatrix = $matrix;
    }

    /**
     * Mengecek apakah peran tertentu diizinkan mengakses sebuah fitur/aksi.
     */
    public static function can(?string $rawRole, string $permission): bool
    {
        $role = self::normalizeRole($rawRole);

        if ($role === 'administrator') {
            return true;
        }

        $matrix = self::matrix();

        return (bool) ($matrix[$role][$permission] ?? false);
    }

    /**
     * Menyimpan perubahan matriks hak akses dari halaman Pengaturan.
     *
     * @param  array<string, array<string, mixed>>  $submitted
     */
    public static function updateMatrix(array $submitted, bool $canEditKoorIt): void
    {
        if (! self::hasPermissionTable()) {
            return;
        }

        self::ensureSeeded();

        $targetRoles = $canEditKoorIt ? ['ketua_it', 'teknisi'] : ['teknisi'];
        $codes = self::allCodes();
        $now = now();

        DB::transaction(function () use ($submitted, $targetRoles, $codes, $now) {
            foreach ($targetRoles as $roleKey) {
                $roleInputs = is_array($submitted[$roleKey] ?? null) ? $submitted[$roleKey] : [];
                foreach ($codes as $code) {
                    $allowed = ! empty($roleInputs[$code]);
                    PengaturanHakAkses::updateOrCreate(
                        ['peran' => $roleKey, 'kode_izin' => $code],
                        ['diizinkan' => $allowed, 'updated_at' => $now]
                    );
                }
            }
        });

        self::clearRuntimeCache();
    }

    /**
     * Mengembalikan matriks hak akses ke setelan standar (default).
     */
    public static function resetToDefault(bool $canEditKoorIt): void
    {
        $defaults = self::defaultMatrix();
        self::updateMatrix($defaults, $canEditKoorIt);
    }
}
