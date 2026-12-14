<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataKaryawan extends Model
{
    protected $table = 'data_karyawan';
    protected $primaryKey = 'data_karyawan_id';

    protected $fillable = [
        'nomor_induk_karyawan',
        'nama_karyawan',
        'data_departemen_id',
        'departemen',
        'sub_departemen',
        'jabatan',
        'tanggal_masuk',
        'lokasi_kerja',
        'nomor_telepon',
        'surel',
        'status_karyawan',
    ];

    protected $casts = [
        'tanggal_masuk' => 'date',
    ];

    public function departemenRelasi(): BelongsTo
    {
        return $this->belongsTo(DataDepartemen::class, 'data_departemen_id', 'data_departemen_id');
    }

    public function dataPc(): HasMany
    {
        return $this->hasMany(DataPc::class, 'karyawan_penanggung_jawab_id', 'data_karyawan_id');
    }

    public function konfirmasiKaryawan(): HasMany
    {
        return $this->hasMany(KonfirmasiKaryawan::class, 'data_karyawan_id', 'data_karyawan_id');
    }

    public function getNamaDepartemenAttribute(): ?string
    {
        return $this->departemenRelasi?->nama_departemen ?? $this->departemen;
    }

    public function getKodeDepartemenAttribute(): ?string
    {
        return $this->departemenRelasi?->kode_departemen ?? $this->departemen;
    }

    public function getLabelDepartemenLengkapAttribute(): string
    {
        if ($this->departemenRelasi) {
            return "{$this->departemenRelasi->kode_departemen} — {$this->departemenRelasi->nama_departemen}";
        }
        return $this->departemen ?: '-';
    }

    /**
     * Generate NIK resmi berstandar PT. Mada Wikri Tunggal (YYMMDD.digitsSeq.KODE_DEPT).
     */
    public static function generateUniqueNik(string $kodeDept = 'GA', string $namaKaryawan = '', ?string $tanggalMasuk = null): string
    {
        $cleanKode = strtoupper(trim($kodeDept));
        if ($cleanKode === 'GEN' || $cleanKode === 'UMUM' || empty($cleanKode)) {
            $cleanKode = 'GA';
        }
        $datePrefix = $tanggalMasuk ? date('ymd', strtotime($tanggalMasuk)) : '230501';

        $cleaned = preg_replace('/[^A-Za-z\s]/', '', trim($namaKaryawan));
        $words = array_values(array_filter(preg_split('/\s+/', $cleaned)));

        $char1 = 'A';
        $char2 = 'A';
        if (count($words) >= 2) {
            $char1 = strtoupper($words[0][0]);
            $char2 = strtoupper($words[1][0]);
        } elseif (count($words) === 1) {
            $char1 = strtoupper($words[0][0]);
            $char2 = strlen($words[0]) >= 2 ? strtoupper($words[0][1]) : $char1;
        }

        $d1 = (ord($char1) - 64) % 10;
        $d2 = (ord($char2) - 64) % 10;
        $nameDigits = "{$d1}{$d2}";

        $count = self::where('departemen', $cleanKode)
            ->orWhere('nomor_induk_karyawan', 'like', "%." . $cleanKode)
            ->count();
        $seq = $count + 1;

        do {
            $seqFormatted = str_pad((string) ($seq % 100 ?: 1), 2, '0', STR_PAD_LEFT);
            $candidate = "{$datePrefix}.{$nameDigits}{$seqFormatted}.{$cleanKode}";
            $seq++;
        } while (self::where('nomor_induk_karyawan', $candidate)->exists());

        return $candidate;
    }
}
