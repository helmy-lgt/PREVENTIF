<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TemplatePm extends Model
{
    public const SUPPORTED_CATEGORIES = ['PC', 'Laptop'];

    public const FUTURE_CATEGORIES = ['Printer', 'Infrastruktur'];

    protected $table = 'template_pm';
    protected $primaryKey = 'template_pm_id';

    protected $fillable = [
        'nama_template',
        'kategori_aset',
        'interval_bulan',
        'tanggal_mulai',
        'lead_hari',
        'teknisi_default_id',
        'versi_checksheet_id',
        'aktif',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'interval_bulan' => 'integer',
        'lead_hari' => 'integer',
        'aktif' => 'boolean',
    ];

    public function butirChecksheet(): HasMany
    {
        return $this->hasMany(DaftarChecksheet::class, 'template_pm_id', 'template_pm_id')
            ->orderBy('kategori')
            ->orderBy('urutan');
    }

    public function butirAktif(): HasMany
    {
        return $this->hasMany(DaftarChecksheet::class, 'template_pm_id', 'template_pm_id')
            ->where('status_aktif', true)
            ->orderBy('kategori')
            ->orderBy('urutan');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalPreventif::class, 'template_pm_id', 'template_pm_id');
    }

    public function teknisiDefault(): BelongsTo
    {
        return $this->belongsTo(AkunPengguna::class, 'teknisi_default_id', 'akun_pengguna_id');
    }

    public function versiChecksheet(): BelongsTo
    {
        return $this->belongsTo(VersiChecksheet::class, 'versi_checksheet_id', 'versi_checksheet_id');
    }

    public function isSupportedCategory(): bool
    {
        return in_array($this->kategori_aset, self::SUPPORTED_CATEGORIES, true);
    }

    public function intervalLabel(): string
    {
        return $this->interval_bulan . ' bln';
    }
}
