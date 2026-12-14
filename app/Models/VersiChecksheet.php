<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VersiChecksheet extends Model
{
    protected $table = 'versi_checksheet';
    protected $primaryKey = 'versi_checksheet_id';

    protected $fillable = [
        'nama_versi',
        'nomor_revisi',
        'tanggal_berlaku',
        'keterangan',
        'status_aktif',
    ];

    protected $casts = [
        'tanggal_berlaku' => 'date',
        'status_aktif' => 'boolean',
    ];

    public function daftarChecksheet(): HasMany
    {
        return $this->hasMany(DaftarChecksheet::class, 'versi_checksheet_id', 'versi_checksheet_id');
    }
}

