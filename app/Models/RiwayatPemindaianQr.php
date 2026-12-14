<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPemindaianQr extends Model
{
    protected $table = 'riwayat_pemindaian_qr';
    protected $primaryKey = 'riwayat_pemindaian_qr_id';

    protected $fillable = [
        'validasi_preventif_id',
        'jenis_pemindaian',
        'nama_pemindai',
        'nomor_induk_pemindai',
        'alamat_ip',
        'perangkat_pemindai',
        'hasil_pemindaian',
        'dipindai_pada',
    ];

    protected $casts = [
        'dipindai_pada' => 'datetime',
    ];

    public function validasi(): BelongsTo
    {
        return $this->belongsTo(ValidasiPreventif::class, 'validasi_preventif_id', 'validasi_preventif_id');
    }
}


