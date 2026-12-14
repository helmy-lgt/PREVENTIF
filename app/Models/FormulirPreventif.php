<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FormulirPreventif extends Model
{
    protected $table = 'formulir_preventif';
    protected $primaryKey = 'formulir_preventif_id';

    protected $fillable = [
        'jadwal_preventif_id',
        'data_pc_id',
        'teknisi_id',
        'nomor_dokumen',
        'nama_karyawan',
        'departemen',
        'tanggal_preventif',
        'jenis_pc_laptop',
        'jenis_cctv_nvr_dvr',
        'jenis_printer_scanner',
        'jenis_software',
        'tindakan_pembersihan_perangkat',
        'tindakan_pemeriksaan_jaringan',
        'tindakan_pembaruan_sistem',
        'tindakan_peningkatan_perangkat',
        'tindakan_lainnya',
        'rincian_tindakan_lainnya',
        'kondisi_setelah_preventif',
        'rincian_masalah',
        'kesimpulan',
        'status_formulir',
    ];

    protected $casts = [
        'tanggal_preventif' => 'date',
        'jenis_pc_laptop' => 'boolean',
        'jenis_cctv_nvr_dvr' => 'boolean',
        'jenis_printer_scanner' => 'boolean',
        'jenis_software' => 'boolean',
        'tindakan_pembersihan_perangkat' => 'boolean',
        'tindakan_pemeriksaan_jaringan' => 'boolean',
        'tindakan_pembaruan_sistem' => 'boolean',
        'tindakan_peningkatan_perangkat' => 'boolean',
        'tindakan_lainnya' => 'boolean',
    ];

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPreventif::class, 'jadwal_preventif_id', 'jadwal_preventif_id');
    }

    public function dataPc(): BelongsTo
    {
        return $this->belongsTo(DataPc::class, 'data_pc_id', 'data_pc_id');
    }

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(AkunPengguna::class, 'teknisi_id', 'akun_pengguna_id');
    }

    public function hasilChecksheet(): HasMany
    {
        return $this->hasMany(HasilChecksheet::class, 'formulir_preventif_id', 'formulir_preventif_id');
    }

    public function validasi(): HasMany
    {
        return $this->hasMany(ValidasiPreventif::class, 'formulir_preventif_id', 'formulir_preventif_id');
    }

    public function validasiKaryawan(): HasOne
    {
        return $this->hasOne(ValidasiPreventif::class, 'formulir_preventif_id', 'formulir_preventif_id')
            ->where('jenis_validasi', 'karyawan');
    }

    public function validasiKetuaIt(): HasOne
    {
        return $this->hasOne(ValidasiPreventif::class, 'formulir_preventif_id', 'formulir_preventif_id')
            ->where('jenis_validasi', 'ketua_it');
    }
}

