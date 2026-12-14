<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HasilChecksheet extends Model
{
    protected $table = 'hasil_checksheet';
    protected $primaryKey = 'hasil_checksheet_id';

    protected $fillable = [
        'formulir_preventif_id',
        'daftar_checksheet_id',
        'kondisi_sebelum',
        'kondisi_sesudah',
        'catatan',
    ];

    public function formulir(): BelongsTo
    {
        return $this->belongsTo(FormulirPreventif::class, 'formulir_preventif_id', 'formulir_preventif_id');
    }

    public function checksheet(): BelongsTo
    {
        return $this->belongsTo(DaftarChecksheet::class, 'daftar_checksheet_id', 'daftar_checksheet_id');
    }

    public function foto(): HasMany
    {
        return $this->hasMany(FotoPemeriksaan::class, 'hasil_checksheet_id', 'hasil_checksheet_id');
    }
}

