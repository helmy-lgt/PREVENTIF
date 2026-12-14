<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataKerusakan extends Model
{
    protected $table = 'data_kerusakan';
    protected $primaryKey = 'data_kerusakan_id';

    protected $fillable = [
        'nomor_laporan',
        'data_pc_id',
        'pelapor_karyawan_id',
        'teknisi_id',
        'tanggal_lapor',
        'kategori_kerusakan',
        'tingkat_urgensi',
        'judul_kerusakan',
        'deskripsi_kerusakan',
        'penyebab_kerusakan',
        'tindakan_perbaikan',
        'status_kerusakan',
        'tanggal_selesai',
        'biaya_perbaikan',
        'akibat_keterlambatan_preventif',
        'rekomendasi',
        'foto_kerusakan',
    ];

    protected $casts = [
        'tanggal_lapor' => 'datetime',
        'tanggal_selesai' => 'datetime',
        'biaya_perbaikan' => 'decimal:2',
        'akibat_keterlambatan_preventif' => 'boolean',
    ];

    public function dataPc(): BelongsTo
    {
        return $this->belongsTo(DataPc::class, 'data_pc_id', 'data_pc_id');
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(DataKaryawan::class, 'pelapor_karyawan_id', 'data_karyawan_id');
    }

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(AkunPengguna::class, 'teknisi_id', 'akun_pengguna_id');
    }

    public function getFormattedBiayaAttribute(): string
    {
        return 'Rp ' . number_format((float) ($this->biaya_perbaikan ?? 0), 0, ',', '.');
    }

    public function getUrgensiBadgeClassAttribute(): string
    {
        return match ($this->tingkat_urgensi) {
            'kritis' => 'badge-danger',
            'tinggi' => 'badge-danger plain',
            'sedang' => 'badge-warning',
            default => 'badge-neutral',
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status_kerusakan) {
            'selesai' => 'badge-success',
            'dalam_perbaikan' => 'badge-info',
            'menunggu_sparepart' => 'badge-warning',
            'dibatalkan' => 'badge-neutral',
            default => 'badge-warning plain',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status_kerusakan) {
            'dilaporkan' => 'Dilaporkan',
            'dalam_perbaikan' => 'Dalam Perbaikan',
            'menunggu_sparepart' => 'Menunggu Sparepart',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst(str_replace('_', ' ', (string) $this->status_kerusakan)),
        };
    }

    public function getKategoriLabelAttribute(): string
    {
        return match ($this->kategori_kerusakan) {
            'hardware' => 'Hardware',
            'software' => 'Software',
            'jaringan' => 'Jaringan',
            'operasional' => 'Operasional',
            'lainnya' => 'Lainnya',
            default => ucfirst((string) $this->kategori_kerusakan),
        };
    }

    public function getUrgensiLabelAttribute(): string
    {
        return match ($this->tingkat_urgensi) {
            'rendah' => 'Rendah',
            'sedang' => 'Sedang',
            'tinggi' => 'Tinggi',
            'kritis' => 'Kritis',
            default => ucfirst((string) $this->tingkat_urgensi),
        };
    }

    public function getRekomendasiLabelAttribute(): string
    {
        if ($this->status_kerusakan !== 'selesai' && empty($this->tindakan_perbaikan) && empty($this->penyebab_kerusakan)) {
            return 'Menunggu evaluasi teknisi';
        }

        return match ($this->rekomendasi) {
            'perlu_peremajaan' => 'Tandai Butuh Peremajaan',
            'jadwalkan_preventif' => 'Jadwalkan Preventif Segera',
            'afkir' => 'Dipensiunkan / Afkir',
            default => 'Lanjut Digunakan Normal',
        };
    }

    public function getDurasiLabelAttribute(): string
    {
        if (! $this->tanggal_lapor) {
            return '-';
        }
        if ($this->status_kerusakan === 'dibatalkan') {
            return 'Dibatalkan';
        }

        $end = $this->status_kerusakan === 'selesai'
            ? ($this->tanggal_selesai ?: $this->updated_at)
            : now();

        if (! $end || ! $end->greaterThan($this->tanggal_lapor)) {
            return $this->status_kerusakan === 'selesai' ? '< 1 Jam' : 'Baru dilaporkan';
        }

        $hours = round($this->tanggal_lapor->diffInMinutes($end) / 60, 1);
        if ($hours < 24) {
            $suffix = $this->status_kerusakan === 'selesai' ? '' : ' (berjalan)';
            return "{$hours} Jam{$suffix}";
        }

        $days = round($hours / 24, 1);
        $suffix = $this->status_kerusakan === 'selesai' ? '' : ' (berjalan)';
        return "{$days} Hari{$suffix}";
    }

    public function isActive(): bool
    {
        return in_array($this->status_kerusakan, ['dilaporkan', 'dalam_perbaikan', 'menunggu_sparepart'], true);
    }

    public function isReadyToComplete(): bool
    {
        return trim((string) $this->penyebab_kerusakan) !== ''
            && trim((string) $this->tindakan_perbaikan) !== '';
    }

    public static function generateNomorLaporan(?Carbon $tglLapor = null): string
    {
        $tgl = $tglLapor ?: now();
        $prefix = 'TBR-' . $tgl->format('ymd') . '-';

        $lastReport = self::where('nomor_laporan', 'like', "{$prefix}%")
            ->orderBy('nomor_laporan', 'desc')
            ->first();

        $seq = 1;
        if ($lastReport) {
            $parts = explode('-', (string) $lastReport->nomor_laporan);
            $seq = ((int) end($parts)) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (self::where('nomor_laporan', $candidate)->exists());

        return $candidate;
    }
}
