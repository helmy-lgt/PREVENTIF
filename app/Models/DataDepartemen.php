<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataDepartemen extends Model
{
    use SoftDeletes;

    protected $table = 'data_departemen';
    protected $primaryKey = 'data_departemen_id';

    protected $fillable = [
        'kode_departemen',
        'nama_departemen',
        'lokasi_gedung',
        'keterangan',
        'status_departemen',
    ];

    public function karyawan(): HasMany
    {
        return $this->hasMany(DataKaryawan::class, 'data_departemen_id', 'data_departemen_id');
    }

    public function asetPengguna(): HasMany
    {
        return $this->hasMany(DataPc::class, 'departemen_pengguna', 'nama_departemen');
    }

    public function statusBadgeClass(): string
    {
        return $this->status_departemen === 'aktif' ? 'badge-success' : 'badge-neutral';
    }

    public function statusLabel(): string
    {
        return $this->status_departemen === 'aktif' ? 'Aktif' : 'Tidak Aktif';
    }
}

