<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DaftarChecksheet extends Model
{
    protected $table = 'daftar_checksheet';
    protected $primaryKey = 'daftar_checksheet_id';

    protected $fillable = [
        'versi_checksheet_id',
        'template_pm_id',
        'kategori',
        'urutan',
        'kriteria_pengecekan',
        'standar',
        'wajib_diisi',
        'status_aktif',
    ];

    protected $casts = [
        'wajib_diisi' => 'boolean',
        'status_aktif' => 'boolean',
    ];

    public function versi(): BelongsTo
    {
        return $this->belongsTo(VersiChecksheet::class, 'versi_checksheet_id', 'versi_checksheet_id');
    }

    public function templatePm(): BelongsTo
    {
        return $this->belongsTo(TemplatePm::class, 'template_pm_id', 'template_pm_id');
    }

    public function hasil(): HasMany
    {
        return $this->hasMany(HasilChecksheet::class, 'daftar_checksheet_id', 'daftar_checksheet_id');
    }
}

