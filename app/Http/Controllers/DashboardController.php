<?php

namespace App\Http\Controllers;

use App\Models\DataPc;
use App\Models\DataKerusakan;
use App\Models\JadwalPreventif;
use App\Models\RiwayatStatusPreventif;
use App\Models\ValidasiPreventif;
use App\Services\WeightedProductService;
use App\Support\NotificationService;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        if (JadwalPreventif::syncOverdueSchedules() > 0) {
            NotificationService::clearCache();
        }

        $year = (int) date('Y');
        $totalSchedules = JadwalPreventif::count();
        $completed = JadwalPreventif::where('status_jadwal', 'selesai')->count();
        $complianceRate = $totalSchedules > 0 ? (int) round(($completed / $totalSchedules) * 100) : 0;

        // Distribusi status siklus (untuk donut chart)
        $groups = [
            ['label' => 'Selesai', 'color' => '#0d9488', 'statuses' => ['selesai']],
            ['label' => 'Dalam Proses', 'color' => '#4f46e5', 'statuses' => ['siap_diperiksa', 'dalam_pemeriksaan', 'menunggu_validasi_karyawan', 'menunggu_validasi_ketua_it']],
            ['label' => 'Menunggu', 'color' => '#d97706', 'statuses' => ['terjadwal', 'menunggu_konfirmasi_karyawan', 'menunggu_penjadwalan_ulang']],
            ['label' => 'Bermasalah', 'color' => '#e11d48', 'statuses' => ['terlambat', 'ditolak', 'tidak_tersedia']],
        ];
        $counts = JadwalPreventif::select('status_jadwal', DB::raw('count(*) as total'))
            ->groupBy('status_jadwal')->pluck('total', 'status_jadwal');

        $cursor = 0;
        $stops = [];
        foreach ($groups as &$g) {
            $g['count'] = (int) collect($g['statuses'])->sum(fn ($s) => $counts[$s] ?? 0);
            $g['percent'] = $totalSchedules > 0 ? round($g['count'] / $totalSchedules * 100) : 0;
            if ($g['count'] > 0) {
                $start = $cursor;
                $cursor += $g['count'] / max($totalSchedules, 1) * 100;
                $stops[] = "{$g['color']} {$start}% {$cursor}%";
            }
        }
        unset($g);
        $donutGradient = $stops ? implode(', ', $stops) : '#e5e9f0 0 100%';

        // Jadwal per bulan tahun berjalan
        $rows = JadwalPreventif::where('tahun', $year)->get(['tanggal_rencana', 'status_jadwal']);
        $months = [];
        foreach (range(1, 12) as $m) {
            $inMonth = $rows->filter(fn ($r) => (int) $r->tanggal_rencana->format('n') === $m);
            $months[] = [
                'label' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'][$m - 1],
                'plan' => $inMonth->count(),
                'done' => $inMonth->where('status_jadwal', 'selesai')->count(),
                'now' => $m === (int) date('n'),
            ];
        }
        $barMax = max(1, collect($months)->max('plan'));

        // Distribusi aset per departemen (gabungan seluruh kategori aset)
        $departments = DataPc::select('departemen', DB::raw('count(*) as total'))
            ->whereNotNull('departemen')->where('departemen', '!=', '')
            ->groupBy('departemen')->orderByDesc('total')->limit(5)->get();

        // Data kerusakan / trouble aset
        $activeTroublesCount = DataKerusakan::whereIn('status_kerusakan', ['dilaporkan', 'dalam_perbaikan', 'menunggu_sparepart'])->count();
        $troubleDelayedCount = DataKerusakan::where('akibat_keterlambatan_preventif', true)->count();
        $totalTroublesCount = DataKerusakan::count();
        $recentTroubles = DataKerusakan::with(['dataPc', 'pelapor'])
            ->latest('data_kerusakan_id')
            ->limit(5)
            ->get();

        $slaMetrics = JadwalPreventif::calculateSlaMetrics($year);
        // Sinkron dengan seluruh unit aset aktif/nonaktif (PC dan Laptop) tanpa filter kategori
        $assetSummary = DataPc::computeConditionSummary();
        $activeCount = DataPc::where('status_pc', 'aktif')
            ->where(function ($u) {
                $u->whereNull('status_penggunaan')
                    ->orWhereNotIn('status_penggunaan', ['Tidak Digunakan', 'Tidak Digunakan / Afkir']);
            })
            ->count();
        $wpSummary = app(WeightedProductService::class)->evaluateAll()['summary'] ?? [
            'total' => 0,
            'prima' => 0,
            'baik' => 0,
            'perhatian' => 0,
            'kritis' => 0,
        ];

        return view('dashboard', [
            'year' => $year,
            'assetCount' => $assetSummary['total'],
            'activeCount' => $activeCount,
            'assetSummary' => $assetSummary,
            'scheduleCount' => JadwalPreventif::whereNotIn('status_jadwal', ['selesai'])->count(),
            'completedCount' => $completed,
            'totalSchedules' => $totalSchedules,
            'complianceRate' => $complianceRate,
            'slaMetrics' => $slaMetrics,
            'wpSummary' => $wpSummary,
            'rejuvenateCount' => DataPc::where('perlu_peremajaan', true)->count(),
            'pendingValidationCount' => ValidasiPreventif::where('status_validasi', 'menunggu')->count(),
            'overdueCount' => JadwalPreventif::where('status_jadwal', 'terlambat')->count(),
            'activeTroublesCount' => $activeTroublesCount,
            'troubleDelayedCount' => $troubleDelayedCount,
            'totalTroublesCount' => $totalTroublesCount,
            'recentTroubles' => $recentTroubles,
            'groups' => $groups,
            'donutGradient' => $donutGradient,
            'months' => $months,
            'barMax' => $barMax,
            'departments' => $departments,
            'deptMax' => max(1, (int) $departments->max('total')),
            'upcomingSchedules' => JadwalPreventif::with(['dataPc.karyawan', 'teknisi', 'formulir'])
                ->orderByRaw("CASE WHEN status_jadwal = 'selesai' THEN 1 ELSE 0 END")
                ->orderBy('tanggal_rencana')
                ->limit(6)
                ->get(),
            'recentActivities' => RiwayatStatusPreventif::with(['jadwal.dataPc', 'pengubah'])
                ->latest('riwayat_status_preventif_id')
                ->limit(5)
                ->get(),
        ]);
    }
}

