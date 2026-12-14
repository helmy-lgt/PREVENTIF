<?php

namespace App\Models;

use App\Support\RolePermissionService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AkunPengguna extends Model
{
    protected $table = 'akun_pengguna';
    protected $primaryKey = 'akun_pengguna_id';

    protected $fillable = [
        'data_karyawan_id',
        'nama_lengkap',
        'nama_pengguna',
        'surel',
        'kata_sandi',
        'peran',
        'status_akun',
        'terakhir_masuk',
    ];

    protected $hidden = [
        'kata_sandi',
    ];

    protected $casts = [
        'terakhir_masuk' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::deleting(function (AkunPengguna $akun) {
            if ($akun->isProtectedAdmin()) {
                throw new \RuntimeException("Akun Administrator sistem (@{$akun->nama_pengguna}) dilindungi secara permanen dan tidak dapat dihapus.");
            }
        });

        static::updating(function (AkunPengguna $akun) {
            $origPeran = strtolower(trim((string) $akun->getOriginal('peran')));
            $origUsername = strtolower(trim((string) $akun->getOriginal('nama_pengguna')));

            if ($origPeran === 'administrator' || $origUsername === 'admin') {
                $akun->peran = 'administrator';
                $akun->status_akun = 'aktif';
                $akun->nama_pengguna = $akun->getOriginal('nama_pengguna');
                $akun->data_karyawan_id = null;
            }
        });

        static::saved(function () {
            User::clearAccountCache();
        });

        static::deleted(function () {
            User::clearAccountCache();
        });
    }

    public function isProtectedAdmin(): bool
    {
        return strtolower(trim((string) $this->peran)) === 'administrator'
            || strtolower(trim((string) $this->nama_pengguna)) === 'admin';
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(DataKaryawan::class, 'data_karyawan_id', 'data_karyawan_id');
    }

    public function peranLabel(): string
    {
        return RolePermissionService::roleLabel($this->peran);
    }

    public function jadwalPreventif(): HasMany
    {
        return $this->hasMany(JadwalPreventif::class, 'teknisi_id', 'akun_pengguna_id');
    }

    public function formulirPreventif(): HasMany
    {
        return $this->hasMany(FormulirPreventif::class, 'teknisi_id', 'akun_pengguna_id');
    }
}
