<?php

namespace App\Services;

use App\Models\AkunPengguna;
use App\Models\DaftarChecksheet;
use App\Models\DataPc;
use App\Models\JadwalPreventif;
use App\Models\RiwayatStatusPreventif;
use App\Models\TemplatePm;
use App\Models\VersiChecksheet;
use App\Support\NotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TemplatePmService
{
    /**
     * Batas maksimal jadwal preventif per hari Jumat (gabungan seluruh kategori aset PC + Laptop).
     */
    public const MAX_FRIDAY_QUOTA = 3;

    /**
     * Pastikan template default (fokus PC & Laptop + blueprint nonaktif) tersedia idempoten.
     */
    public static function ensureDefaultTemplates(): void
    {
        if (TemplatePm::count() > 0) {
            return;
        }

        DB::transaction(function () {
            $defaultTeknisiId = AkunPengguna::where('peran', 'teknisi')->where('status_akun', 'aktif')->value('akun_pengguna_id')
                ?? AkunPengguna::where('status_akun', 'aktif')->value('akun_pengguna_id');

            $versi = VersiChecksheet::firstOrCreate(
                ['nama_versi' => 'Standar Pemeliharaan PC 2026'],
                [
                    'nomor_revisi' => 'Rev.00',
                    'status_aktif' => true,
                    'tanggal_berlaku' => '2026-01-01',
                ]
            );

            // 1. PM PC (Aktif - Interval 12 bulan)
            $pmPc = TemplatePm::create([
                'nama_template' => 'PM PC',
                'kategori_aset' => 'PC',
                'interval_bulan' => 12,
                'tanggal_mulai' => now()->startOfYear()->toDateString(),
                'lead_hari' => 7,
                'teknisi_default_id' => $defaultTeknisiId,
                'versi_checksheet_id' => $versi->versi_checksheet_id,
                'aktif' => true,
                'keterangan' => 'Checklist standar dan jadwal berkala 12 bulanan untuk unit PC (setiap Jumat maks 3 unit).',
            ]);

            // Kaitkan checksheet eksisting yang belum memiliki template_pm_id ke PM PC
            $orphanCount = DaftarChecksheet::whereNull('template_pm_id')->count();
            if ($orphanCount > 0) {
                DaftarChecksheet::whereNull('template_pm_id')->update(['template_pm_id' => $pmPc->template_pm_id]);
            } else {
                self::seedDefaultItems($pmPc, [
                    ['kategori' => 'perangkat_keras', 'urutan' => 1, 'kriteria_pengecekan' => 'Kondisi fisik CPU, casing luar & kebersihan debu', 'standar' => 'Bebas kotoran & debu tebal'],
                    ['kategori' => 'perangkat_keras', 'urutan' => 2, 'kriteria_pengecekan' => 'Pemeriksaan kipas pendingin & sirkulasi udara PSU', 'standar' => 'Kipas berputar normal tanpa bising'],
                    ['kategori' => 'perangkat_keras', 'urutan' => 3, 'kriteria_pengecekan' => 'Kerapihan dan kondisi kabel power & display', 'standar' => 'Kabel utuh, tersambung kokoh'],
                    ['kategori' => 'perangkat_keras', 'urutan' => 4, 'kriteria_pengecekan' => 'Kondisi fisik monitor, keyboard, dan mouse', 'standar' => 'Tombol dan sensor berfungsi normal'],
                    ['kategori' => 'perangkat_lunak', 'urutan' => 1, 'kriteria_pengecekan' => 'Pembersihan file temporary dan cache OS', 'standar' => 'File sementara dihapus, disk lega'],
                    ['kategori' => 'perangkat_lunak', 'urutan' => 2, 'kriteria_pengecekan' => 'Pemeriksaan status antivirus & pembaruan definisi', 'standar' => 'Antivirus aktif dan terupdate'],
                    ['kategori' => 'perangkat_lunak', 'urutan' => 3, 'kriteria_pengecekan' => 'Pengujian performa booting & beban aplikasi startup', 'standar' => 'Booting lancar tanpa notifikasi hang'],
                    ['kategori' => 'perangkat_lunak', 'urutan' => 4, 'kriteria_pengecekan' => 'Koneksi jaringan LAN dan akses intranet', 'standar' => 'Koneksi stabil dan IP valid'],
                ], $versi->versi_checksheet_id);
            }

            // 2. PM Laptop (Aktif - Interval 6 bulan)
            $pmLaptop = TemplatePm::create([
                'nama_template' => 'PM Laptop',
                'kategori_aset' => 'Laptop',
                'interval_bulan' => 6,
                'tanggal_mulai' => today()->toDateString(),
                'lead_hari' => 7,
                'teknisi_default_id' => $defaultTeknisiId,
                'aktif' => true,
                'keterangan' => 'Checklist standar dan jadwal berkala 6 bulanan untuk perangkat Laptop (setiap Jumat maks 3 unit).',
            ]);

            self::seedDefaultItems($pmLaptop, [
                ['kategori' => 'perangkat_keras', 'urutan' => 1, 'kriteria_pengecekan' => 'Kondisi fisik bodi, layar LCD & kekuatan engsel laptop', 'standar' => 'Layar bersih, engsel kokoh tanpa retak'],
                ['kategori' => 'perangkat_keras', 'urutan' => 2, 'kriteria_pengecekan' => 'Kesehatan baterai & fungsi adaptor charger', 'standar' => 'Pengisian normal, baterai tidak kembung'],
                ['kategori' => 'perangkat_keras', 'urutan' => 3, 'kriteria_pengecekan' => 'Fungsi keyboard internal, touchpad, dan port USB/HDMI', 'standar' => 'Semua tombol, touchpad & port responsif'],
                ['kategori' => 'perangkat_keras', 'urutan' => 4, 'kriteria_pengecekan' => 'Kebersihan ventilasi exhaust & kestabilan suhu', 'standar' => 'Ventilasi bersih, kipas tidak overheating'],
                ['kategori' => 'perangkat_lunak', 'urutan' => 1, 'kriteria_pengecekan' => 'Pembersihan file temporary, cache & kapasitas SSD/HDD', 'standar' => 'Ruang penyimpanan lega, bebas file sampah'],
                ['kategori' => 'perangkat_lunak', 'urutan' => 2, 'kriteria_pengecekan' => 'Pemeriksaan status antivirus & patch keamanan OS', 'standar' => 'Proteksi aktif & definisi terbaru'],
                ['kategori' => 'perangkat_lunak', 'urutan' => 3, 'kriteria_pengecekan' => 'Pengujian performa booting, mode sleep & aplikasi kerja', 'standar' => 'Booting cepat tanpa error aplikasi'],
                ['kategori' => 'perangkat_lunak', 'urutan' => 4, 'kriteria_pengecekan' => 'Kestabilan Wi-Fi, Bluetooth & akses VPN/intranet', 'standar' => 'Koneksi nirkabel stabil tanpa putus'],
            ]);

            // 3. Blueprint tahap pengembangan berikutnya (Nonaktif by default)
            $pmPrinter = TemplatePm::create([
                'nama_template' => 'PM Printer',
                'kategori_aset' => 'Printer',
                'interval_bulan' => 3,
                'tanggal_mulai' => today()->toDateString(),
                'lead_hari' => 7,
                'teknisi_default_id' => $defaultTeknisiId,
                'aktif' => false,
                'keterangan' => 'Rencana template untuk pengembangan modul aset Printer pada fase berikutnya.',
            ]);
            self::seedDefaultItems($pmPrinter, [
                ['kategori' => 'perangkat_keras', 'urutan' => 1, 'kriteria_pengecekan' => 'Pembersihan roller kertas & area mekanik printhead', 'standar' => 'Bebas debu & serpihan kertas'],
                ['kategori' => 'perangkat_keras', 'urutan' => 2, 'kriteria_pengecekan' => 'Pemeriksaan level tinta/toner & nozzle check', 'standar' => 'Hasil cetak tajam tanpa garis putus'],
                ['kategori' => 'perangkat_lunak', 'urutan' => 1, 'kriteria_pengecekan' => 'Pemeriksaan antrean spooler & driver printer jaringan', 'standar' => 'Driver normal dan port cetak aktif'],
            ]);

            $pmInfra = TemplatePm::create([
                'nama_template' => 'PM Infrastruktur',
                'kategori_aset' => 'Infrastruktur',
                'interval_bulan' => 1,
                'tanggal_mulai' => today()->toDateString(),
                'lead_hari' => 7,
                'teknisi_default_id' => $defaultTeknisiId,
                'aktif' => false,
                'keterangan' => 'Rencana template untuk pengembangan modul aset Infrastruktur jaringan pada fase berikutnya.',
            ]);
            self::seedDefaultItems($pmInfra, [
                ['kategori' => 'perangkat_keras', 'urutan' => 1, 'kriteria_pengecekan' => 'Kerapihan kabel rack server, switch & kondisi UPS', 'standar' => 'Indikator normal, beban daya aman'],
                ['kategori' => 'perangkat_lunak', 'urutan' => 1, 'kriteria_pengecekan' => 'Pemeriksaan log perangkat jaringan & backup konfigurasi', 'standar' => 'Tidak ada error kritis, backup tersimpan'],
            ]);
        });
    }

    private static function seedDefaultItems(TemplatePm $template, array $items, ?int $versiId = null): void
    {
        foreach ($items as $item) {
            DaftarChecksheet::create([
                'versi_checksheet_id' => $versiId,
                'template_pm_id' => $template->template_pm_id,
                'kategori' => $item['kategori'],
                'urutan' => $item['urutan'],
                'kriteria_pengecekan' => $item['kriteria_pengecekan'],
                'standar' => $item['standar'],
                'wajib_diisi' => true,
                'status_aktif' => true,
            ]);
        }
    }

    /**
     * Ambil butir checksheet aktif sesuai template jadwal / kategori perangkat.
     */
    public static function resolveChecklistItemsForSchedule(JadwalPreventif $jadwal)
    {
        $template = $jadwal->templatePm;

        if (! $template && $jadwal->dataPc?->kategori) {
            $template = TemplatePm::where('kategori_aset', $jadwal->dataPc->kategori)
                ->where('aktif', true)
                ->orderBy('template_pm_id')
                ->first()
                ?? TemplatePm::where('kategori_aset', $jadwal->dataPc->kategori)
                    ->orderBy('template_pm_id')
                    ->first();
        }

        if ($template) {
            $items = DaftarChecksheet::where('template_pm_id', $template->template_pm_id)
                ->where('status_aktif', true)
                ->orderBy('kategori')
                ->orderBy('urutan')
                ->get();

            if ($items->isNotEmpty()) {
                return $items;
            }
        }

        return DaftarChecksheet::where('status_aktif', true)
            ->orderBy('kategori')
            ->orderBy('urutan')
            ->get();
    }

    /**
     * Hitung aset aktif non-afkir non-draft yang termasuk cakupan kategori template.
     */
    public static function eligibleAssetsForTemplate(TemplatePm $template)
    {
        if (! $template->isSupportedCategory()) {
            return collect();
        }

        return DataPc::with('karyawan')
            ->where('kategori', $template->kategori_aset)
            ->where('is_draft', false)
            ->where('status_pc', 'aktif')
            ->where(function ($u) {
                $u->whereNull('status_penggunaan')
                    ->orWhereNotIn('status_penggunaan', ['Tidak Digunakan', 'Tidak Digunakan / Afkir']);
            })
            ->orderBy('kode_inventaris')
            ->get();
    }

    /**
     * Batas awal mundur siklus berjalan berdasarkan interval template (anti-duplikat multi-periode).
     */
    public static function cycleLookbackStart(TemplatePm $template): Carbon
    {
        $interval = max(1, (int) $template->interval_bulan);
        return self::effectiveStartDate($template)
            ->copy()
            ->subMonthsNoOverflow($interval)
            ->addDays(15);
    }

    /**
     * Ambil jadwal yang mewakili siklus aktif berjalan untuk 1 unit aset sesuai interval template.
     */
    private static function findActiveCycleScheduleForAsset(DataPc $pc, TemplatePm $template): ?JadwalPreventif
    {
        $lookbackStart = self::cycleLookbackStart($template)->toDateString();

        return JadwalPreventif::where('data_pc_id', $pc->data_pc_id)
            ->where(function ($q) use ($lookbackStart) {
                $q->where('status_jadwal', '!=', 'selesai')
                    ->orWhereDate('tanggal_rencana', '>=', $lookbackStart);
            })
            ->latest('jadwal_preventif_id')
            ->first();
    }

    /**
     * Hitung jumlah perangkat pada kategori yang sudah memiliki jadwal di siklus interval saat ini.
     */
    public static function countScheduledDevices(TemplatePm $template): int
    {
        if (! $template->isSupportedCategory()) {
            return 0;
        }

        $assetIds = self::eligibleAssetsForTemplate($template)->pluck('data_pc_id');
        if ($assetIds->isEmpty()) {
            return 0;
        }

        $lookbackStart = self::cycleLookbackStart($template)->toDateString();

        return JadwalPreventif::whereIn('data_pc_id', $assetIds)
            ->where(function ($q) use ($lookbackStart) {
                $q->where('status_jadwal', '!=', 'selesai')
                    ->orWhereDate('tanggal_rencana', '>=', $lookbackStart);
            })
            ->distinct('data_pc_id')
            ->count('data_pc_id');
    }

    /**
     * Cari slot hari Jumat berikutnya yang total seluruh jadwalnya (gabungan PC + Laptop) masih < MAX_FRIDAY_QUOTA.
     *
     * @param  array<string, int>  $reservedCounts
     * @param  array<int, int>     $excludeJadwalIds
     */
    public static function allocateNextFridayDate(
        Carbon $earliestDate,
        array &$reservedCounts,
        int $maxQuota = self::MAX_FRIDAY_QUOTA,
        array $excludeJadwalIds = []
    ): Carbon {
        $candidate = $earliestDate->copy()->startOfDay();
        if (! $candidate->isFriday()) {
            $candidate = $candidate->next(Carbon::FRIDAY);
        }

        while (true) {
            $key = $candidate->toDateString();

            if (! array_key_exists($key, $reservedCounts)) {
                $reservedCounts[$key] = JadwalPreventif::whereDate('tanggal_rencana', $key)
                    ->when(! empty($excludeJadwalIds), fn ($q) => $q->whereNotIn('jadwal_preventif_id', $excludeJadwalIds))
                    ->count();
            }

            if ($reservedCounts[$key] < $maxQuota) {
                $reservedCounts[$key]++;
                return $candidate;
            }

            $candidate->addWeek();
        }
    }

    /**
     * Terbitkan atau sebar jadwal setiap hari Jumat (maks 3 unit gabungan PC + Laptop/hari).
     *
     * @return array{created: int, updated: int, skipped: int}
     */
    public static function syncSchedules(TemplatePm $template, ?int $actorId = null, bool $distributeWeekly = false): array
    {
        if (! $template->aktif || ! $template->isSupportedCategory()) {
            return ['created' => 0, 'updated' => 0, 'skipped' => 0];
        }

        $assets = self::eligibleAssetsForTemplate($template);
        if ($assets->isEmpty()) {
            return ['created' => 0, 'updated' => 0, 'skipped' => 0];
        }

        $teknisiId = self::resolveTeknisiId($template);
        if (! $teknisiId) {
            return ['created' => 0, 'updated' => 0, 'skipped' => $assets->count()];
        }

        $baseDate = self::effectiveStartDate($template);
        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($template, $assets, $teknisiId, $actorId, $distributeWeekly, $baseDate, &$created, &$updated, &$skipped) {
            $existingMap = [];
            $excludeIds = [];

            foreach ($assets as $pc) {
                $existing = self::findActiveCycleScheduleForAsset($pc, $template);
                $existingMap[$pc->data_pc_id] = $existing;
                if ($distributeWeekly && $existing && in_array($existing->status_jadwal, ['terjadwal', 'menunggu_konfirmasi_karyawan'], true)) {
                    $excludeIds[] = $existing->jadwal_preventif_id;
                }
            }

            $reservedCounts = [];

            foreach ($assets as $pc) {
                $existing = $existingMap[$pc->data_pc_id] ?? null;

                if ($existing) {
                    if ($distributeWeekly && in_array($existing->status_jadwal, ['terjadwal', 'menunggu_konfirmasi_karyawan'], true)) {
                        $targetDate = self::allocateNextFridayDate($baseDate, $reservedCounts, self::MAX_FRIDAY_QUOTA, $excludeIds);
                        $oldDate = $existing->tanggal_rencana?->format('Y-m-d');
                        $newDate = $targetDate->toDateString();

                        $existing->update([
                            'template_pm_id' => $template->template_pm_id,
                            'tanggal_rencana' => $newDate,
                            'tahun' => (int) $targetDate->format('Y'),
                        ]);

                        if ($oldDate !== $newDate) {
                            RiwayatStatusPreventif::create([
                                'jadwal_preventif_id' => $existing->jadwal_preventif_id,
                                'status_sebelumnya' => $existing->status_jadwal,
                                'status_baru' => $existing->status_jadwal,
                                'diubah_oleh' => $actorId ?: $teknisiId,
                                'keterangan' => "Penyelarasan jadwal Jumat (maks 3 unit/hari) via {$template->nama_template}: {$oldDate} -> {$newDate}.",
                            ]);
                        }
                        $updated++;
                    } else {
                        $skipped++;
                    }
                    continue;
                }

                $minDate = $baseDate->copy();
                if ($pc->karyawan_penanggung_jawab_id && $minDate->lt(today()->addDays(2))) {
                    $minDate = today()->addDays(2);
                }

                $targetDate = self::allocateNextFridayDate($minDate, $reservedCounts, self::MAX_FRIDAY_QUOTA, $excludeIds);

                JadwalPreventif::createWithInitialTracking(
                    $pc,
                    (int) $targetDate->format('Y'),
                    $targetDate->toDateString(),
                    (int) $teknisiId,
                    $actorId ?: (int) $teknisiId,
                    "Jadwal otomatis dari Master Template {$template->nama_template} (Jumat maks " . self::MAX_FRIDAY_QUOTA . " unit, interval {$template->interval_bulan} bln).",
                    $template->template_pm_id
                );

                $created++;
            }
        });

        NotificationService::clearCache();

        return ['created' => $created, 'updated' => $updated, 'skipped' => $skipped];
    }

    /**
     * Auto-jadwalkan satu unit PC / Laptop baru ke slot Jumat berikutnya dengan batas 3 unit gabungan (PC + Laptop) per hari.
     */
    public static function scheduleSingleNewAsset(DataPc $pc, ?int $actorId = null): ?JadwalPreventif
    {
        if ($pc->is_draft || $pc->status_pc !== 'aktif') {
            return null;
        }

        if (! in_array($pc->kategori, TemplatePm::SUPPORTED_CATEGORIES, true)) {
            return null;
        }

        if (in_array($pc->status_penggunaan, ['Tidak Digunakan', 'Tidak Digunakan / Afkir'], true)) {
            return null;
        }

        self::ensureDefaultTemplates();

        $template = TemplatePm::where('kategori_aset', $pc->kategori)
            ->where('aktif', true)
            ->orderBy('template_pm_id')
            ->first();

        if (! $template) {
            return null;
        }

        // Hindari duplikasi bila unit sudah memiliki jadwal aktif yang belum selesai
        $hasPending = JadwalPreventif::where('data_pc_id', $pc->data_pc_id)
            ->where('status_jadwal', '!=', 'selesai')
            ->exists();

        if ($hasPending) {
            return null;
        }

        $teknisiId = self::resolveTeknisiId($template);
        if (! $teknisiId) {
            return null;
        }

        $minDate = self::effectiveStartDate($template);
        if ($pc->karyawan_penanggung_jawab_id && $minDate->lt(today()->addDays(2))) {
            $minDate = today()->addDays(2);
        }

        $reservedCounts = [];
        $slotFriday = self::allocateNextFridayDate($minDate, $reservedCounts, self::MAX_FRIDAY_QUOTA);

        $jadwal = JadwalPreventif::createWithInitialTracking(
            $pc,
            (int) $slotFriday->format('Y'),
            $slotFriday->toDateString(),
            (int) $teknisiId,
            $actorId ?: (int) $teknisiId,
            "Jadwal otomatis aset baru ({$template->nama_template} · slot Jumat maks " . self::MAX_FRIDAY_QUOTA . " unit).",
            $template->template_pm_id
        );

        NotificationService::clearCache();

        return $jadwal;
    }

    public static function effectiveStartDate(TemplatePm $template): Carbon
    {
        $mulai = $template->tanggal_mulai ? $template->tanggal_mulai->copy()->startOfDay() : today();
        return $mulai->lt(today()) ? today() : $mulai;
    }

    private static function resolveTeknisiId(TemplatePm $template): ?int
    {
        return $template->teknisi_default_id
            ?: AkunPengguna::where('peran', 'teknisi')->where('status_akun', 'aktif')->value('akun_pengguna_id')
            ?: AkunPengguna::where('status_akun', 'aktif')->value('akun_pengguna_id');
    }
}
