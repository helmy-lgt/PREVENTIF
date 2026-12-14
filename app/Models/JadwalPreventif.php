<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JadwalPreventif extends Model
{
    public const OVERDUE_CHECK_STATUSES = [
        'terjadwal',
        'menunggu_konfirmasi_karyawan',
        'tidak_tersedia',
        'menunggu_penjadwalan_ulang',
    ];

    protected $table = 'jadwal_preventif';
    protected $primaryKey = 'jadwal_preventif_id';

    protected $fillable = [
        'data_pc_id',
        'template_pm_id',
        'tahun',
        'periode_ke',
        'tanggal_rencana',
        'tanggal_realisasi',
        'teknisi_id',
        'status_jadwal',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_rencana' => 'date',
        'tanggal_realisasi' => 'date',
    ];

    public function dataPc(): BelongsTo
    {
        return $this->belongsTo(DataPc::class, 'data_pc_id', 'data_pc_id');
    }

    public function templatePm(): BelongsTo
    {
        return $this->belongsTo(TemplatePm::class, 'template_pm_id', 'template_pm_id');
    }

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(AkunPengguna::class, 'teknisi_id', 'akun_pengguna_id');
    }

    public function formulir(): HasOne
    {
        return $this->hasOne(FormulirPreventif::class, 'jadwal_preventif_id', 'jadwal_preventif_id');
    }

    public function konfirmasiTerakhir(): HasOne
    {
        return $this->hasOne(KonfirmasiKaryawan::class, 'jadwal_preventif_id', 'jadwal_preventif_id')->latestOfMany('konfirmasi_karyawan_id');
    }

    public function konfirmasiKaryawan(): HasMany
    {
        return $this->hasMany(KonfirmasiKaryawan::class, 'jadwal_preventif_id', 'jadwal_preventif_id');
    }

    public function riwayatPenjadwalan(): HasMany
    {
        return $this->hasMany(RiwayatPenjadwalan::class, 'jadwal_preventif_id', 'jadwal_preventif_id');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusPreventif::class, 'jadwal_preventif_id', 'jadwal_preventif_id');
    }

    public static function syncOverdueSchedules(): int
    {
        return self::whereIn('status_jadwal', self::OVERDUE_CHECK_STATUSES)
            ->whereDate('tanggal_rencana', '<', today())
            ->update(['status_jadwal' => 'terlambat']);
    }

    public static function createWithInitialTracking(
        DataPc $pc,
        int $tahun,
        string $tanggalRencana,
        int $teknisiId,
        ?int $actorId = null,
        ?string $keterangan = null,
        ?int $templatePmId = null,
        ?int $periodeKe = null
    ): self {
        $statusAwal = $pc->karyawan_penanggung_jawab_id ? 'menunggu_konfirmasi_karyawan' : 'terjadwal';
        $nextPeriode = $periodeKe ?? ((int) (self::where('data_pc_id', $pc->data_pc_id)->where('tahun', $tahun)->max('periode_ke') ?? 0) + 1);

        $jadwal = self::create([
            'data_pc_id' => $pc->data_pc_id,
            'template_pm_id' => $templatePmId,
            'tahun' => $tahun,
            'periode_ke' => max(1, $nextPeriode),
            'tanggal_rencana' => $tanggalRencana,
            'teknisi_id' => $teknisiId,
            'status_jadwal' => $statusAwal,
            'keterangan' => $keterangan,
        ]);

        if ($pc->karyawan_penanggung_jawab_id) {
            KonfirmasiKaryawan::create([
                'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                'data_karyawan_id' => $pc->karyawan_penanggung_jawab_id,
                'nama_pic' => $pc->karyawan?->nama_karyawan,
                'status_konfirmasi' => 'menunggu',
                'token_qr' => 'QR-KONF-' . str()->upper(str()->random(10)),
            ]);
        }

        RiwayatStatusPreventif::create([
            'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
            'status_sebelumnya' => null,
            'status_baru' => $statusAwal,
            'diubah_oleh' => $actorId ?: $teknisiId,
            'keterangan' => $keterangan ?: "Jadwal preventif {$pc->kode_inventaris} tahun {$tahun} dibuat.",
        ]);

        return $jadwal;
    }

    public static function badgeClass(string $status): string
    {
        return match ($status) {
            'selesai' => 'badge-success',
            'terlambat', 'ditolak', 'tidak_tersedia' => 'badge-danger',
            'siap_diperiksa', 'dalam_pemeriksaan', 'menunggu_validasi_karyawan', 'menunggu_validasi_ketua_it' => 'badge-info',
            default => 'badge-warning',
        };
    }

    public static function labelStatus(string $status): string
    {
        return match ($status) {
            'terjadwal' => 'Terjadwal',
            'menunggu_konfirmasi_karyawan' => 'Menunggu Konfirmasi Karyawan',
            'siap_diperiksa' => 'Siap Diperiksa',
            'tidak_tersedia' => 'Tidak Tersedia',
            'menunggu_penjadwalan_ulang' => 'Menunggu Penjadwalan Ulang',
            'terlambat' => 'Terlambat',
            'dalam_pemeriksaan' => 'Dalam Pemeriksaan',
            'menunggu_validasi_karyawan' => 'Menunggu Validasi Karyawan',
            'menunggu_validasi_ketua_it' => 'Menunggu Validasi Koor IT',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak (Periksa Ulang)',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    public function getSlaInfoAttribute(): array
    {
        $isDone = $this->status_jadwal === 'selesai';
        $isRescheduled = $this->relationLoaded('riwayatPenjadwalan') 
            ? $this->riwayatPenjadwalan->isNotEmpty() 
            : $this->riwayatPenjadwalan()->exists();

        if ($isDone && $this->tanggal_realisasi) {
            $diffDays = $this->tanggal_rencana->diffInDays($this->tanggal_realisasi, false);
            if ($diffDays <= 0) {
                return [
                    'key' => 'met',
                    'label' => 'Tepat Waktu',
                    'full_label' => 'Tepat Waktu (Memenuhi SLA)',
                    'badge' => 'badge-success',
                    'badge_style' => 'background:#d1fae5;color:#065f46;border:1px solid #a7f3d0',
                    'is_met' => true,
                    'note' => $isRescheduled ? 'Tepat waktu (Jadwal baru)' : 'Tepat waktu',
                ];
            } else {
                return [
                    'key' => 'breached',
                    'label' => "Terlambat {$diffDays} hr",
                    'full_label' => "Terlambat {$diffDays} hari (Lewat SLA)",
                    'badge' => 'badge-danger',
                    'badge_style' => 'background:#fee2e2;color:#991b1b;border:1px solid #fecaca',
                    'is_met' => false,
                    'note' => "Lewat SLA {$diffDays} hari",
                ];
            }
        }

        if ($this->status_jadwal === 'terlambat' || (! $isDone && $this->tanggal_rencana < today())) {
            $overdueDays = max(1, (int) $this->tanggal_rencana->diffInDays(today()));
            return [
                'key' => 'overdue',
                'label' => "Lewat {$overdueDays} hr",
                'full_label' => "Terlambat {$overdueDays} hari (Lewat SLA)",
                'badge' => 'badge-danger',
                'badge_style' => 'background:#fee2e2;color:#991b1b;border:1px solid #fecaca',
                'is_met' => false,
                'note' => "Belum selesai (Lewat {$overdueDays} hari)",
            ];
        }

        return [
            'key' => 'on_track',
            'label' => 'On-Track',
            'full_label' => 'Dalam Jadwal (On-Track)',
            'badge' => 'badge-neutral plain',
            'badge_style' => 'background:#f1f5f9;color:#475569;border:1px solid #e2e8f0',
            'is_met' => true,
            'note' => $isRescheduled ? 'Menunggu tanggal baru' : 'Menunggu jadwal',
        ];
    }

    public static function calculateSlaMetrics(?int $year = null): array
    {
        $query = static::with('riwayatPenjadwalan');
        if ($year) {
            $query->where('tahun', $year);
        }

        $schedules = $query->get();
        $dueCount = 0;
        $onTimeCount = 0;
        $breachedCount = 0;
        $rescheduledCount = 0;

        foreach ($schedules as $sch) {
            if ($sch->riwayatPenjadwalan->isNotEmpty()) {
                $rescheduledCount++;
            }

            $info = $sch->sla_info;
            if ($info['key'] === 'met') {
                $dueCount++;
                $onTimeCount++;
            } elseif (in_array($info['key'], ['breached', 'overdue'], true)) {
                $dueCount++;
                $breachedCount++;
            }
        }

        $rate = $dueCount > 0 ? round(($onTimeCount / $dueCount) * 100, 1) : 0.0;

        return [
            'total_schedules' => $schedules->count(),
            'due_count' => $dueCount,
            'on_time_count' => $onTimeCount,
            'breached_count' => $breachedCount,
            'rescheduled_count' => $rescheduledCount,
            'sla_rate' => $rate,
            'sla_rate_formatted' => preg_replace('/,0$/', '', number_format($rate, 1, ',', '.')),
            'is_met' => $dueCount > 0 && $rate >= 90.0,
        ];
    }
}

