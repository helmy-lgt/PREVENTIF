<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ValidasiPreventif extends Model
{
    protected $table = 'validasi_preventif';
    protected $primaryKey = 'validasi_preventif_id';

    protected $fillable = [
        'formulir_preventif_id',
        'jenis_validasi',
        'karyawan_id',
        'validator_id',
        'nama_validator',
        'nomor_induk_validator',
        'token_qr',
        'status_validasi',
        'catatan',
        'divalidasi_pada',
    ];

    protected $casts = [
        'divalidasi_pada' => 'datetime',
    ];

    public function formulir(): BelongsTo
    {
        return $this->belongsTo(FormulirPreventif::class, 'formulir_preventif_id', 'formulir_preventif_id');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(DataKaryawan::class, 'karyawan_id', 'data_karyawan_id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(AkunPengguna::class, 'validator_id', 'akun_pengguna_id');
    }

    public function riwayatPemindaian(): HasMany
    {
        return $this->hasMany(RiwayatPemindaianQr::class, 'validasi_preventif_id', 'validasi_preventif_id');
    }
}

