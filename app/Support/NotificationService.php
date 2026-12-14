<?php

namespace App\Support;

use App\Models\DataPc;
use App\Models\JadwalPreventif;
use App\Models\KonfirmasiKaryawan;
use App\Models\ValidasiPreventif;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class NotificationService
{
    public const CACHE_KEY = 'simait.system_notifications.counts';
    public const CACHE_TTL_SECONDS = 60;

    public static function getNotifications(): array
    {
        $counts = self::getCachedCounts();
        $user = auth()->user();
        $can = static fn (string $perm): bool => $user ? $user->canAccess($perm) : true;
        $notifications = [];

        // 1. Jadwal Preventif Terlambat
        $overdueCount = (int) ($counts['overdue'] ?? 0);
        if ($overdueCount > 0 && $can('preventive.jadwal')) {
            $notifications[] = [
                'type' => 'danger',
                'title' => 'Jadwal Preventif Terlambat',
                'desc' => "{$overdueCount} jadwal pemeliharaan preventif melewati batas waktu rencana.",
                'link' => route('preventive.page', ['page' => 'jadwal']),
                'icon' => 'alert-circle',
            ];
        }

        // 2. Menunggu Konfirmasi Karyawan
        $konfCount = (int) ($counts['konfirmasi'] ?? 0);
        if ($konfCount > 0 && $can('preventive.jadwal')) {
            $notifications[] = [
                'type' => 'warn',
                'title' => 'Menunggu Konfirmasi Karyawan',
                'desc' => "{$konfCount} jadwal pemeriksaan menunggu konfirmasi ketersediaan karyawan.",
                'link' => route('preventive.page', ['page' => 'konfirmasi']),
                'icon' => 'user-check',
            ];
        }

        // 3. Menunggu Validasi Koor IT
        $valCount = (int) ($counts['validasi_ketua'] ?? 0);
        if ($valCount > 0 && $can('validasi.ketua')) {
            $notifications[] = [
                'type' => 'info',
                'title' => 'Menunggu Validasi Koor IT',
                'desc' => "{$valCount} formulir checksheet selesai diperiksa teknisi & menunggu pengesahan.",
                'link' => route('validation.page', ['page' => 'validasi-ketua']),
                'icon' => 'shield-check',
            ];
        }

        // 4. Perangkat Membutuhkan Peremajaan
        $rejuvenateCount = (int) ($counts['rejuvenate'] ?? 0);
        if ($rejuvenateCount > 0 && ($can('penilaian.view') || $can('assets.view'))) {
            $notifications[] = [
                'type' => 'warn',
                'title' => 'Aset Membutuhkan Peremajaan',
                'desc' => "{$rejuvenateCount} unit perangkat ditandai membutuhkan peremajaan/penggantian.",
                'link' => $can('penilaian.view') ? route('penilaian.index', ['kategori' => 'kritis']) : route('assets.index'),
                'icon' => 'monitor',
            ];
        }

        return $notifications;
    }

    public static function getUnreadCount(): int
    {
        return count(self::getNotifications());
    }

    public static function clearCache(): void
    {
        try {
            Cache::store(self::resolveCacheStore())->forget(self::CACHE_KEY);
        } catch (\Throwable) {
            // Abaikan jika store cache tidak tersedia
        }
    }

    private static function getCachedCounts(): array
    {
        $compute = static fn (): array => [
            'overdue' => JadwalPreventif::where('status_jadwal', 'terlambat')
                ->orWhere(function ($q) {
                    $q->whereIn('status_jadwal', JadwalPreventif::OVERDUE_CHECK_STATUSES)
                        ->whereDate('tanggal_rencana', '<', Carbon::today());
                })
                ->count(),
            'konfirmasi' => KonfirmasiKaryawan::where('status_konfirmasi', 'menunggu')->count(),
            'validasi_ketua' => ValidasiPreventif::where('jenis_validasi', 'ketua_it')
                ->where('status_validasi', 'menunggu')
                ->whereHas('formulir', fn ($f) => $f->where('status_formulir', 'menunggu_validasi_ketua_it'))
                ->count(),
            'rejuvenate' => DataPc::where('perlu_peremajaan', true)->count(),
        ];

        try {
            return Cache::store(self::resolveCacheStore())
                ->remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, $compute);
        } catch (\Throwable) {
            return $compute();
        }
    }

    private static function resolveCacheStore(): string
    {
        $default = (string) config('cache.default', 'file');

        if (app()->environment('testing') && $default === 'database') {
            return 'array';
        }

        // Gunakan driver 'file' bila default masih 'database' agar tidak menembak query SQL ke tabel cache di tiap klik menu
        return $default === 'database' ? 'file' : $default;
    }
}

