<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanHakAkses extends Model
{
    protected $table = 'pengaturan_hak_akses';

    protected $fillable = [
        'peran',
        'kode_izin',
        'diizinkan',
    ];

    protected $casts = [
        'diizinkan' => 'boolean',
    ];
}
