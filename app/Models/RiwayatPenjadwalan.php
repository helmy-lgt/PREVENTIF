<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPenjadwalan extends Model
{
    protected $table = 'riwayat_penjadwalan';
    protected $primaryKey = 'riwayat_penjadwalan_id';

    protected $fillable = [
        'jadwal_preventif_id',
        'tanggal_sebelumnya',
        'tanggal_pengganti',
        'alasan_perubahan',
        'diajukan_oleh',
        'nama_pengaju',
        'karyawan_id',
        'diproses_oleh',
        'diproses_pada',
    ];

    protected $casts = [
        'tanggal_sebelumnya' => 'date',
        'tanggal_pengganti' => 'date',
        'diproses_pada' => 'datetime',
    ];

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPreventif::class, 'jadwal_preventif_id', 'jadwal_preventif_id');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(DataKaryawan::class, 'karyawan_id', 'data_karyawan_id');
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(AkunPengguna::class, 'diproses_oleh', 'akun_pengguna_id');
    }
}

