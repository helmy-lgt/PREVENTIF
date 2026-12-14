<?php

namespace App\Services;

use App\Models\DataKerusakan;
use App\Models\DataPc;
use App\Models\FormulirPreventif;
use App\Models\HasilChecksheet;
use Illuminate\Support\Collection;

/**
 * Service SPK Penilaian Kondisi PC menggunakan Metode Weighted Product (WP)
 * Berlandaskan Standar Internasional ISO 55001:2024 (Asset Management Decision-Making).
 *
 * 4 Pilar Standar Pengelolaan Aset (Skala 5 Terbaik s/d 1 Terendah):
 * 1. Kualitas Pemeliharaan -> C1: Hasil Checksheet Preventif (Bobot 0.30)
 * 2. Keandalan Operasional -> C2: Bebas Kerusakan / Reliability (Bobot 0.25)
 * 3. Ketersediaan Sistem   -> C3: Bebas Downtime / Availability (Bobot 0.25)
 * 4. Kebugaran Siklus Usia -> C4: Kebugaran Usia PC (Bobot 0.20)
 */
class WeightedProductService
{
    public const WEIGHT_C1 = 0.30; // Kualitas Preventif
    public const WEIGHT_C2 = 0.25; // Keandalan (Bebas Kerusakan)
    public const WEIGHT_C3 = 0.25; // Ketersediaan (Bebas Downtime)
    public const WEIGHT_C4 = 0.20; // Kebugaran Usia PC

    /**
     * Hitung nilai WP untuk seluruh PC atau koleksi PC tertentu.
     *
     * @param Collection|null $pcCollection
     * @return array
     */
    public function evaluateAll(?Collection $pcCollection = null): array
    {
        $pcs = $pcCollection ?: DataPc::with([
            'karyawan',
            'kerusakan',
            'formulirPreventif.hasilChecksheet',
        ])
            ->whereIn('status_pc', ['aktif', 'rusak'])
            ->where(function ($u) {
                $u->whereNull('status_penggunaan')
                    ->orWhereNotIn('status_penggunaan', ['Tidak Digunakan', 'Tidak Digunakan / Afkir']);
            })
            ->orderBy('kode_inventaris')
            ->get();

        if ($pcs->isEmpty()) {
            return [
                'items' => collect(),
                'sum_vector_s' => 0,
                'summary' => [
                    'total' => 0,
                    'prima' => 0,
                    'baik' => 0,
                    'perhatian' => 0,
                    'kritis' => 0,
                ],
                'weights' => [
                    'c1' => self::WEIGHT_C1,
                    'c2' => self::WEIGHT_C2,
                    'c3' => self::WEIGHT_C3,
                    'c4' => self::WEIGHT_C4,
                ],
            ];
        }

        // Hitung nilai kriteria mentah dan skala (1-5) serta Vektor S untuk tiap PC
        $evaluations = [];
        $sumVectorS = 0.0;

        // Nilai acuan teoritis ideal untuk konversi skor kesehatan 0 - 100%
        // Skala terstandar: 5 = Terbaik (Optimal), 1 = Terendah (Kritis)
        // S_best : C1=5, C2=5, C3=5, C4=5 => 5^0.30 * 5^0.25 * 5^0.25 * 5^0.20 = 5^1.0 = 5.0
        // S_worst: C1=1, C2=1, C3=1, C4=1 => 1^0.30 * 1^0.25 * 1^0.25 * 1^0.20 = 1^1.0 = 1.0
        $sIdealBest = 5.0;
        $sIdealWorst = 1.0;
        $sRange = 4.0;

        foreach ($pcs as $pc) {
            $metrics = $this->calculateRawMetrics($pc);
            $ratings = $this->convertToRatingScale($metrics);

            // Rumus Vektor S: S_i = (C1)^0.30 * (C2)^0.25 * (C3)^0.25 * (C4)^0.20
            $sC1 = pow($ratings['c1'], self::WEIGHT_C1);
            $sC2 = pow($ratings['c2'], self::WEIGHT_C2);
            $sC3 = pow($ratings['c3'], self::WEIGHT_C3);
            $sC4 = pow($ratings['c4'], self::WEIGHT_C4);
            $vectorS = $sC1 * $sC2 * $sC3 * $sC4;

            $sumVectorS += $vectorS;

            // Indeks kesehatan absolut 0 - 100%
            $healthScore = round(max(0, min(100, (($vectorS - $sIdealWorst) / $sRange) * 100)), 1);

            $hasPreventif = $metrics['c1_raw']['has_preventif'];
            $status = $this->determineStatus($healthScore, $hasPreventif);

            $evaluations[] = [
                'pc' => $pc,
                'data_pc_id' => $pc->data_pc_id,
                'kode_inventaris' => $pc->kode_inventaris,
                'nama_pc' => $pc->nama_pc,
                'departemen' => $pc->departemen ?: ($pc->karyawan?->departemen ?? '-'),
                'karyawan' => $pc->karyawan?->nama_karyawan ?? 'Belum ada PIC',
                'has_preventif' => $hasPreventif,
                'metrics' => $metrics,
                'ratings' => $ratings,
                'components_s' => [
                    'c1' => round($sC1, 4),
                    'c2' => round($sC2, 4),
                    'c3' => round($sC3, 4),
                    'c4' => round($sC4, 4),
                ],
                'vector_s' => $vectorS,
                'vector_v' => 0, // Akan dihitung setelah sumVectorS didapat
                'health_score' => $healthScore,
                'status' => $status,
                'rekomendasi' => $status['rekomendasi'],
                'perlu_peremajaan' => $status['perlu_peremajaan'],
            ];
        }

        // Hitung Vektor V (V_i = S_i / sum(S)) dan urutkan ranking
        $summary = [
            'total' => count($evaluations),
            'prima' => 0,
            'baik' => 0,
            'perhatian' => 0,
            'kritis' => 0,
        ];

        foreach ($evaluations as &$item) {
            $item['vector_v'] = $sumVectorS > 0 ? round($item['vector_s'] / $sumVectorS, 6) : 0;
            $item['vector_s_formatted'] = round($item['vector_s'], 4);

            $kategoriKey = $item['status']['key'];
            if (isset($summary[$kategoriKey])) {
                $summary[$kategoriKey]++;
            }
        }
        unset($item);

        // Urutkan dari ranking terbaik (Vector V tertinggi) ke terendah
        $sorted = collect($evaluations)->sortByDesc('vector_v')->values();

        // Berikan nomor peringkat (rank)
        $rank = 1;
        $sorted = $sorted->map(function ($item) use (&$rank) {
            $item['rank'] = $rank++;
            return $item;
        });

        return [
            'items' => $sorted,
            'sum_vector_s' => round($sumVectorS, 4),
            'summary' => $summary,
            'weights' => [
                'c1' => self::WEIGHT_C1,
                'c2' => self::WEIGHT_C2,
                'c3' => self::WEIGHT_C3,
                'c4' => self::WEIGHT_C4,
            ],
        ];
    }

    /**
     * Hitung evaluasi untuk satu PC tertentu secara spesifik.
     *
     * @param DataPc $pc
     * @return array
     */
    public function evaluateSingle(DataPc $pc): array
    {
        $all = $this->evaluateAll();
        $match = $all['items']->firstWhere('data_pc_id', $pc->data_pc_id);

        if ($match) {
            return $match;
        }

        // Fallback jika PC belum ada dalam evaluasi masal
        $metrics = $this->calculateRawMetrics($pc);
        $ratings = $this->convertToRatingScale($metrics);

        $sC1 = pow($ratings['c1'], self::WEIGHT_C1);
        $sC2 = pow($ratings['c2'], self::WEIGHT_C2);
        $sC3 = pow($ratings['c3'], self::WEIGHT_C3);
        $sC4 = pow($ratings['c4'], self::WEIGHT_C4);
        $vectorS = $sC1 * $sC2 * $sC3 * $sC4;

        $sIdealBest = 5.0;
        $sIdealWorst = 1.0;
        $sRange = 4.0;

        $healthScore = round(max(0, min(100, (($vectorS - $sIdealWorst) / $sRange) * 100)), 1);
        $hasPreventif = $metrics['c1_raw']['has_preventif'];
        $status = $this->determineStatus($healthScore, $hasPreventif);

        return [
            'pc' => $pc,
            'data_pc_id' => $pc->data_pc_id,
            'kode_inventaris' => $pc->kode_inventaris,
            'nama_pc' => $pc->nama_pc,
            'departemen' => $pc->departemen ?: ($pc->karyawan?->departemen ?? '-'),
            'karyawan' => $pc->karyawan?->nama_karyawan ?? 'Belum ada PIC',
            'has_preventif' => $hasPreventif,
            'metrics' => $metrics,
            'ratings' => $ratings,
            'components_s' => [
                'c1' => round($sC1, 4),
                'c2' => round($sC2, 4),
                'c3' => round($sC3, 4),
                'c4' => round($sC4, 4),
            ],
            'vector_s' => $vectorS,
            'vector_s_formatted' => round($vectorS, 4),
            'vector_v' => 1.0,
            'rank' => 1,
            'health_score' => $healthScore,
            'status' => $status,
            'rekomendasi' => $status['rekomendasi'],
            'perlu_peremajaan' => $status['perlu_peremajaan'],
        ];
    }

    /**
     * Kumpulkan metrik data mentah dari database.
     */
    protected function calculateRawMetrics(DataPc $pc): array
    {
        // 1. C1 - Checksheet Preventif Terakhir
        if ($pc->relationLoaded('formulirPreventif')) {
            $latestFormulir = $pc->formulirPreventif->sortByDesc('tanggal_preventif')->first();
        } else {
            $latestFormulir = FormulirPreventif::where('data_pc_id', $pc->data_pc_id)
                ->latest('tanggal_preventif')
                ->first();
        }

        $passRate = null;
        $kondisiPreventif = null;

        if ($latestFormulir) {
            $kondisiPreventif = $latestFormulir->kondisi_setelah_preventif;
            if ($latestFormulir->relationLoaded('hasilChecksheet')) {
                $items = $latestFormulir->hasilChecksheet;
            } else {
                $items = HasilChecksheet::where('formulir_preventif_id', $latestFormulir->formulir_preventif_id)->get();
            }
            if ($items->isNotEmpty()) {
                $passed = $items->where('kondisi_sesudah', 'baik')->count();
                $passRate = round(($passed / $items->count()) * 100, 1);
            } else {
                $passRate = $kondisiPreventif === 'berfungsi_normal' ? 95.0 : 60.0;
            }
        }

        // 2. C2 - Frekuensi Kerusakan (abaikan tiket yang dibatalkan)
        if ($pc->relationLoaded('kerusakan')) {
            $kerusakanList = $pc->kerusakan->where('status_kerusakan', '!=', 'dibatalkan');
        } else {
            $kerusakanList = DataKerusakan::where('data_pc_id', $pc->data_pc_id)
                ->where('status_kerusakan', '!=', 'dibatalkan')
                ->get();
        }
        $troubleCount = $kerusakanList->count();

        // 3. C3 - Total Durasi Downtime (Waktu Terhenti Akibat Gangguan PC)
        $totalDowntimeHours = 0.0;
        foreach ($kerusakanList as $k) {
            $start = $k->tanggal_lapor;
            if (! $start) {
                continue;
            }
            $end = $k->status_kerusakan === 'selesai'
                ? ($k->tanggal_selesai ?: $k->updated_at)
                : now();
            if ($end) {
                $minutes = $end->greaterThan($start) ? $start->diffInMinutes($end) : 0;
                $hours = max(0.5, round($minutes / 60, 1));
                $totalDowntimeHours += $hours;
            }
        }
        $totalDowntimeDays = round($totalDowntimeHours / 24, 1);
        $formattedDowntime = $totalDowntimeHours > 0
            ? ($totalDowntimeHours < 24 ? "{$totalDowntimeHours} Jam" : "{$totalDowntimeDays} Hari ({$totalDowntimeHours} Jam)")
            : '0 Jam';

        // 4. C4 - Usia Pakai Aset (Tahun)
        $tglAcuan = $pc->tanggal_beli ?: ($pc->tanggal_perolehan ?: $pc->created_at);
        $ageYears = 1.0;
        $ageFormatted = '1 Tahun';
        $ageFormattedShort = '1 Th';
        $tglBeliFormatted = '-';

        if ($tglAcuan) {
            $tglBeliFormatted = $tglAcuan->translatedFormat('d M Y');
            $days = abs($tglAcuan->diffInDays(now()));
            $ageYears = round($days / 365.25, 1);
            $years = (int) $tglAcuan->diffInYears(now());
            $months = (int) ($tglAcuan->diffInMonths(now()) % 12);
            $ageYearsIndo = str_replace('.', ',', (string) $ageYears);

            if ($years >= 1) {
                if ($months > 0) {
                    $ageFormatted = "{$ageYearsIndo} Tahun ({$years} Tahun {$months} Bulan)";
                    $ageFormattedShort = "{$ageYearsIndo} Th ({$years}th {$months}bln)";
                } else {
                    $ageFormatted = "{$years} Tahun";
                    $ageFormattedShort = "{$years} Th";
                }
            } elseif ($months >= 1) {
                $ageFormatted = "{$months} Bulan ({$ageYearsIndo} Tahun)";
                $ageFormattedShort = "{$months} Bln";
            } else {
                $daysCount = (int) max(1, $days);
                $ageFormatted = "{$daysCount} Hari (< 1 Bulan)";
                $ageFormattedShort = "{$daysCount} Hari";
            }
        }

        return [
            'c1_raw' => [
                'has_preventif' => $latestFormulir !== null,
                'nomor_dokumen' => $latestFormulir?->nomor_dokumen,
                'tanggal_preventif' => $latestFormulir?->tanggal_preventif?->translatedFormat('d M Y'),
                'kondisi' => $kondisiPreventif,
                'pass_rate' => $passRate,
            ],
            'c2_raw' => [
                'trouble_count' => $troubleCount,
            ],
            'c3_raw' => [
                'total_hours' => $totalDowntimeHours,
                'total_days' => $totalDowntimeDays,
                'formatted' => $formattedDowntime,
            ],
            'c4_raw' => [
                'age_years' => $ageYears,
                'age_formatted' => $ageFormatted,
                'age_formatted_short' => $ageFormattedShort,
                'tanggal_beli' => $tglBeliFormatted,
            ],
        ];
    }

    /**
     * Konversi metrik mentah ke Skala Rating 1 - 5 (Sesuai Aturan WP).
     */
    protected function convertToRatingScale(array $metrics): array
    {
        // C1: Hasil Checksheet Preventif (Benefit, 1-5)
        $c1Data = $metrics['c1_raw'];
        if (! $c1Data['has_preventif']) {
            // Belum pernah diperiksa: belum terbukti Prima, wajib pemeriksaan preventif awal
            $c1Rating = 2;
            $c1Desc = 'Belum ada riwayat checksheet (Perlu inspeksi preventif awal)';
        } else {
            $rate = $c1Data['pass_rate'] ?? 80;
            $kondisi = $c1Data['kondisi'];

            if ($kondisi === 'berfungsi_normal' && $rate >= 90) {
                $c1Rating = 5; // Sangat Baik
                $c1Desc = "Lolos checksheet {$rate}% (Kondisi prima & optimal)";
            } elseif ($kondisi === 'berfungsi_normal' && $rate >= 75) {
                $c1Rating = 4; // Baik
                $c1Desc = "Lolos checksheet {$rate}% (Perlu pembersihan ringan)";
            } elseif ($rate >= 60) {
                $c1Rating = 3; // Cukup
                $c1Desc = "Lolos checksheet {$rate}% (Ada catatan penyesuaian)";
            } elseif ($rate >= 40) {
                $c1Rating = 2; // Kurang
                $c1Desc = "Lolos checksheet {$rate}% (Komponen bermasalah)";
            } else {
                $c1Rating = 1; // Buruk
                $c1Desc = "Gagal uji checksheet ({$rate}%) / Tidak stabil";
            }
        }

        // C2: Frekuensi Kerusakan (1 - 5, 5 = Terbaik / Bebas Gangguan)
        $trouble = $metrics['c2_raw']['trouble_count'];
        if ($trouble === 0) {
            $c2Rating = 5; // Sangat Baik (0 insiden)
            $c2Desc = '0 insiden (Tidak pernah mengalami kerusakan)';
        } elseif ($trouble === 1) {
            $c2Rating = 4; // Baik
            $c2Desc = 'Pernah 1 kali gangguan (Keandalan baik)';
        } elseif ($trouble === 2) {
            $c2Rating = 3; // Cukup
            $c2Desc = 'Pernah 2 kali gangguan (Keandalan cukup)';
        } elseif ($trouble <= 4) {
            $c2Rating = 2; // Kurang
            $c2Desc = "Pernah {$trouble} kali gangguan (Kerap bermasalah)";
        } else {
            $c2Rating = 1; // Kritis
            $c2Desc = "Pernah {$trouble} kali gangguan (Sangat sering trouble)";
        }

        // C3: Durasi Downtime / Waktu Terhenti (1 - 5, 5 = Terbaik / 0 Jam Downtime)
        $hours = $metrics['c3_raw']['total_hours'] ?? 0.0;
        $days = $metrics['c3_raw']['total_days'] ?? 0.0;
        $formattedHours = str_replace('.', ',', (string) $hours);
        if ($hours <= 0) {
            $c3Rating = 5; // Sangat Baik (0 Jam)
            $c3Desc = '0 Jam (Operasional tanpa henti / bebas downtime)';
        } elseif ($hours <= 8.0) {
            $c3Rating = 4; // Baik (Tertangani cepat dalam ≤ 8 jam kerja)
            $c3Desc = "Penanganan cepat ≤ 8 jam ({$formattedHours} jam terhenti)";
        } elseif ($hours <= 24.0) {
            $c3Rating = 3; // Cukup (8 - 24 jam)
            $c3Desc = "Terhenti moderat 8 - 24 jam ({$formattedHours} jam)";
        } elseif ($hours <= 72.0) {
            $c3Rating = 2; // Kurang (1 - 3 hari)
            $c3Desc = "Terhenti cukup lama 1 - 3 hari ({$days} hari)";
        } else {
            $c3Rating = 1; // Kritis (> 3 hari)
            $c3Desc = "Downtime kritis mangkrak > 3 hari ({$days} hari)";
        }

        // C4: Usia Pakai Aset (1 - 5, 5 = Terbaik / Generasi Baru)
        $age = $metrics['c4_raw']['age_years'];
        $ageIndo = str_replace('.', ',', (string) $age);
        if ($age < 2.0) {
            $c4Rating = 5; // Sangat Baik
            $c4Desc = "Generasi baru & prima (< 2 tahun, terhitung {$ageIndo} th)";
        } elseif ($age < 3.0) {
            $c4Rating = 4; // Baik
            $c4Desc = "Masa produktif prima (2 - 3 tahun, terhitung {$ageIndo} th)";
        } elseif ($age < 4.0) {
            $c4Rating = 3; // Cukup
            $c4Desc = "Masa produktif menengah (3 - 4 tahun, terhitung {$ageIndo} th)";
        } elseif ($age < 5.0) {
            $c4Rating = 2; // Kurang
            $c4Desc = "Mendekati batas depresiasi (4 - 5 tahun, terhitung {$ageIndo} th)";
        } else {
            $c4Rating = 1; // Kritis
            $c4Desc = "Usang / lewat umur teknis (≥ 5 tahun, terhitung {$ageIndo} th)";
        }

        return [
            'c1' => $c1Rating,
            'c1_desc' => $c1Desc,
            'c2' => $c2Rating,
            'c2_desc' => $c2Desc,
            'c3' => $c3Rating,
            'c3_desc' => $c3Desc,
            'c4' => $c4Rating,
            'c4_desc' => $c4Desc,
        ];
    }

    /**
     * Klasifikasikan status kondisi dan rekomendasi berdasarkan indeks kesehatan (0 - 100%).
     */
    protected function determineStatus(float $score, bool $hasPreventif = true): array
    {
        if ($score >= 80.0 && $hasPreventif) {
            return [
                'key' => 'prima',
                'label' => 'Kondisi Prima',
                'badge' => 'badge-success',
                'badge_style' => 'background:#d1fae5;color:#065f46;border:1px solid #a7f3d0',
                'color' => '#10b981',
                'rekomendasi' => 'Komputer siap operasional penuh. Lanjutkan siklus preventive maintenance rutin sesuai jadwal.',
                'perlu_peremajaan' => false,
            ];
        }

        if ($score >= 60.0) {
            return [
                'key' => 'baik',
                'label' => $hasPreventif ? 'Kondisi Baik' : 'Belum Preventif (Baik)',
                'badge' => 'badge-info',
                'badge_style' => 'background:#e0f2fe;color:#0369a1;border:1px solid #bae6fd',
                'color' => '#0284c7',
                'rekomendasi' => $hasPreventif
                    ? 'Kondisi stabil normal. Lakukan pembersihan berkala dan optimasi berkas sistem operasi.'
                    : 'Unit belum pernah menjalani preventive maintenance. Jadwalkan pemeriksaan awal untuk memvalidasi kondisi Prima.',
                'perlu_peremajaan' => false,
            ];
        }

        if ($score >= 40.0) {
            return [
                'key' => 'perhatian',
                'label' => 'Perlu Perhatian',
                'badge' => 'badge-warning',
                'badge_style' => 'background:#fef3c7;color:#92400e;border:1px solid #fde68a',
                'color' => '#d97706',
                'rekomendasi' => 'Mulai rentan gangguan. Perlu pemantauan intensif, evaluasi thermal paste, pendingin, dan kesehatan storage.',
                'perlu_peremajaan' => false,
            ];
        }

        return [
            'key' => 'kritis',
            'label' => 'Kritis / Butuh Peremajaan',
            'badge' => 'badge-danger',
            'badge_style' => 'background:#fee2e2;color:#991b1b;border:1px solid #fecaca',
            'color' => '#dc2626',
            'rekomendasi' => 'Kondisi kritis / usia usang / boros sparepart. Direkomendasikan untuk penggantian/peremajaan unit baru (ISO 55001:2024 Predictive Action).',
            'perlu_peremajaan' => true,
        ];
    }
}

