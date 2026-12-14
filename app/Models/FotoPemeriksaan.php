<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FotoPemeriksaan extends Model
{
    protected $table = 'foto_pemeriksaan';
    protected $primaryKey = 'foto_pemeriksaan_id';

    protected $fillable = [
        'hasil_checksheet_id',
        'jenis_foto',
        'lokasi_berkas',
        'nama_berkas',
        'keterangan',
    ];

    public function hasilChecksheet(): BelongsTo
    {
        return $this->belongsTo(HasilChecksheet::class, 'hasil_checksheet_id', 'hasil_checksheet_id');
    }
}

