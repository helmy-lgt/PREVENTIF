<?php

namespace App\Services;

use App\Models\DataDepartemen;
use App\Models\DataKaryawan;
use App\Models\DataPc;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Jembatan ke aset sim-mwt (PC & Laptop). sim-mwt adalah sumber data asetnya;
 * data_pc di sini hanya cerminan yang dipakai jadwal, checksheet, dan kerusakan.
 *
 * Penulisan langsung ke database sim-mwt meniru App\Services\AsetService milik
 * sim-mwt (nama aset, nomor aset, extra_data, foto, QR). Kalau aturan di sana
 * berubah, kelas ini harus ikut diubah.
 */
class SimMwtAset
{
    public const PENGGUNAAN = ['Digunakan', 'Spare', 'Rusak'];

    public const KONDISI = ['Baru', 'Bekas'];

    public const KEPEMILIKAN = ['Perusahaan', 'Sewa', 'Aset pinjaman'];

    /** kunci extra_data.spesifikasi => [label, contoh] — sama dengan SpesifikasiAsetRegistry kelompok komputer. */
    public const SPESIFIKASI = [
        'processor' => ['Processor', 'Intel Core i5-10400 @ 2.9GHz'],
        'ram' => ['RAM (GB)', '8'],
        'storage_ssd_gb' => ['SSD (GB)', '512'],
        'storage_hdd_gb' => ['HDD (GB)', '1024'],
        'vga' => ['VGA', 'Intel UHD Graphics 620'],
        'os_version' => ['Sistem Operasi', 'Windows 11 Pro 64-bit'],
        'mac_address' => ['MAC Address', 'A4:C3:F0:11:22:33'],
    ];

    public const SPESIFIKASI_ANGKA = ['ram', 'storage_ssd_gb', 'storage_hdd_gb'];

    public static function aktif(): bool
    {
        return filled(config('services.simmwt.path'));
    }

    private static function master(): ConnectionInterface
    {
        return DB::connection('simmwt');
    }

    private static function db(): ConnectionInterface
    {
        return DB::connection('simmwt_asset');
    }

    /** Kategori PC & Laptop di sim-mwt: id => 'PC' | 'Laptop'. */
    public static function kategori(): array
    {
        return self::db()->table('asset_categories')->whereNull('deleted_at')->get()
            ->mapWithKeys(fn ($k) => [$k->asset_category_id => match (strtoupper(trim($k->kode ?: $k->asset_category_name))) {
                'PC' => 'PC',
                'LAPTOP' => 'Laptop',
                default => null,
            }])
            ->filter()->all();
    }

    /** Pilihan dropdown formulir. $aset = baris yang sedang diedit (supaya pilihan nonaktifnya tetap ada). */
    public static function opsi(?object $aset = null): array
    {
        $terpilih = array_filter([$aset?->department_id, $aset?->user_department_id]);

        $departemen = self::master()->table('departemen')
            ->where(fn ($q) => $q->where('is_active', 1)->orWhereIn('id', $terpilih))
            ->orderBy('nama')
            ->get(['id', 'nama', 'id_departemen_induk']);

        $spek = self::db()->table('assets')->whereNotNull('extra_data')->pluck('extra_data')
            ->map(fn ($json) => json_decode($json, true)['spesifikasi'] ?? []);

        return [
            'kategori' => self::kategori(),
            'departemen' => $departemen,
            'plants' => self::master()->table('plant')->orderBy('nama')->get(['id', 'nama']),
            'areas' => self::master()->table('departemen_area')->orderBy('area')->orderBy('line')
                ->get(['id', 'departemen_id', 'plant_id', 'area', 'line']),
            'standar' => self::master()->table('master_standar_perangkat')->where('is_aktif', 1)
                ->orderBy('urutan')->orderBy('nama')->get(['id', 'nama', 'kategori_aset']),
            'karyawan' => self::master()->table('karyawan')->whereNull('deleted_at')->whereNotNull('nik')
                ->orderBy('nama_lengkap')->get(['nik', 'nama_lengkap']),
            'daftarVga' => $spek->pluck('vga')->filter()->unique()->sort()->values(),
            'daftarOs' => $spek->pluck('os_version')->filter()->unique()->sort()->values(),
        ];
    }

    public static function cari(?string $nomor): ?object
    {
        return $nomor ? self::db()->table('assets')->where('asset_number', $nomor)->first() : null;
    }

    public static function punya(DataPc $pc): bool
    {
        return self::aktif() && self::cari($pc->kode_inventaris) !== null;
    }

    // ---------------------------------------------------------------- tulis ke sim-mwt

    /** @param array<string,mixed> $isian hasil validasi formulir @param UploadedFile[] $foto */
    public static function tambah(array $isian, array $foto = []): DataPc
    {
        $db = self::db();
        $kategoriId = (int) $isian['asset_category_id'];
        $kunci = "aset_nomor_kategori_{$kategoriId}"; // nama kunci SAMA dengan sim-mwt
        $pakaiKunci = in_array($db->getDriverName(), ['mysql', 'mariadb'], true);

        if ($pakaiKunci) {
            $db->select('SELECT GET_LOCK(?, 10)', [$kunci]);
        }

        try {
            $nomor = $db->transaction(function () use ($db, $isian, $foto, $kategoriId) {
                $nomor = self::nomorBaru($isian, $kategoriId);

                $id = $db->table('assets')->insertGetId(self::kolom($isian) + [
                    'asset_number' => $nomor,
                    'created_at' => now(),
                ], 'asset_id');

                self::simpanFoto($id, $foto);
                self::simpanQr($id, $nomor);

                return $nomor;
            });
        } finally {
            if ($pakaiKunci) {
                $db->select('SELECT RELEASE_LOCK(?)', [$kunci]);
            }
        }

        return self::sinkronSatu(self::cari($nomor));
    }

    public static function ubah(DataPc $pc, array $isian, array $foto, string $komentar, string $oleh): DataPc
    {
        $aset = self::cari($pc->kode_inventaris);

        self::db()->transaction(function () use ($aset, $isian, $foto, $komentar, $oleh) {
            self::db()->table('assets')->where('asset_id', $aset->asset_id)->update(self::kolom($isian));

            // Sama seperti sim-mwt: foto baru menggantikan seluruh foto lama.
            if ($foto) {
                $lama = self::db()->table('asset_images')->where('asset_id', $aset->asset_id);
                Storage::disk('simmwt')->delete($lama->pluck('asset_image_path')->all());
                $lama->delete();
                self::simpanFoto($aset->asset_id, $foto);
            }

            self::db()->table('asset_update_history')->insert([
                'asset_id' => $aset->asset_id,
                'asset_update_history_updated_by' => $oleh,
                'asset_update_history_comment' => $komentar,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return self::sinkronSatu(self::cari($aset->asset_number));
    }

    /** Kolom tabel assets yang diisi formulir (tanpa nomor aset). */
    private static function kolom(array $d): array
    {
        $departemenId = ($d['sub_department_id'] ?? null) ?: $d['department_id'];
        $pinjaman = $d['asset_ownership'] === 'Aset pinjaman';

        $spek = [];
        foreach (array_keys(self::SPESIFIKASI) as $k) {
            $v = trim((string) ($d['spesifikasi'][$k] ?? ''));
            if ($v !== '') {
                $spek[$k] = in_array($k, self::SPESIFIKASI_ANGKA, true) ? $v + 0 : $v;
            }
        }
        $tambahan = [];
        foreach ($d['extra_nama'] ?? [] as $i => $nama) {
            $nilai = trim((string) ($d['extra_nilai'][$i] ?? ''));
            if (trim((string) $nama) !== '' && $nilai !== '') {
                $tambahan[] = ['nama' => trim($nama), 'nilai' => $nilai];
            }
        }
        $extra = array_filter(['spesifikasi' => $spek, 'tambahan' => $tambahan]);

        $namaKategori = self::db()->table('asset_categories')->where('asset_category_id', $d['asset_category_id'])->value('asset_category_name');
        $kodeDept = self::master()->table('departemen')->where('id', $departemenId)->value('kode');
        $kodePlant = self::master()->table('plant')->where('id', $d['plant_id'])->value('kode');
        $model = str_replace(' ', '-', $d['asset_model']);
        $merek = ucwords(trim($d['asset_brand']));

        return [
            'asset_name' => strtoupper("$namaKategori-$kodeDept-$kodePlant-$model-{$d['asset_brand']}"),
            'asset_brand' => $merek,
            'asset_model' => $d['asset_model'],
            'asset_serial_number' => $d['asset_serial_number'] ?? null,
            'tanggal_pengoperasian' => ($d['tanggal_pengoperasian'] ?? null) ?: null,
            'department_id' => $departemenId,
            'user_department_id' => ($d['sub_user_department_id'] ?? null) ?: $d['user_department_id'],
            'asset_use' => $d['asset_use'],
            'asset_condition' => $d['asset_condition'],
            'asset_pic' => ($d['asset_pic'] ?? null) ?: null,
            'asset_pic_nik' => ($d['asset_pic_nik'] ?? null) ?: null,
            'plant_id' => $d['plant_id'],
            'id_departemen_area' => ($d['id_departemen_area'] ?? null) ?: null,
            'asset_purchase_date' => Carbon::parse($d['asset_purchase_date'])->toDateTimeString(),
            'garansi_berakhir_at' => ($d['garansi_berakhir_at'] ?? null) ?: null,
            'asset_country' => $d['asset_country'] ?? null,
            'asset_category_id' => $d['asset_category_id'],
            'standar_perangkat_id' => ($d['standar_perangkat_id'] ?? null) ?: null,
            'asset_ownership' => $d['asset_ownership'],
            'asset_value' => $d['asset_value'],
            'perlu_peremajaan' => ! empty($d['perlu_peremajaan']),
            'asset_description' => $d['asset_description'] ?? null,
            'asset_borrow_from' => $pinjaman ? ($d['asset_borrow_from'] ?? null) : null,
            'alias' => $d['alias'] ?? null,
            'extra_data' => $extra ? json_encode($extra) : null,
            'updated_at' => now(),
        ];
    }

    /** nomor plant + tahun beli (2 digit) + nomor departemen + nomor kategori + urut 4 digit. */
    private static function nomorBaru(array $d, int $kategoriId): string
    {
        $departemenId = ($d['sub_department_id'] ?? null) ?: $d['department_id'];
        $awalan = self::master()->table('plant')->where('id', $d['plant_id'])->value('nomor')
            .Carbon::parse($d['asset_purchase_date'])->format('y')
            .self::master()->table('departemen')->where('id', $departemenId)->value('nomor')
            .self::db()->table('asset_categories')->where('asset_category_id', $kategoriId)->value('asset_category_number');

        // Termasuk yang sudah dihapus: unique index asset_number tetap menahan nomornya.
        // ponytail: menghitung di PHP; ganti MAX() di SQL bila satu kategori mencapai puluhan ribu.
        $terbesar = self::db()->table('assets')
            ->where(fn ($q) => $q->where('asset_category_id', $kategoriId)->orWhere('asset_number', 'like', $awalan.'%'))
            ->get(['asset_category_id', 'asset_number'])
            ->filter(fn ($a) => (int) $a->asset_category_id === $kategoriId || strlen($a->asset_number) === strlen($awalan) + 4)
            ->map(fn ($a) => preg_match('/\d{4}$/', (string) $a->asset_number, $m) ? (int) $m[0] : 0)
            ->max();

        return $awalan.sprintf('%04d', (int) $terbesar + 1);
    }

    private static function simpanFoto(int $asetId, array $foto): void
    {
        foreach ($foto as $berkas) {
            self::db()->table('asset_images')->insert([
                'asset_id' => $asetId,
                'asset_image_path' => Storage::disk('simmwt')->putFile('asset/images', $berkas),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private static function simpanQr(int $asetId, string $nomor): void
    {
        $png = (new \chillerlan\QRCode\QRCode(new \chillerlan\QRCode\QROptions([
            'outputType' => \chillerlan\QRCode\Output\QROutputInterface::GDIMAGE_PNG,
            'outputBase64' => false,
            'scale' => 5,
        ])))->render(rtrim((string) config('services.simmwt.url'), '/')."/aset/{$nomor}/scan");

        $path = "asset/images/qr/{$nomor}.png";
        Storage::disk('simmwt')->put($path, $png);

        self::db()->table('asset_qr_images')->insert([
            'asset_id' => $asetId,
            'asset_qr_image_path' => $path,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // ---------------------------------------------------------------- baca dari sim-mwt

    /** Tarik semua PC & Laptop sim-mwt ke data_pc. Mengembalikan jumlah yang diproses. */
    public static function sinkron(): int
    {
        // ponytail: sinkron penuh tiap daftar aset dibuka; pindahkan ke scheduler bila terasa lambat.
        $baris = self::db()->table('assets')->whereIn('asset_category_id', array_keys(self::kategori()))->get();
        $baris->each(fn ($aset) => self::sinkronSatu($aset));

        return $baris->count();
    }

    public static function sinkronSatu(object $aset): ?DataPc
    {
        $pc = DataPc::withTrashed()->firstOrNew(['kode_inventaris' => $aset->asset_number]);
        $keluar = $aset->deleted_at || $aset->dilepas_pada;

        // Yang dihapus di sini tidak dihidupkan lagi; yang sudah keluar di sim-mwt tidak diimpor baru.
        if ($pc->trashed() || (! $pc->exists && $keluar)) {
            return null;
        }

        $extra = json_decode($aset->extra_data ?? '', true) ?: [];
        $spek = $extra['spesifikasi'] ?? [];
        $angka = fn (string $k) => isset($spek[$k]) ? trim(str_ireplace('gb', '', (string) $spek[$k])) : null;
        $ssd = $angka('storage_ssd_gb');
        $hdd = $angka('storage_hdd_gb');

        [$pemilik] = self::departemen($aset->department_id);
        [$pengguna, $sub] = self::departemen($aset->user_department_id);

        $plant = self::master()->table('plant')->where('id', $aset->plant_id)->value('nama');
        $area = self::master()->table('departemen_area')->where('id', $aset->id_departemen_area)->first();
        $foto = self::db()->table('asset_images')->where('asset_id', $aset->asset_id)->whereNull('deleted_at')
            ->orderBy('asset_image_id')->value('asset_image_path');
        $serial = trim((string) $aset->asset_serial_number) ?: null;

        // data_pc.nomor_seri unik, sim-mwt tidak: serial kembar dikosongkan pada baris berikutnya.
        if ($serial && DataPc::withTrashed()->where('nomor_seri', $serial)->where('kode_inventaris', '!=', $aset->asset_number)->exists()) {
            $serial = null;
        }

        $pc->fill([
            'kategori' => self::kategori()[$aset->asset_category_id] ?? $pc->kategori,
            'nama_pc' => $aset->asset_name ?: $aset->asset_number,
            'merek' => $aset->asset_brand,
            'model' => $aset->asset_model,
            'alias' => $aset->alias,
            'nomor_seri' => $serial,
            'karyawan_penanggung_jawab_id' => self::karyawan($aset->asset_pic_nik, $aset->asset_pic, $pengguna),
            'departemen_pemilik' => $pemilik,
            'departemen_pengguna' => $pengguna,
            'departemen' => $pengguna,
            'sub_departemen' => $sub,
            'lokasi_perangkat' => $plant,
            'area_aset' => $area ? trim("{$area->area} - {$area->line}", ' -') : null,
            'status_penggunaan' => match (true) {
                (bool) $keluar => 'Tidak Digunakan / Afkir',
                $aset->asset_use === 'Spare' => 'Cadangan',
                $aset->asset_use === 'Rusak' => 'Dalam Perbaikan',
                default => 'Digunakan',
            },
            'status_pc' => match (true) {
                (bool) $keluar => 'dipensiunkan',
                $aset->asset_use === 'Rusak' => 'rusak',
                default => 'aktif',
            },
            'kondisi' => $aset->asset_condition,
            'perlu_peremajaan' => (bool) $aset->perlu_peremajaan,
            'tanggal_beli' => $aset->asset_purchase_date ? substr($aset->asset_purchase_date, 0, 10) : null,
            'tanggal_perolehan' => $aset->asset_purchase_date ? substr($aset->asset_purchase_date, 0, 10) : null,
            'negara_asal' => $aset->asset_country,
            'kepemilikan_aset' => $aset->asset_ownership,
            'nilai_perolehan' => $aset->asset_value,
            'gambar_aset' => $foto ? rtrim((string) config('services.simmwt.url'), '/').'/storage/'.$foto : null,
            'detail_spek' => $aset->asset_description,
            'prosesor' => $spek['processor'] ?? null,
            'ram' => $angka('ram') ? $angka('ram').' GB' : null,
            'ssd_gb' => $ssd,
            'hdd_gb' => $hdd,
            'penyimpanan' => implode(' + ', array_filter([$ssd ? "SSD $ssd GB" : null, $hdd ? "HDD $hdd GB" : null])) ?: null,
            'vga' => $spek['vga'] ?? null,
            'sistem_operasi' => $spek['os_version'] ?? null,
            'mac_address' => $spek['mac_address'] ?? null,
            'data_lainnya' => array_map(fn ($r) => ['kunci' => $r['nama'] ?? '', 'nilai' => $r['nilai'] ?? ''], $extra['tambahan'] ?? []) ?: null,
        ]);

        if (! $pc->exists) {
            $pc->token_qr = 'QR-PC-'.Str::upper(Str::random(10));
            $pc->dibuat_oleh = 'sim-mwt';
            $pc->is_draft = false;
        }

        $pc->save();

        return $pc;
    }

    /** @return array{0:?string,1:?string} [nama departemen induk, nama sub departemen]; induknya ikut dicatat di data_departemen. */
    private static function departemen(?int $id): array
    {
        $d = $id ? self::master()->table('departemen')->find($id) : null;
        if (! $d) {
            return [null, null];
        }
        $induk = $d->id_departemen_induk ? self::master()->table('departemen')->find($d->id_departemen_induk) : null;
        $utama = $induk ?: $d;
        $kode = $utama->kode ?: 'SM'.$utama->id;

        // withTrashed: departemen yang dihapus di sini tetap memegang nama & kode uniknya.
        if (! DataDepartemen::withTrashed()->where('nama_departemen', $utama->nama)->orWhere('kode_departemen', $kode)->exists()) {
            DataDepartemen::create(['kode_departemen' => $kode, 'nama_departemen' => $utama->nama, 'status_departemen' => 'aktif']);
        }

        return [$utama->nama, $induk ? $d->nama : null];
    }

    private static function karyawan(?string $nik, ?string $nama, ?string $departemen): ?int
    {
        $dariMaster = $nik ? self::master()->table('karyawan')->where('nik', $nik)->value('nama_lengkap') : null;
        $nama = trim((string) ($dariMaster ?: $nama));
        if ($nama === '') {
            return null;
        }

        $ada = $nik
            ? DataKaryawan::where('nomor_induk_karyawan', $nik)->first()
            : DataKaryawan::where('nama_karyawan', $nama)->first();

        return ($ada ?: DataKaryawan::create([
            'nomor_induk_karyawan' => $nik ?: DataKaryawan::generateUniqueNik($departemen ?: 'Umum', $nama),
            'nama_karyawan' => $nama,
            'departemen' => $departemen ?: 'Umum',
            'status_karyawan' => 'aktif',
        ]))->data_karyawan_id;
    }
}
