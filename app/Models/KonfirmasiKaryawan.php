<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KonfirmasiKaryawan extends Model
{
    protected $table = 'konfirmasi_karyawan';
    protected $primaryKey = 'konfirmasi_karyawan_id';

    protected $fillable = [
        'jadwal_preventif_id',
        'data_karyawan_id',
        'nama_pic',
        'status_konfirmasi',
        'tanggal_konfirmasi',
        'tanggal_usulan_baru',
        'alasan_ketidaksesuaian',
        'catatan',
        'token_qr',
    ];

    protected $casts = [
        'tanggal_konfirmasi' => 'datetime',
        'tanggal_usulan_baru' => 'date',
    ];

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPreventif::class, 'jadwal_preventif_id', 'jadwal_preventif_id');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(DataKaryawan::class, 'data_karyawan_id', 'data_karyawan_id');
    }
}

