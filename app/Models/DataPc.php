<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class DataPc extends Model
{
    use SoftDeletes;

    protected $table = 'data_pc';
    protected $primaryKey = 'data_pc_id';

    protected $fillable = [
        'kode_inventaris',
        'kategori',
        'nama_pc',
        'merek',
        'model',
        'alias',
        'nomor_seri',
        'sistem_operasi',
        'prosesor',
        'ram',
        'penyimpanan',
        'ssd_gb',
        'hdd_gb',
        'vga',
        'mac_address',
        'karyawan_penanggung_jawab_id',
        'departemen_pemilik',
        'departemen',
        'departemen_pengguna',
        'sub_departemen',
        'lokasi_perangkat',
        'area_aset',
        'status_pc',
        'status_penggunaan',
        'kondisi',
        'perlu_peremajaan',
        'tanggal_beli',
        'tanggal_perolehan',
        'negara_asal',
        'kepemilikan_aset',
        'nilai_perolehan',
        'gambar_aset',
        'detail_spek',
        'token_qr',
        'keterangan',
        'data_lainnya',
        'is_draft',
        'dibuat_oleh',
        'created_by_user_id',
        'diperbarui_oleh',
        'updated_by_user_id',
    ];

    protected $casts = [
        'tanggal_perolehan' => 'date',
        'tanggal_beli' => 'date',
        'perlu_peremajaan' => 'boolean',
        'is_draft' => 'boolean',
        'nilai_perolehan' => 'decimal:2',
        'data_lainnya' => 'array',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(DataKaryawan::class, 'karyawan_penanggung_jawab_id', 'data_karyawan_id');
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function updatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }

    public function jadwalPreventif(): HasMany
    {
        return $this->hasMany(JadwalPreventif::class, 'data_pc_id', 'data_pc_id');
    }

    public function formulirPreventif(): HasMany
    {
        return $this->hasMany(FormulirPreventif::class, 'data_pc_id', 'data_pc_id');
    }

    public function kerusakan(): HasMany
    {
        return $this->hasMany(DataKerusakan::class, 'data_pc_id', 'data_pc_id');
    }

    public function latestFormulirPreventif(): HasOne
    {
        return $this->hasOne(FormulirPreventif::class, 'data_pc_id', 'data_pc_id')->latestOfMany('tanggal_preventif');
    }

    public function activeKerusakan(): HasMany
    {
        return $this->hasMany(DataKerusakan::class, 'data_pc_id', 'data_pc_id')
            ->whereIn('status_kerusakan', ['dilaporkan', 'dalam_perbaikan', 'menunggu_sparepart']);
    }

    /**
     * Memeriksa apakah perangkat memiliki relasi Foreign Key aktif
     * (Jadwal Preventif, Formulir Pemeriksaan, atau Laporan Kerusakan).
     * Jika memiliki relasi, aset ini DILINDUNGI dan TIDAK BOLEH DIHAPUS.
     */
    public function hasForeignRelations(): bool
    {
        $hasJadwal = isset($this->jadwal_preventif_count) ? $this->jadwal_preventif_count > 0 : $this->jadwalPreventif()->exists();
        $hasFormulir = isset($this->formulir_preventif_count) ? $this->formulir_preventif_count > 0 : $this->formulirPreventif()->exists();
        $hasKerusakan = isset($this->kerusakan_count) ? $this->kerusakan_count > 0 : $this->kerusakan()->exists();

        return $hasJadwal || $hasFormulir || $hasKerusakan;
    }

    /**
     * Menghitung total keterikatan relasi Foreign Key pada aset ini.
     */
    public function totalForeignRelationsCount(): int
    {
        $jadwal = $this->jadwal_preventif_count ?? $this->jadwalPreventif()->count();
        $formulir = $this->formulir_preventif_count ?? $this->formulirPreventif()->count();
        $kerusakan = $this->kerusakan_count ?? $this->kerusakan()->count();

        return (int) ($jadwal + $formulir + $kerusakan);
    }

    /**
     * Menghapus komputer beserta seluruh data relasi anaknya secara bersih dan aman (Cascade Cleanup).
     * Mencegah timbulnya data yatim (orphaned records) pada jadwal dan formulir pemeriksaan.
     */
    public function deleteWithRelations(): void
    {
        DB::transaction(function () {
            $pcId = $this->data_pc_id;

            // 1. Ambil semua formulir preventif terkait PC ini (langsung maupun via jadwal)
            $jadwalIds = JadwalPreventif::where('data_pc_id', $pcId)->pluck('jadwal_preventif_id');
            $formulirIds = FormulirPreventif::where('data_pc_id', $pcId)
                ->orWhereIn('jadwal_preventif_id', $jadwalIds)
                ->pluck('formulir_preventif_id');

            if ($formulirIds->isNotEmpty()) {
                $hasilIds = HasilChecksheet::whereIn('formulir_preventif_id', $formulirIds)->pluck('hasil_checksheet_id');
                if ($hasilIds->isNotEmpty()) {
                    FotoPemeriksaan::whereIn('hasil_checksheet_id', $hasilIds)->delete();
                    HasilChecksheet::whereIn('hasil_checksheet_id', $hasilIds)->delete();
                }

                $validasiIds = ValidasiPreventif::whereIn('formulir_preventif_id', $formulirIds)->pluck('validasi_preventif_id');
                if ($validasiIds->isNotEmpty()) {
                    RiwayatPemindaianQr::whereIn('validasi_preventif_id', $validasiIds)->delete();
                    ValidasiPreventif::whereIn('validasi_preventif_id', $validasiIds)->delete();
                }

                FormulirPreventif::whereIn('formulir_preventif_id', $formulirIds)->delete();
            }

            // 2. Hapus seluruh data anak jadwal preventif lalu hapus jadwalnya
            if ($jadwalIds->isNotEmpty()) {
                KonfirmasiKaryawan::whereIn('jadwal_preventif_id', $jadwalIds)->delete();
                RiwayatPenjadwalan::whereIn('jadwal_preventif_id', $jadwalIds)->delete();
                RiwayatStatusPreventif::whereIn('jadwal_preventif_id', $jadwalIds)->delete();
                JadwalPreventif::whereIn('jadwal_preventif_id', $jadwalIds)->delete();
            }

            // 3. Hapus laporan kerusakan jika ada
            DataKerusakan::where('data_pc_id', $pcId)->delete();

            // 4. Terakhir, hapus master data_pc secara permanen dari database (Hard Delete)
            $this->forceDelete();
        });
    }

    public function getKondisiPreventifAttribute(): array
    {
        $isInactive = in_array($this->status_pc, ['tidak_digunakan', 'dipensiunkan'], true)
            || in_array($this->status_penggunaan, ['Tidak Digunakan', 'Tidak Digunakan / Afkir', 'tidak_digunakan', 'dipensiunkan'], true);
        if ($isInactive) {
            return [
                'status' => 'afkir',
                'label' => 'Tidak Aktif',
                'badge' => 'badge-neutral plain',
                'color' => '#64748b',
                'icon' => 'power',
            ];
        }

        $hasTrouble = $this->relationLoaded('activeKerusakan')
            ? $this->activeKerusakan->isNotEmpty()
            : $this->activeKerusakan()->exists();

        if ($hasTrouble || $this->status_pc === 'rusak' || $this->status_penggunaan === 'Dalam Perbaikan') {
            return [
                'status' => 'perlu_pantauan',
                'label' => $this->status_penggunaan === 'Dalam Perbaikan' ? 'Dalam Perbaikan' : 'Ada Gangguan',
                'badge' => 'badge-danger',
                'color' => '#dc2626',
                'icon' => 'alert-triangle',
            ];
        }

        $latest = $this->relationLoaded('latestFormulirPreventif')
            ? $this->latestFormulirPreventif
            : ($this->relationLoaded('formulirPreventif')
                ? $this->formulirPreventif->sortByDesc('tanggal_preventif')->first()
                : $this->formulirPreventif()->latest('tanggal_preventif')->first());

        if ($latest) {
            if ($latest->kondisi_setelah_preventif === 'berfungsi_normal') {
                return [
                    'status' => 'prima',
                    'label' => 'Prima (Normal)',
                    'badge' => 'badge-success',
                    'color' => '#10b981',
                    'icon' => 'check-circle',
                ];
            } elseif ($latest->kondisi_setelah_preventif === 'perlu_pemantauan') {
                return [
                    'status' => 'perlu_pantauan',
                    'label' => 'Perlu Pantauan',
                    'badge' => 'badge-warning',
                    'color' => '#d97706',
                    'icon' => 'alert-circle',
                ];
            } else {
                return [
                    'status' => 'perlu_pantauan',
                    'label' => 'Perlu Perbaikan',
                    'badge' => 'badge-danger',
                    'color' => '#dc2626',
                    'icon' => 'x-circle',
                ];
            }
        }

        return [
            'status' => 'belum_diperiksa',
            'label' => 'Belum Diperiksa',
            'badge' => 'badge-neutral plain',
            'color' => '#64748b',
            'icon' => 'clock',
        ];
    }

    public function getFormattedNilaiPerolehanAttribute(): string
    {
        if ($this->nilai_perolehan === null) {
            return '-';
        }
        return 'Rp ' . number_format((float) $this->nilai_perolehan, 0, ',', '.');
    }

    /**
     * Hitung ringkasan kondisi aktual aset berdasar status fisik, trouble aktif, & hasil checksheet preventif.
     */
    public static function computeConditionSummary(?string $activeKategori = null): array
    {
        $baseQuery = static fn () => static::when($activeKategori, fn ($q) => $q->where('kategori', $activeKategori));
        $notRetired = static function ($q) {
            $q->whereIn('status_pc', ['aktif', 'rusak'])
                ->where(function ($u) {
                    $u->whereNull('status_penggunaan')
                        ->orWhereNotIn('status_penggunaan', ['Tidak Digunakan', 'Tidak Digunakan / Afkir']);
                });
        };

        return [
            'total' => $baseQuery()->count(),
            'prima' => $baseQuery()->where('status_pc', 'aktif')
                ->where(function ($u) {
                    $u->whereNull('status_penggunaan')
                        ->orWhereNotIn('status_penggunaan', ['Dalam Perbaikan', 'Tidak Digunakan', 'Tidak Digunakan / Afkir']);
                })
                ->whereDoesntHave('activeKerusakan')
                ->whereHas('latestFormulirPreventif', fn ($q) => $q->where('kondisi_setelah_preventif', 'berfungsi_normal'))
                ->count(),
            'belum_diperiksa' => $baseQuery()->where('status_pc', 'aktif')
                ->where(function ($u) {
                    $u->whereNull('status_penggunaan')
                        ->orWhereNotIn('status_penggunaan', ['Dalam Perbaikan', 'Tidak Digunakan', 'Tidak Digunakan / Afkir']);
                })
                ->whereDoesntHave('activeKerusakan')
                ->whereDoesntHave('latestFormulirPreventif')
                ->count(),
            'perlu_pantauan' => $baseQuery()->where($notRetired)
                ->where(function ($q) {
                    $q->where('status_pc', 'rusak')
                        ->orWhere('status_penggunaan', 'Dalam Perbaikan')
                        ->orWhereHas('activeKerusakan')
                        ->orWhereHas('latestFormulirPreventif', fn ($sub) => $sub->whereIn('kondisi_setelah_preventif', ['ada_masalah', 'perlu_pemantauan', 'rusak_perlu_perbaikan']));
                })
                ->count(),
            'afkir' => $baseQuery()->where(function ($q) {
                $q->whereIn('status_pc', ['tidak_digunakan', 'dipensiunkan'])
                    ->orWhereIn('status_penggunaan', ['Tidak Digunakan', 'Tidak Digunakan / Afkir']);
            })->count(),
        ];
    }
}
