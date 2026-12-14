<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatusPreventif extends Model
{
    protected $table = 'riwayat_status_preventif';
    protected $primaryKey = 'riwayat_status_preventif_id';

    protected $fillable = [
        'jadwal_preventif_id',
        'status_sebelumnya',
        'status_baru',
        'diubah_oleh',
        'keterangan',
    ];

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPreventif::class, 'jadwal_preventif_id', 'jadwal_preventif_id');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(AkunPengguna::class, 'diubah_oleh', 'akun_pengguna_id');
    }
}

