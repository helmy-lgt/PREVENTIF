<?php

namespace App\Http\Controllers;

use App\Models\AkunPengguna;
use App\Models\DataDepartemen;
use App\Models\DataKaryawan;
use App\Models\DataPc;
use App\Models\JadwalPreventif;
use App\Models\KonfirmasiKaryawan;
use App\Models\RiwayatStatusPreventif;
use App\Services\SimMwtAset;
use App\Services\WeightedProductService;
use App\Support\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ItAssetController extends Controller
{
    private function getOptionLists(): array
    {
        $departemenOptions = DataDepartemen::where('status_departemen', 'aktif')
            ->orderBy('nama_departemen')
            ->get();
        $departemens = $departemenOptions->pluck('nama_departemen')->toArray();

        return [
            'departemenList' => $departemens,
            'departemenOptions' => $departemenOptions,
            'lokasiList' => [
                'Kantor Pusat',
                'Plant 1',
                'Plant 2',
                'Gudang Logistik',
                'Gedung Utama Lt. 1',
                'Gedung Utama Lt. 2',
                'Gedung Utama Lt. 3',
            ],
            'areaList' => [
                'Ruang Server',
                'Ruang IT & NOC',
                'Kantor Finance & Accounting',
                'Ruang HRD & GA',
                'Ruang Engineering',
                'Area Produksi',
                'Workshop',
                'Lobby / Front Office',
            ],
            'statusPenggunaanList' => [
                'Digunakan',
                'Cadangan',
                'Dalam Perbaikan',
                'Tidak Digunakan / Afkir',
            ],
            'kondisiList' => [
                'Baik',
                'Cukup Baik',
                'Rusak Ringan',
                'Rusak Berat',
            ],
            'kepemilikanList' => [
                'Milik Perusahaan',
                'Sewa / Rental',
                'Leasing',
                'Hibah / Pinjam',
            ],
        ];
    }

    private function resolveActiveKategori(?string $raw): ?string
    {
        return match (strtolower(trim((string) $raw))) {
            'pc' => 'PC',
            'laptop' => 'Laptop',
            default => null,
        };
    }

    private function computeAssetConditionSummary(?string $activeKategori = null): array
    {
        return DataPc::computeConditionSummary($activeKategori);
    }

    public function index(Request $request)
    {
        $perPage = in_array((int) $request->per_page, [10, 30, 50, 100]) ? (int) $request->per_page : 10;
        $activeKategori = $this->resolveActiveKategori($request->input('kategori'));

        if (SimMwtAset::aktif()) {
            try {
                SimMwtAset::sinkron();
            } catch (\Throwable $e) {
                report($e);
                session()->now('warning', 'Data dari sim-mwt gagal diambil; yang tampil adalah salinan terakhir.');
            }
        }

        $baseQuery = fn () => DataPc::when($activeKategori, fn ($q) => $q->where('kategori', $activeKategori));

        // Metrik Ringkasan KPI Kondisi Aset Aktual
        $summary = $this->computeAssetConditionSummary($activeKategori);

        $assetsQuery = $baseQuery()->with([
            'karyawan',
            'jadwalPreventif',
            'latestFormulirPreventif',
            'activeKerusakan',
        ])
            ->withCount([
                'jadwalPreventif',
                'formulirPreventif',
                'kerusakan',
            ])
            ->when($request->q, function ($q, $v) {
                $q->where(function ($x) use ($v) {
                    $x->where('kode_inventaris', 'like', "%{$v}%")
                        ->orWhere('nama_pc', 'like', "%{$v}%")
                        ->orWhere('alias', 'like', "%{$v}%")
                        ->orWhere('merek', 'like', "%{$v}%")
                        ->orWhere('model', 'like', "%{$v}%")
                        ->orWhere('departemen', 'like', "%{$v}%")
                        ->orWhere('departemen_pemilik', 'like', "%{$v}%")
                        ->orWhere('departemen_pengguna', 'like', "%{$v}%")
                        ->orWhere('sub_departemen', 'like', "%{$v}%")
                        ->orWhere('lokasi_perangkat', 'like', "%{$v}%")
                        ->orWhereHas('karyawan', fn ($k) => $k->where('nama_karyawan', 'like', "%{$v}%")
                            ->orWhere('nomor_induk_karyawan', 'like', "%{$v}%")
                            ->orWhere('sub_departemen', 'like', "%{$v}%"));
                });
            })
            ->when($request->departemen, function ($q, $dept) {
                $q->where(function ($x) use ($dept) {
                    $x->where('departemen', $dept)
                      ->orWhere('departemen_pengguna', $dept)
                      ->orWhere('departemen_pemilik', $dept)
                      ->orWhere('sub_departemen', $dept)
                      ->orWhereHas('karyawan', fn ($k) => $k->where('departemen', $dept)->orWhere('sub_departemen', $dept));
                });
            })
            ->when($request->status_pc, fn ($q, $s) => $q->where('status_pc', $s))
            ->when($request->status_penggunaan, function ($q, $sp) {
                if ($sp === 'Tidak Digunakan / Afkir') {
                    $q->whereIn('status_penggunaan', ['Tidak Digunakan', 'Tidak Digunakan / Afkir']);
                } else {
                    $q->where('status_penggunaan', $sp);
                }
            })
            ->when($request->filled('perlu_peremajaan'), fn ($q) => $q->where('perlu_peremajaan', $request->boolean('perlu_peremajaan')))
            ->when($request->kondisi, function ($q, $kondisi) {
                if ($kondisi === 'prima') {
                    $q->where('status_pc', 'aktif')
                      ->where(function ($u) {
                          $u->whereNull('status_penggunaan')
                            ->orWhereNotIn('status_penggunaan', ['Dalam Perbaikan', 'Tidak Digunakan', 'Tidak Digunakan / Afkir']);
                      })
                      ->whereDoesntHave('activeKerusakan')
                      ->whereHas('latestFormulirPreventif', fn ($sub) => $sub->where('kondisi_setelah_preventif', 'berfungsi_normal'));
                } elseif ($kondisi === 'belum_diperiksa') {
                    $q->where('status_pc', 'aktif')
                      ->where(function ($u) {
                          $u->whereNull('status_penggunaan')
                            ->orWhereNotIn('status_penggunaan', ['Dalam Perbaikan', 'Tidak Digunakan', 'Tidak Digunakan / Afkir']);
                      })
                      ->whereDoesntHave('activeKerusakan')
                      ->whereDoesntHave('latestFormulirPreventif');
                } elseif ($kondisi === 'perlu_pantauan') {
                    $q->whereIn('status_pc', ['aktif', 'rusak'])
                      ->where(function ($u) {
                          $u->whereNull('status_penggunaan')
                            ->orWhereNotIn('status_penggunaan', ['Tidak Digunakan', 'Tidak Digunakan / Afkir']);
                      })
                      ->where(function ($sub) {
                          $sub->where('status_pc', 'rusak')
                              ->orWhere('status_penggunaan', 'Dalam Perbaikan')
                              ->orWhereHas('activeKerusakan')
                              ->orWhereHas('latestFormulirPreventif', fn ($f) => $f->whereIn('kondisi_setelah_preventif', ['ada_masalah', 'perlu_pemantauan', 'rusak_perlu_perbaikan']));
                      });
                } elseif ($kondisi === 'tidak_aktif' || $kondisi === 'afkir') {
                    $q->where(function ($sub) {
                        $sub->whereIn('status_pc', ['tidak_digunakan', 'dipensiunkan'])
                            ->orWhereIn('status_penggunaan', ['Tidak Digunakan', 'Tidak Digunakan / Afkir']);
                    });
                }
            })
            ->orderBy('kode_inventaris', 'asc');

        $assets = $assetsQuery->paginate($perPage)->withQueryString();

        $departemenList = DataDepartemen::where('status_departemen', 'aktif')
            ->orderBy('nama_departemen')
            ->pluck('nama_departemen');

        return view('assets.index', compact('assets', 'summary', 'departemenList', 'activeKategori'));
    }

    public function create(Request $request)
    {
        if (SimMwtAset::aktif()) {
            return $this->formSimMwt(new DataPc(['kategori' => $this->resolveActiveKategori($request->input('kategori')) ?? 'PC']));
        }
        $karyawanList = DataKaryawan::where('status_karyawan', 'aktif')->orderBy('nama_karyawan')->get();
        $teknisiList = AkunPengguna::where('status_akun', 'aktif')->orderBy('nama_lengkap')->get();
        $defaultKategori = $this->resolveActiveKategori($request->input('kategori')) ?? 'PC';

        $asset = new DataPc([
            'kategori' => $defaultKategori,
            'status_pc' => 'aktif',
            'status_penggunaan' => 'Digunakan',
            'kondisi' => 'Baik',
            'kepemilikan_aset' => 'Milik Perusahaan',
            'sistem_operasi' => 'Windows 11 Pro 64-bit',
            'tanggal_beli' => now()->toDateString(),
            'perlu_peremajaan' => false,
        ]);

        return view('assets.form', array_merge([
            'asset' => $asset,
            'karyawanList' => $karyawanList,
            'teknisiList' => $teknisiList,
        ], $this->getOptionLists()));
    }

    public function store(Request $request)
    {
        if (SimMwtAset::aktif()) {
            return $this->storeSimMwt($request);
        }
        $data = $request->validate([
            'kode_inventaris' => ['nullable', 'string', 'max:100', 'unique:data_pc,kode_inventaris'],
            'kategori' => ['nullable', 'string', 'max:50'],
            'merek' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'nomor_seri' => ['nullable', 'string', 'max:100', 'unique:data_pc,nomor_seri'],
            'alias' => ['nullable', 'string', 'max:150'],
            'nama_pc' => ['nullable', 'string', 'max:150'],
            'departemen_pemilik' => ['nullable', 'string', 'max:150'],
            'status_penggunaan' => ['nullable', 'string', 'max:50'],
            'kondisi' => ['nullable', 'string', 'max:50'],
            'perlu_peremajaan' => ['nullable'],
            'pic_pengguna' => ['nullable', 'string', 'max:150'],
            'karyawan_penanggung_jawab_id' => ['nullable', 'exists:data_karyawan,data_karyawan_id'],
            'pic_nama_baru' => ['nullable', 'string', 'max:150'],
            'pic_nik_baru' => ['nullable', 'string', 'max:50'],
            'departemen_pengguna' => ['nullable', 'string', 'max:150'],
            'sub_departemen' => ['nullable', 'string', 'max:150'],
            'departemen' => ['nullable', 'string', 'max:150'],
            'lokasi_aset' => ['nullable', 'string', 'max:150'],
            'lokasi_perangkat' => ['nullable', 'string', 'max:150'],
            'area_aset' => ['nullable', 'string', 'max:150'],
            'tanggal_beli' => ['nullable', 'date'],
            'tanggal_perolehan' => ['nullable', 'date'],
            'negara_asal' => ['nullable', 'string', 'max:100'],
            'kepemilikan_aset' => ['nullable', 'string', 'max:100'],
            'nilai_perolehan' => ['nullable'],
            'gambar_aset' => ['nullable', 'image', 'max:5120'],
            'detail_spek' => ['nullable', 'string'],
            'keterangan' => ['nullable', 'string'],
            'prosesor' => ['nullable', 'string', 'max:150'],
            'processor' => ['nullable', 'string', 'max:150'],
            'ram' => ['nullable', 'string', 'max:50'],
            'penyimpanan' => ['nullable', 'string', 'max:100'],
            'ssd_gb' => ['nullable', 'string', 'max:50'],
            'hdd_gb' => ['nullable', 'string', 'max:50'],
            'vga' => ['nullable', 'string', 'max:150'],
            'sistem_operasi' => ['nullable', 'string', 'max:100'],
            'mac_address' => ['nullable', 'string', 'max:50'],
            'data_lainnya_kunci' => ['nullable', 'array'],
            'data_lainnya_nilai' => ['nullable', 'array'],
            'status_pc' => ['nullable', 'in:aktif,rusak,tidak_digunakan,dipensiunkan'],
            'tanggal_rencana_preventif' => ['nullable', 'date'],
            'teknisi_id' => ['nullable', 'exists:akun_pengguna,akun_pengguna_id'],
            'action' => ['nullable', 'string'],
        ]);

        $isDraft = ($request->input('action') === 'draft');

        DB::transaction(function () use ($request, &$pc, $isDraft) {
            // 1. Resolve PIC / Karyawan
            $karyawanId = $request->input('karyawan_penanggung_jawab_id');
            $picInput = $request->input('pic_pengguna');

            if (! $karyawanId && ! empty($picInput)) {
                if (preg_match('/^(.*?)\s*\((.*?)\)$/', $picInput, $m)) {
                    $found = DataKaryawan::where('nomor_induk_karyawan', trim($m[2]))->first();
                    if ($found) {
                        $karyawanId = $found->data_karyawan_id;
                    }
                }
                if (! $karyawanId) {
                    $found = DataKaryawan::where('nama_karyawan', trim($picInput))->first();
                    if ($found) {
                        $karyawanId = $found->data_karyawan_id;
                    }
                }
                if (! $karyawanId) {
                    $deptPic = $request->input('departemen_pengguna') ?: $request->input('departemen_pemilik') ?: 'Umum';
                    $nik = ! empty($request->input('pic_nik_baru'))
                        ? $request->input('pic_nik_baru')
                        : DataKaryawan::generateUniqueNik($deptPic, trim($picInput));
                    $karyawan = DataKaryawan::create([
                        'nomor_induk_karyawan' => $nik,
                        'nama_karyawan' => trim($picInput),
                        'departemen' => $deptPic,
                        'sub_departemen' => $request->input('sub_departemen'),
                        'jabatan' => 'Staf Pengguna PC',
                        'lokasi_kerja' => $request->input('lokasi_aset') ?: $request->input('lokasi_perangkat') ?: 'Kantor Utama',
                        'status_karyawan' => 'aktif',
                    ]);
                    $karyawanId = $karyawan->data_karyawan_id;
                }
            } elseif (! $karyawanId && ! empty($request->input('pic_nama_baru'))) {
                $deptPic = $request->input('departemen') ?: $request->input('departemen_pengguna') ?: 'Umum';
                $nik = ! empty($request->input('pic_nik_baru'))
                    ? $request->input('pic_nik_baru')
                    : DataKaryawan::generateUniqueNik($deptPic, $request->input('pic_nama_baru'));
                $karyawan = DataKaryawan::firstOrCreate(
                    ['nomor_induk_karyawan' => $nik],
                    [
                        'nama_karyawan' => $request->input('pic_nama_baru'),
                        'departemen' => $deptPic,
                        'jabatan' => 'Staf Pengguna PC',
                        'lokasi_kerja' => $request->input('lokasi_perangkat') ?: $request->input('lokasi_aset') ?: 'Kantor Utama',
                        'status_karyawan' => 'aktif',
                    ]
                );
                $karyawanId = $karyawan->data_karyawan_id;
            }

            // Auto-fill from Karyawan if needed
            $karyawanRecord = $karyawanId ? DataKaryawan::find($karyawanId) : null;

            // 2. Resolve field values
            $namaPc = $request->input('nama_pc');
            if (empty($namaPc)) {
                $namaPc = $request->input('alias')
                    ?: trim(($request->input('merek') ?? '') . ' ' . ($request->input('model') ?? 'PC'))
                    ?: 'PC Desktop';
            }

            $departemenPengguna = $request->input('departemen_pengguna')
                ?: ($request->input('departemen') ?: ($karyawanRecord?->departemen ?: ($request->input('departemen_pemilik') ?: 'Umum')));
            $departemenPemilik = $request->input('departemen_pemilik') ?: $departemenPengguna;
            $departemenUtama = $departemenPengguna;
            $subDepartemen = $request->input('sub_departemen') ?: ($karyawanRecord?->sub_departemen ?: null);

            $lokasiAset = $request->input('lokasi_aset')
                ?: ($request->input('lokasi_perangkat') ?: ($karyawanRecord?->lokasi_kerja ?: null));

            $statusPenggunaan = $request->input('status_penggunaan', 'Digunakan');
            $statusPc = $request->input('status_pc');
            if (empty($statusPc)) {
                $statusPc = match($statusPenggunaan) {
                    'Dalam Perbaikan' => 'rusak',
                    'Tidak Digunakan / Afkir' => 'tidak_digunakan',
                    default => 'aktif',
                };
            }

            $tanggalBeli = $request->input('tanggal_beli')
                ?: ($request->input('tanggal_perolehan') ?: now()->toDateString());

            // Storage / Penyimpanan
            $penyimpanan = $request->input('penyimpanan');
            if (empty($penyimpanan)) {
                $parts = [];
                if (! empty($request->input('ssd_gb'))) {
                    $parts[] = 'SSD ' . trim($request->input('ssd_gb')) . ' GB';
                }
                if (! empty($request->input('hdd_gb'))) {
                    $parts[] = 'HDD ' . trim($request->input('hdd_gb')) . ' GB';
                }
                $penyimpanan = ! empty($parts) ? implode(' + ', $parts) : null;
            }

            // Nilai Perolehan (numeric cleaner)
            $nilaiPerolehan = $request->input('nilai_perolehan');
            if ($nilaiPerolehan !== null && $nilaiPerolehan !== '') {
                $clean = preg_replace('/[^0-9]/', '', (string) $nilaiPerolehan);
                $nilaiPerolehan = $clean !== '' ? (float) $clean : null;
            } else {
                $nilaiPerolehan = null;
            }

            // Gambar Aset
            $gambarPath = null;
            if ($request->hasFile('gambar_aset')) {
                $file = $request->file('gambar_aset');
                $fileName = 'asset_' . time() . '_' . str()->random(8) . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('assets', $fileName, 'public');
                $gambarPath = '/storage/' . $path;
            }

            // Data Lainnya
            $dataLainnya = [];
            $kunci = $request->input('data_lainnya_kunci', []);
            $nilai = $request->input('data_lainnya_nilai', []);
            if (is_array($kunci) && is_array($nilai)) {
                foreach ($kunci as $i => $k) {
                    $k = trim($k ?? '');
                    $v = trim($nilai[$i] ?? '');
                    if ($k !== '' || $v !== '') {
                        $dataLainnya[] = ['kunci' => $k, 'nilai' => $v];
                    }
                }
            }

            $kodeInventaris = ! empty($request->input('kode_inventaris'))
                ? $request->input('kode_inventaris')
                : self::generateKodeInventaris($request->input('kategori', 'PC'), $request->input('tanggal_beli'));

            $prosesor = $request->input('prosesor') ?: $request->input('processor');
            $authUser = auth()->user();
            $creatorLabel = $authUser ? ($authUser->name . ' (' . ($authUser->username ?: 'user') . ')') : 'Administrator IT';

            $pc = DataPc::create([
                'kode_inventaris' => $kodeInventaris,
                'kategori' => $request->input('kategori', 'PC') ?: 'PC',
                'nama_pc' => $namaPc,
                'merek' => $request->input('merek'),
                'model' => $request->input('model'),
                'alias' => $request->input('alias'),
                'nomor_seri' => $request->input('nomor_seri'),
                'departemen_pemilik' => $departemenPemilik,
                'status_penggunaan' => $statusPenggunaan,
                'kondisi' => $request->input('kondisi', 'Baik') ?: 'Baik',
                'perlu_peremajaan' => $request->boolean('perlu_peremajaan'),
                'karyawan_penanggung_jawab_id' => $karyawanId,
                'departemen_pengguna' => $departemenPengguna,
                'sub_departemen' => $subDepartemen,
                'departemen' => $departemenUtama,
                'lokasi_perangkat' => $lokasiAset,
                'area_aset' => $request->input('area_aset'),
                'tanggal_beli' => $tanggalBeli,
                'tanggal_perolehan' => $tanggalBeli,
                'negara_asal' => $request->input('negara_asal'),
                'kepemilikan_aset' => $request->input('kepemilikan_aset', 'Milik Perusahaan') ?: 'Milik Perusahaan',
                'nilai_perolehan' => $nilaiPerolehan,
                'gambar_aset' => $gambarPath,
                'detail_spek' => $request->input('detail_spek'),
                'prosesor' => $prosesor,
                'ram' => $request->input('ram'),
                'penyimpanan' => $penyimpanan,
                'ssd_gb' => $request->input('ssd_gb'),
                'hdd_gb' => $request->input('hdd_gb'),
                'vga' => $request->input('vga'),
                'sistem_operasi' => $request->input('sistem_operasi', 'Windows 11 Pro 64-bit'),
                'mac_address' => $request->input('mac_address'),
                'status_pc' => $statusPc,
                'token_qr' => 'QR-PC-' . str()->upper(str()->random(10)),
                'keterangan' => $request->input('keterangan') ?: $request->input('detail_spek'),
                'data_lainnya' => ! empty($dataLainnya) ? $dataLainnya : null,
                'is_draft' => $isDraft,
                'dibuat_oleh' => $creatorLabel,
                'created_by_user_id' => $authUser?->id,
            ]);

            if (! $isDraft && $request->filled('tanggal_rencana_preventif')) {
                $tglRencana = $request->input('tanggal_rencana_preventif');
                $teknisi = AkunPengguna::where('peran', 'teknisi')->where('status_akun', 'aktif')->first()
                    ?: AkunPengguna::where('status_akun', 'aktif')->first();

                $jadwal = JadwalPreventif::create([
                    'data_pc_id' => $pc->data_pc_id,
                    'tahun' => (int) date('Y', strtotime($tglRencana)),
                    'tanggal_rencana' => $tglRencana,
                    'status_jadwal' => 'terjadwal',
                    'teknisi_id' => $teknisi?->akun_pengguna_id,
                    'keterangan' => 'Jadwal preventif awal dibuat bersama pendaftaran aset.',
                ]);

                KonfirmasiKaryawan::create([
                    'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                    'data_karyawan_id' => $karyawanId,
                    'nama_pic' => $karyawanRecord?->nama_karyawan ?: ($request->input('pic_nama_baru') ?: $request->input('pic_pengguna')),
                    'status_konfirmasi' => 'menunggu',
                    'token_qr' => 'QR-KONF-' . str()->upper(str()->random(10)),
                ]);
            }
        });

        $autoSchedule = null;
        if (! $isDraft && ! $request->filled('tanggal_rencana_preventif')) {
            $autoSchedule = \App\Services\TemplatePmService::scheduleSingleNewAsset($pc, $authUser?->akunPenggunaId());
        }

        $msg = $isDraft
            ? 'Data Aset ' . ($pc->kategori ?: 'Komputer') . ' berhasil disimpan sebagai draft.'
            : 'Data Aset ' . ($pc->kategori ?: 'Komputer') . ' dan Label QR Code berhasil dibuat.';
        if ($autoSchedule) {
            $msg .= ' Jadwal preventif otomatis diset pada ' . $autoSchedule->tanggal_rencana->translatedFormat('l, d M Y') . '.';
        }

        $redirectParams = in_array($pc->kategori, ['PC', 'Laptop'], true) ? ['kategori' => $pc->kategori] : [];

        return redirect()->route('assets.index', $redirectParams)->with('success', $msg);
    }

    // ------------------------------------------------- jalur sim-mwt (form & validasi sama dengan sim-mwt)

    private function formSimMwt(DataPc $asset)
    {
        $aset = $asset->exists ? SimMwtAset::cari($asset->kode_inventaris) : null;

        return view('assets.form-simmwt', ['asset' => $asset, 'aset' => $aset] + SimMwtAset::opsi($aset));
    }

    private function validasiSimMwt(Request $request, ?object $aset = null): array
    {
        $bukanKaryawan = $request->boolean('pic_bukan_karyawan');
        preg_match('/\(([^()]+)\)\s*$/', (string) $request->input('pic_karyawan'), $m);

        $request->merge([
            'asset_pic_nik' => $bukanKaryawan ? null : ($m[1] ?? null),
            'asset_pic' => $bukanKaryawan
                ? $request->input('asset_pic')
                : trim(preg_replace('/\([^()]+\)\s*$/', '', (string) $request->input('pic_karyawan'))),
            'asset_value' => preg_replace('/[^0-9]/', '', (string) $request->input('asset_value')),
        ]);

        $picWajib = $request->input('asset_use') !== 'Spare';

        $subDepartemen = function (string $induk) use ($request) {
            $anak = DB::connection('simmwt')->table('departemen')->where('id_departemen_induk', (int) $request->input($induk));

            return [
                (clone $anak)->exists() ? 'required' : 'nullable',
                Rule::in((clone $anak)->pluck('id')->all()),
            ];
        };

        $angka = array_fill_keys(
            array_map(fn ($k) => "spesifikasi.$k", SimMwtAset::SPESIFIKASI_ANGKA),
            ['nullable', 'numeric', 'min:0']
        );

        // Tiap kunci spesifikasi wajib punya rule, kalau tidak validate() membuangnya.
        $angka += array_fill_keys(array_map(fn ($k) => "spesifikasi.$k", array_keys(SimMwtAset::SPESIFIKASI)), ['nullable', 'string', 'max:255']);

        return $request->validate($angka + [
            'asset_category_id' => ['required', Rule::in(array_keys(SimMwtAset::kategori()))],
            'asset_brand' => ['required', 'string', 'max:255'],
            'asset_model' => ['required', 'string', 'max:255'],
            'asset_serial_number' => ['nullable', 'string', 'max:255'],
            'alias' => ['nullable', 'string', 'max:255'],
            'asset_use' => ['required', Rule::in(SimMwtAset::PENGGUNAAN)],
            // Data lama sim-mwt bisa memakai nilai di luar daftar; nilai yang sudah tersimpan tetap diterima.
            'asset_condition' => ['required', Rule::in([...SimMwtAset::KONDISI, $aset?->asset_condition])],
            'asset_ownership' => ['required', Rule::in([...SimMwtAset::KEPEMILIKAN, $aset?->asset_ownership])],
            'asset_borrow_from' => ['required_if:asset_ownership,Aset pinjaman', 'nullable', 'string', 'max:255'],
            'department_id' => ['required', 'exists:simmwt.departemen,id'],
            'sub_department_id' => $subDepartemen('department_id'),
            'user_department_id' => ['required', 'exists:simmwt.departemen,id'],
            'sub_user_department_id' => $subDepartemen('user_department_id'),
            'asset_pic_nik' => $bukanKaryawan ? ['nullable'] : [$picWajib ? 'required' : 'nullable', 'exists:simmwt.karyawan,nik'],
            'asset_pic' => [$bukanKaryawan && $picWajib ? 'required' : 'nullable', 'string', 'max:255'],
            'plant_id' => ['required', 'exists:simmwt.plant,id'],
            'id_departemen_area' => ['nullable', 'exists:simmwt.departemen_area,id'],
            'standar_perangkat_id' => ['nullable', 'exists:simmwt.master_standar_perangkat,id'],
            'asset_purchase_date' => ['required', 'date'],
            'garansi_berakhir_at' => ['nullable', 'date'],
            'tanggal_pengoperasian' => ['nullable', 'date'],
            'asset_country' => ['nullable', 'string', 'max:100'],
            'asset_value' => ['required', 'numeric', 'min:0'],
            'perlu_peremajaan' => ['nullable', 'boolean'],
            'asset_description' => ['nullable', 'string'],
            'spesifikasi' => ['nullable', 'array'],
            'extra_nama' => ['nullable', 'array'],
            'extra_nilai' => ['nullable', 'array'],
            'foto' => ['nullable', 'array', 'max:3'],
            // ponytail: batas 2 MB per foto, tidak mengompres otomatis seperti sim-mwt.
            'foto.*' => ['image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'komentar' => [$aset ? 'required' : 'nullable', 'string', 'max:1000'],
        ], [
            'asset_pic_nik.required' => 'Pilih PIC dari daftar karyawan, atau centang "PIC bukan karyawan".',
            'asset_pic.required' => 'Tulis nama PIC (line, area, atau pihak luar).',
            'komentar.required' => 'Tulis keterangan perubahan.',
        ]);
    }

    private function storeSimMwt(Request $request)
    {
        $data = $this->validasiSimMwt($request);
        $pc = SimMwtAset::tambah($data, $request->file('foto', []));

        $user = $request->user();
        $pc->update(['dibuat_oleh' => "{$user->name} ({$user->username})", 'created_by_user_id' => $user->id]);

        $pesan = "Aset {$pc->kode_inventaris} tersimpan di sim-mwt beserta label QR-nya.";
        if ($jadwal = \App\Services\TemplatePmService::scheduleSingleNewAsset($pc, $user->akunPenggunaId())) {
            $pesan .= ' Jadwal preventif otomatis diset pada '.$jadwal->tanggal_rencana->translatedFormat('l, d M Y').'.';
        }

        return redirect()->route('assets.index', ['kategori' => $pc->kategori])->with('success', $pesan);
    }

    private function updateSimMwt(Request $request, DataPc $asset)
    {
        $data = $this->validasiSimMwt($request, SimMwtAset::cari($asset->kode_inventaris));
        $user = $request->user();
        $pc = SimMwtAset::ubah($asset, $data, $request->file('foto', []), $data['komentar'], $user->name);
        $pc->update(['diperbarui_oleh' => "{$user->name} ({$user->username})", 'updated_by_user_id' => $user->id]);

        return redirect()->route('assets.index', ['kategori' => $pc->kategori])->with('success', "Aset {$pc->kode_inventaris} diperbarui di sim-mwt.");
    }

    public function show(DataPc $asset, WeightedProductService $wpService)
    {
        $asset->load([
            'karyawan',
            'jadwalPreventif.teknisi',
            'jadwalPreventif.formulir.validasi',
            'jadwalPreventif.konfirmasiTerakhir',
            'jadwalPreventif.riwayatPenjadwalan',
            'kerusakan.teknisi',
            'kerusakan.pelapor',
        ]);

        $wpEvaluation = $wpService->evaluateSingle($asset);

        return view('assets.show', compact('asset', 'wpEvaluation'));
    }

    public function exportWp(WeightedProductService $wpService)
    {
        $evaluation = $wpService->evaluateAll();
        $filename = 'rekap_kelayakan_pc_wp_' . date('Ymd_His') . '.xlsx';

        return ExcelHelper::exportPenilaianWp($evaluation['items'], $filename);
    }

    public function edit(DataPc $asset)
    {
        if (SimMwtAset::punya($asset)) {
            return $this->formSimMwt($asset);
        }
        $karyawanList = DataKaryawan::where('status_karyawan', 'aktif')->orderBy('nama_karyawan')->get();
        $teknisiList = AkunPengguna::where('status_akun', 'aktif')->orderBy('nama_lengkap')->get();

        return view('assets.form', array_merge([
            'asset' => $asset,
            'karyawanList' => $karyawanList,
            'teknisiList' => $teknisiList,
        ], $this->getOptionLists()));
    }

    public function update(Request $request, DataPc $asset)
    {
        if (SimMwtAset::punya($asset)) {
            return $this->updateSimMwt($request, $asset);
        }
        $data = $request->validate([
            'kode_inventaris' => ['nullable', 'string', 'max:100', Rule::unique('data_pc', 'kode_inventaris')->ignore($asset->data_pc_id, 'data_pc_id')],
            'kategori' => ['nullable', 'string', 'max:50'],
            'merek' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'nomor_seri' => ['nullable', 'string', 'max:100', Rule::unique('data_pc', 'nomor_seri')->ignore($asset->data_pc_id, 'data_pc_id')],
            'alias' => ['nullable', 'string', 'max:150'],
            'nama_pc' => ['nullable', 'string', 'max:150'],
            'departemen_pemilik' => ['nullable', 'string', 'max:150'],
            'status_penggunaan' => ['nullable', 'string', 'max:50'],
            'kondisi' => ['nullable', 'string', 'max:50'],
            'perlu_peremajaan' => ['nullable'],
            'pic_pengguna' => ['nullable', 'string', 'max:150'],
            'karyawan_penanggung_jawab_id' => ['nullable', 'exists:data_karyawan,data_karyawan_id'],
            'pic_nama_baru' => ['nullable', 'string', 'max:150'],
            'pic_nik_baru' => ['nullable', 'string', 'max:50'],
            'departemen_pengguna' => ['nullable', 'string', 'max:150'],
            'sub_departemen' => ['nullable', 'string', 'max:150'],
            'departemen' => ['nullable', 'string', 'max:150'],
            'lokasi_aset' => ['nullable', 'string', 'max:150'],
            'lokasi_perangkat' => ['nullable', 'string', 'max:150'],
            'area_aset' => ['nullable', 'string', 'max:150'],
            'tanggal_beli' => ['nullable', 'date'],
            'tanggal_perolehan' => ['nullable', 'date'],
            'negara_asal' => ['nullable', 'string', 'max:100'],
            'kepemilikan_aset' => ['nullable', 'string', 'max:100'],
            'nilai_perolehan' => ['nullable'],
            'gambar_aset' => ['nullable', 'image', 'max:5120'],
            'detail_spek' => ['nullable', 'string'],
            'keterangan' => ['nullable', 'string'],
            'prosesor' => ['nullable', 'string', 'max:150'],
            'processor' => ['nullable', 'string', 'max:150'],
            'ram' => ['nullable', 'string', 'max:50'],
            'penyimpanan' => ['nullable', 'string', 'max:100'],
            'ssd_gb' => ['nullable', 'string', 'max:50'],
            'hdd_gb' => ['nullable', 'string', 'max:50'],
            'vga' => ['nullable', 'string', 'max:150'],
            'sistem_operasi' => ['nullable', 'string', 'max:100'],
            'mac_address' => ['nullable', 'string', 'max:50'],
            'data_lainnya_kunci' => ['nullable', 'array'],
            'data_lainnya_nilai' => ['nullable', 'array'],
            'status_pc' => ['nullable', 'in:aktif,rusak,tidak_digunakan,dipensiunkan'],
            'action' => ['nullable', 'string'],
        ]);

        // Resolve PIC
        $karyawanId = $request->input('karyawan_penanggung_jawab_id');
        $picInput = $request->input('pic_pengguna');

        if (! $karyawanId && ! empty($picInput)) {
            if (preg_match('/^(.*?)\s*\((.*?)\)$/', $picInput, $m)) {
                $found = DataKaryawan::where('nomor_induk_karyawan', trim($m[2]))->first();
                if ($found) {
                    $karyawanId = $found->data_karyawan_id;
                }
            }
            if (! $karyawanId) {
                $found = DataKaryawan::where('nama_karyawan', trim($picInput))->first();
                if ($found) {
                    $karyawanId = $found->data_karyawan_id;
                }
            }
            if (! $karyawanId) {
                $deptPic = $request->input('departemen_pengguna') ?: $request->input('departemen_pemilik') ?: 'Umum';
                $nik = ! empty($request->input('pic_nik_baru'))
                    ? $request->input('pic_nik_baru')
                    : DataKaryawan::generateUniqueNik($deptPic, trim($picInput));
                $karyawan = DataKaryawan::create([
                    'nomor_induk_karyawan' => $nik,
                    'nama_karyawan' => trim($picInput),
                    'departemen' => $deptPic,
                    'jabatan' => 'Staf Pengguna PC',
                    'lokasi_kerja' => $request->input('lokasi_aset') ?: $request->input('lokasi_perangkat') ?: 'Kantor Utama',
                    'status_karyawan' => 'aktif',
                ]);
                $karyawanId = $karyawan->data_karyawan_id;
            }
        } elseif (! $karyawanId && ! empty($request->input('pic_nama_baru'))) {
            $deptPic = $request->input('departemen') ?: $request->input('departemen_pengguna') ?: 'Umum';
            $nik = ! empty($request->input('pic_nik_baru'))
                ? $request->input('pic_nik_baru')
                : DataKaryawan::generateUniqueNik($deptPic, $request->input('pic_nama_baru'));
            $karyawan = DataKaryawan::firstOrCreate(
                ['nomor_induk_karyawan' => $nik],
                [
                    'nama_karyawan' => $request->input('pic_nama_baru'),
                    'departemen' => $deptPic,
                    'jabatan' => 'Staf Pengguna PC',
                    'lokasi_kerja' => $request->input('lokasi_perangkat') ?: $request->input('lokasi_aset') ?: 'Kantor Utama',
                    'status_karyawan' => 'aktif',
                ]
            );
            $karyawanId = $karyawan->data_karyawan_id;
        }

        $namaPc = $request->input('nama_pc');
        if (empty($namaPc)) {
            $namaPc = $request->input('alias')
                ?: trim(($request->input('merek') ?? '') . ' ' . ($request->input('model') ?? 'PC'))
                ?: $asset->nama_pc;
        }

        $departemenPengguna = $request->input('departemen_pengguna') ?: $request->input('departemen') ?: $asset->departemen_pengguna;
        $departemenPemilik = $request->input('departemen_pemilik') ?: $asset->departemen_pemilik ?: $departemenPengguna;
        $subDepartemen = $request->has('sub_departemen') ? $request->input('sub_departemen') : $asset->sub_departemen;
        $lokasiAset = $request->has('lokasi_aset')
            ? ($request->input('lokasi_aset') ?: null)
            : ($request->input('lokasi_perangkat') ?: $asset->lokasi_perangkat);

        $statusPenggunaan = $request->input('status_penggunaan', $asset->status_penggunaan ?: 'Digunakan');
        $statusPc = $request->input('status_pc');
        if (empty($statusPc)) {
            $statusPc = match($statusPenggunaan) {
                'Dalam Perbaikan' => 'rusak',
                'Tidak Digunakan / Afkir' => 'tidak_digunakan',
                default => 'aktif',
            };
        }

        $tanggalBeli = $request->input('tanggal_beli') ?: $request->input('tanggal_perolehan') ?: $asset->tanggal_beli;

        // Penyimpanan
        $penyimpanan = $request->input('penyimpanan');
        if (empty($penyimpanan)) {
            $parts = [];
            if (! empty($request->input('ssd_gb'))) {
                $parts[] = 'SSD ' . trim($request->input('ssd_gb')) . ' GB';
            }
            if (! empty($request->input('hdd_gb'))) {
                $parts[] = 'HDD ' . trim($request->input('hdd_gb')) . ' GB';
            }
            $penyimpanan = ! empty($parts) ? implode(' + ', $parts) : $asset->penyimpanan;
        }

        // Nilai Perolehan
        $nilaiPerolehan = $request->input('nilai_perolehan');
        if ($nilaiPerolehan !== null && $nilaiPerolehan !== '') {
            $clean = preg_replace('/[^0-9]/', '', (string) $nilaiPerolehan);
            $nilaiPerolehan = $clean !== '' ? (float) $clean : null;
        } else {
            $nilaiPerolehan = $asset->nilai_perolehan;
        }

        // Gambar Aset
        $gambarPath = $asset->gambar_aset;
        if ($request->hasFile('gambar_aset')) {
            $file = $request->file('gambar_aset');
            $fileName = 'asset_' . time() . '_' . str()->random(8) . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('assets', $fileName, 'public');
            $gambarPath = '/storage/' . $path;
        }

        // Data Lainnya
        $dataLainnya = [];
        $kunci = $request->input('data_lainnya_kunci', []);
        $nilai = $request->input('data_lainnya_nilai', []);
        if (is_array($kunci) && is_array($nilai)) {
            foreach ($kunci as $i => $k) {
                $k = trim($k ?? '');
                $v = trim($nilai[$i] ?? '');
                if ($k !== '' || $v !== '') {
                    $dataLainnya[] = ['kunci' => $k, 'nilai' => $v];
                }
            }
        }

        $prosesor = $request->input('prosesor') ?: $request->input('processor') ?: $asset->prosesor;
        $authUser = auth()->user();
        $updaterLabel = $authUser ? ($authUser->name . ' (' . ($authUser->username ?: 'user') . ')') : 'Administrator IT';

        $asset->update([
            'kode_inventaris' => $request->input('kode_inventaris', $asset->kode_inventaris),
            'kategori' => $request->input('kategori', $asset->kategori ?: 'PC'),
            'nama_pc' => $namaPc,
            'merek' => $request->input('merek', $asset->merek),
            'model' => $request->input('model', $asset->model),
            'alias' => $request->input('alias', $asset->alias),
            'nomor_seri' => $request->input('nomor_seri', $asset->nomor_seri),
            'departemen_pemilik' => $departemenPemilik,
            'status_penggunaan' => $statusPenggunaan,
            'kondisi' => $request->input('kondisi', $asset->kondisi ?: 'Baik'),
            'perlu_peremajaan' => $request->boolean('perlu_peremajaan'),
            'karyawan_penanggung_jawab_id' => $karyawanId,
            'departemen_pengguna' => $departemenPengguna,
            'sub_departemen' => $subDepartemen,
            'departemen' => $departemenPengguna,
            'lokasi_perangkat' => $lokasiAset,
            'area_aset' => $request->input('area_aset', $asset->area_aset),
            'tanggal_beli' => $tanggalBeli,
            'tanggal_perolehan' => $tanggalBeli,
            'negara_asal' => $request->input('negara_asal', $asset->negara_asal),
            'kepemilikan_aset' => $request->input('kepemilikan_aset', $asset->kepemilikan_aset ?: 'Milik Perusahaan'),
            'nilai_perolehan' => $nilaiPerolehan,
            'gambar_aset' => $gambarPath,
            'detail_spek' => $request->input('detail_spek', $asset->detail_spek),
            'prosesor' => $prosesor,
            'ram' => $request->input('ram', $asset->ram),
            'penyimpanan' => $penyimpanan,
            'ssd_gb' => $request->input('ssd_gb', $asset->ssd_gb),
            'hdd_gb' => $request->input('hdd_gb', $asset->hdd_gb),
            'vga' => $request->input('vga', $asset->vga),
            'sistem_operasi' => $request->input('sistem_operasi', $asset->sistem_operasi),
            'mac_address' => $request->input('mac_address', $asset->mac_address),
            'status_pc' => $statusPc,
            'keterangan' => $request->input('keterangan', $asset->keterangan),
            'data_lainnya' => ! empty($dataLainnya) ? $dataLainnya : ($asset->data_lainnya ?? null),
            'is_draft' => ($request->input('action') === 'draft'),
            'diperbarui_oleh' => $updaterLabel,
            'updated_by_user_id' => $authUser?->id,
        ]);

        $redirectParams = in_array($asset->kategori, ['PC', 'Laptop'], true) ? ['kategori' => $asset->kategori] : [];

        return redirect()->route('assets.index', $redirectParams)->with('success', 'Data Aset ' . ($asset->kategori ?: 'Komputer') . ' berhasil diperbarui.');
    }

    public function destroy(DataPc $asset)
    {
        $kode = $asset->kode_inventaris;
        $kategori = $asset->kategori;

        // Kalau dihapus di sini saja, sinkron berikutnya memunculkannya lagi.
        if (SimMwtAset::punya($asset)) {
            return back()->with('error', "Aset [{$kode}] berasal dari sim-mwt. Lepas atau hapus asetnya di sim-mwt.");
        }

        $totalRelasi = $asset->totalForeignRelationsCount();

        // Eksekusi Cascade Cleanup: hapus komputer beserta seluruh data anak terkait secara aman
        $asset->deleteWithRelations();

        $pesan = "Data aset [{$kode}] berhasil dihapus.";
        if ($totalRelasi > 0) {
            $pesan .= " Seluruh riwayat jadwal dan pemeriksaan terkait ({$totalRelasi} data) telah ikut dibersihkan secara aman.";
        }

        $redirectParams = in_array($kategori, ['PC', 'Laptop'], true) ? ['kategori' => $kategori] : [];

        return redirect()->route('assets.index', $redirectParams)->with('success', $pesan);
    }

    public function exportExcel(Request $request)
    {
        $activeKategori = $this->resolveActiveKategori($request->input('kategori'));

        $assets = DataPc::with(['karyawan'])
            ->when($activeKategori, fn ($q) => $q->where('kategori', $activeKategori))
            ->when($request->q, function ($q, $v) {
                $q->where(function ($x) use ($v) {
                    $x->where('kode_inventaris', 'like', "%{$v}%")
                        ->orWhere('nama_pc', 'like', "%{$v}%")
                        ->orWhere('alias', 'like', "%{$v}%")
                        ->orWhere('merek', 'like', "%{$v}%")
                        ->orWhere('model', 'like', "%{$v}%");
                });
            })
            ->when($request->status_pc, fn ($q, $s) => $q->where('status_pc', $s))
            ->latest('data_pc_id')
            ->get();

        $slug = $activeKategori ? strtolower($activeKategori) : 'komputer';
        $filename = "data_aset_{$slug}_" . date('Ymd_His') . '.xlsx';
        return ExcelHelper::exportAssets($assets, $filename);
    }

    public function exportCsv(Request $request)
    {
        return $this->exportExcel($request);
    }

    public function downloadTemplate()
    {
        return ExcelHelper::templateAssets('template_import_aset_komputer.xlsx');
    }

    private function buildAssetImportColMap(array $headerRow): array
    {
        $colMap = [];
        foreach ($headerRow as $colIdx => $title) {
            $t = strtolower(trim((string) $title));
            if ($t === '') {
                continue;
            }

            if (str_contains($t, 'kode') || str_contains($t, 'inventaris')) {
                $colMap['kode_inventaris'] = $colIdx;
            } elseif (str_contains($t, 'kategori')) {
                $colMap['kategori'] = $colIdx;
            } elseif (str_contains($t, 'sub') && (str_contains($t, 'dept') || str_contains($t, 'departemen') || str_contains($t, 'bagian'))) {
                $colMap['sub_departemen'] = $colIdx;
            } elseif (str_contains($t, 'departemen') || str_contains($t, 'dept')) {
                if (str_contains($t, 'pemilik')) {
                    $colMap['departemen_pemilik'] = $colIdx;
                } else {
                    $colMap['departemen_pengguna'] = $colIdx;
                }
            } elseif (str_contains($t, 'pic') || str_contains($t, 'karyawan') || str_contains($t, 'penanggung')) {
                $colMap['pic_pengguna'] = $colIdx;
            } elseif (str_contains($t, 'merek') || str_contains($t, 'merk') || str_contains($t, 'brand')) {
                $colMap['merek'] = $colIdx;
            } elseif (str_contains($t, 'model') || str_contains($t, 'tipe')) {
                $colMap['model'] = $colIdx;
            } elseif (str_contains($t, 'seri') || str_contains($t, 'serial') || preg_match('/\bsn\b/', $t)) {
                $colMap['nomor_seri'] = $colIdx;
            } elseif (str_contains($t, 'alias') || str_contains($t, 'nama pc') || str_contains($t, 'nama aset') || str_contains($t, 'nama perangkat') || str_contains($t, 'nama laptop')) {
                $colMap['alias'] = $colIdx;
            } elseif (str_contains($t, 'kepemilikan') || str_contains($t, 'milik aset')) {
                $colMap['kepemilikan_aset'] = $colIdx;
            } elseif (str_contains($t, 'pemilik')) {
                $colMap['departemen_pemilik'] = $colIdx;
            } elseif (str_contains($t, 'lokasi')) {
                $colMap['lokasi_aset'] = $colIdx;
            } elseif (str_contains($t, 'area')) {
                $colMap['area_aset'] = $colIdx;
            } elseif (str_contains($t, 'status')) {
                $colMap['status_penggunaan'] = $colIdx;
            } elseif (str_contains($t, 'kondisi')) {
                $colMap['kondisi'] = $colIdx;
            } elseif (str_contains($t, 'peremajaan')) {
                $colMap['perlu_peremajaan'] = $colIdx;
            } elseif (str_contains($t, 'nilai') || str_contains($t, 'harga') || str_contains($t, 'nominal')) {
                $colMap['nilai_perolehan'] = $colIdx;
            } elseif (str_contains($t, 'tanggal') || str_contains($t, 'tgl') || str_contains($t, 'beli')) {
                $colMap['tanggal_beli'] = $colIdx;
            } elseif (str_contains($t, 'asal') || str_contains($t, 'pembuat')) {
                $colMap['negara_asal'] = $colIdx;
            } elseif (str_contains($t, 'spek') || str_contains($t, 'detail')) {
                $colMap['detail_spek'] = $colIdx;
            } elseif (str_contains($t, 'processor') || str_contains($t, 'prosesor') || str_contains($t, 'cpu')) {
                $colMap['prosesor'] = $colIdx;
            } elseif (preg_match('/\bram\b/', $t)) {
                $colMap['ram'] = $colIdx;
            } elseif (str_contains($t, 'penyimpanan') || str_contains($t, 'storage')) {
                $colMap['penyimpanan'] = $colIdx;
            } elseif (str_contains($t, 'ssd')) {
                $colMap['ssd_gb'] = $colIdx;
            } elseif (str_contains($t, 'hdd')) {
                $colMap['hdd_gb'] = $colIdx;
            } elseif (str_contains($t, 'vga') || str_contains($t, 'gpu')) {
                $colMap['vga'] = $colIdx;
            } elseif (str_contains($t, 'operasi') || preg_match('/\bos\b/', $t)) {
                $colMap['sistem_operasi'] = $colIdx;
            } elseif (str_contains($t, 'mac')) {
                $colMap['mac_address'] = $colIdx;
            }
        }

        return $colMap;
    }

    private function parseImportDate(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        if (is_numeric($raw)) {
            try {
                $dt = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $raw);
                $year = (int) $dt->format('Y');
                if ($year >= 1990 && $year <= 2100) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable) {
                return null;
            }
        }

        $normalized = str_ireplace(
            ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember', 'Agu', 'Okt', 'Des'],
            ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec', 'Aug', 'Oct', 'Dec'],
            $raw
        );

        foreach (['Y-m-d', 'Y/m/d', 'd/m/Y', 'd-m-Y', 'd/m/y', 'd-m-y', 'd M Y', 'd M y'] as $fmt) {
            try {
                $dt = \Carbon\Carbon::createFromFormat($fmt, $normalized);
                if ($dt && $dt->format($fmt) === $normalized) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable) {
                // Coba format berikutnya
            }
        }

        try {
            return \Carbon\Carbon::parse($normalized)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseImportCurrency(string $raw): ?float
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        $cleanLabel = trim(str_ireplace(['rp', 'idr', ' '], '', $trimmed));
        if ($cleanLabel === '-' || strcasecmp($cleanLabel, 'n/a') === 0) {
            return 0.0;
        }

        $withoutDecimal = preg_replace('/[,\.]0{1,2}$/', '', $cleanLabel);
        $digits = preg_replace('/[^0-9]/', '', (string) $withoutDecimal);

        return $digits !== '' ? (float) $digits : null;
    }

    private function normalizeAssetCategory(string $raw): string
    {
        $val = trim($raw);
        $upper = strtoupper($val);

        return match (true) {
            $upper === 'PC' => 'PC',
            str_contains($upper, 'LAPTOP') || $upper === 'LP' => 'Laptop',
            str_contains($upper, 'SERVER') => 'Server',
            str_contains($upper, 'PRINTER') || str_contains($upper, 'SCANNER') => 'Printer / Scanner',
            str_contains($upper, 'JARINGAN') || str_contains($upper, 'SWITCH') => 'Jaringan / Switch',
            str_contains($upper, 'PERIFERAL') => 'Periferal Lainnya',
            default => $val,
        };
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'file_excel' => ['nullable', 'file', 'max:8192'],
            'file_csv' => ['nullable', 'file', 'max:8192'],
        ]);

        $file = $request->file('file_excel') ?: $request->file('file_csv');
        if (! $file) {
            return back()->withErrors(['file_excel' => 'Silakan pilih file Excel (.xlsx / .xls) untuk di-import.']);
        }

        try {
            $rows = ExcelHelper::readRows($file->getRealPath());
        } catch (\Throwable $e) {
            return back()->withErrors(['file_excel' => 'Gagal membaca file Excel: ' . $e->getMessage()]);
        }

        if (empty($rows) || count($rows) <= 1) {
            return back()->withErrors(['file_excel' => 'File Excel kosong atau tidak memiliki baris data.']);
        }

        $created = 0;
        $updated = 0;
        $skippedRows = [];
        $importedCategories = [];

        $colMap = $this->buildAssetImportColMap($rows[0] ?? []);

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            if (empty($row)) {
                continue;
            }

            $rowStr = implode(' ', array_map('strval', $row));
            if (str_contains($rowStr, '[WAJIB') || str_contains($rowStr, '[OPSIONAL') || str_contains($rowStr, 'PETUNJUK')) {
                continue;
            }

            $hasAnyData = false;
            foreach ($row as $cell) {
                if (trim((string) $cell) !== '') {
                    $hasAnyData = true;
                    break;
                }
            }
            if (! $hasAnyData) {
                continue;
            }

            $getVal = function ($key, $fallbackIdx = -1) use ($row, $colMap) {
                $idx = $colMap[$key] ?? $fallbackIdx;
                return ($idx >= 0 && isset($row[$idx])) ? trim((string) ($row[$idx] ?? '')) : '';
            };

            $kodeInv = isset($colMap['kode_inventaris']) ? $getVal('kode_inventaris') : '';
            $kategoriRaw = $getVal('kategori', 0);
            $kategori = $kategoriRaw !== '' ? $this->normalizeAssetCategory($kategoriRaw) : '';
            $picNama = $getVal('pic_pengguna', 1);
            $merek = $getVal('merek', 4);
            $model = $getVal('model', 5);
            $alias = $getVal('alias', 6) ?: null;
            $snRaw = $getVal('nomor_seri', 7);
            $sn = ($snRaw === '' || in_array(strtoupper($snRaw), ['-', '--', 'N/A', 'NA', 'TIDAK ADA'], true)) ? null : $snRaw;
            $lokasi = $getVal('lokasi_aset', 8);
            $area = $getVal('area_aset', 9) ?: null;
            $statusPenggunaan = $getVal('status_penggunaan', 10);
            $kondisi = $getVal('kondisi', 11);
            $perluPeremajaan = in_array(strtolower($getVal('perlu_peremajaan', 12)), ['1', 'ya', 'true']);
            $tglBeliRaw = $getVal('tanggal_beli', 13);
            $tglBeli = $this->parseImportDate($tglBeliRaw);
            $kepemilikan = $getVal('kepemilikan_aset', 14);
            $nilaiPerolehan = $this->parseImportCurrency($getVal('nilai_perolehan', 15));
            $prosesor = $getVal('prosesor', 16);
            $ram = $getVal('ram', 17);
            $rawPenyimpanan = $getVal('penyimpanan', 18);
            $ssd = $getVal('ssd_gb', -1);
            $hdd = $getVal('hdd_gb', -1);
            $vga = $getVal('vga', 19);
            $os = $getVal('sistem_operasi', 20) ?: 'Windows 11 Pro 64-bit';
            $mac = $getVal('mac_address', 21);

            $missingFields = [];
            if ($kategori === '') $missingFields[] = 'Kategori *';
            if ($picNama === '') $missingFields[] = 'PIC Karyawan *';
            if ($merek === '') $missingFields[] = 'Merek *';
            if ($model === '') $missingFields[] = 'Model *';
            if ($lokasi === '') $missingFields[] = 'Lokasi Aset *';
            if ($statusPenggunaan === '') $missingFields[] = 'Status Penggunaan *';
            if ($kondisi === '') $missingFields[] = 'Kondisi *';
            if ($tglBeliRaw === '') {
                $missingFields[] = 'Tanggal Beli *';
            } elseif ($tglBeli === null) {
                $missingFields[] = "Tanggal Beli * (format '{$tglBeliRaw}' tidak valid)";
            }
            if ($kepemilikan === '') $missingFields[] = 'Kepemilikan *';
            if ($nilaiPerolehan === null) $missingFields[] = 'Nilai Perolehan *';

            $rowLabel = trim(($kategori ?: 'Aset') . ($picNama ? ' - ' . $picNama : ''));
            if (! empty($missingFields)) {
                $skippedRows[] = 'Baris ' . ($i + 1) . " ({$rowLabel}) dilewati: kolom wajib (" . implode(', ', $missingFields) . ') belum terisi/valid.';
                continue;
            }

            try {
                DB::transaction(function () use (
                    $getVal, $kodeInv, $kategori, $picNama, $merek, $model, $sn, $alias, $lokasi, $area,
                    $statusPenggunaan, $kondisi, $perluPeremajaan, $tglBeli, $kepemilikan, $nilaiPerolehan,
                    $prosesor, $ram, $rawPenyimpanan, $ssd, $hdd, $vga, $os, $mac,
                    &$created, &$updated
                ) {
                    $deptPenggunaRaw = $getVal('departemen_pengguna', -1) ?: null;
                    $subDeptRaw = $getVal('sub_departemen', -1) ?: null;
                    $karyawanId = null;
                    $karyawanDept = 'Umum';
                    $karyawan = null;

                    if (preg_match('/^(.*?)\s*\((.*?)\)$/', $picNama, $m)) {
                        $karyawan = DataKaryawan::where('nomor_induk_karyawan', trim($m[2]))->first();
                    }
                    if (! $karyawan) {
                        $karyawan = DataKaryawan::where('nama_karyawan', $picNama)->first();
                    }
                    if (! $karyawan) {
                        $karyawan = DataKaryawan::create([
                            'nomor_induk_karyawan' => DataKaryawan::generateUniqueNik($deptPenggunaRaw ?: 'GA', $picNama),
                            'nama_karyawan' => $picNama,
                            'departemen' => $deptPenggunaRaw ?: 'Umum',
                            'lokasi_kerja' => $lokasi ?: 'Kantor Pusat',
                            'status_karyawan' => 'aktif',
                        ]);
                    }
                    $karyawanId = $karyawan->data_karyawan_id;
                    $karyawanDept = $karyawan->departemen ?: 'Umum';

                    $deptPengguna = $deptPenggunaRaw ?: $karyawanDept;
                    $deptPemilik = $getVal('departemen_pemilik', -1) ?: $karyawanDept;

                    $parts = [];
                    if ($ssd !== '') {
                        $parts[] = 'SSD ' . $ssd . ' GB';
                    }
                    if ($hdd !== '') {
                        $parts[] = 'HDD ' . $hdd . ' GB';
                    }
                    $penyimpanan = $rawPenyimpanan ?: (! empty($parts) ? implode(' + ', $parts) : null);

                    $statusPc = match($statusPenggunaan) {
                        'Dalam Perbaikan', 'Perbaikan' => 'rusak',
                        'Tidak Digunakan', 'Tidak Digunakan / Afkir' => 'tidak_digunakan',
                        default => 'aktif',
                    };

                    $pc = null;
                    if ($kodeInv !== '') {
                        $pc = DataPc::withTrashed()->where('kode_inventaris', $kodeInv)->first();
                    }
                    if (! $pc && $sn !== null) {
                        $pc = DataPc::withTrashed()->where('nomor_seri', $sn)->first();
                    }

                    if ($pc) {
                        if ($pc->trashed()) {
                            $pc->restore();
                        }
                        $pc->update([
                            'kategori' => $kategori,
                            'merek' => $merek,
                            'model' => $model,
                            'alias' => $alias,
                            'nama_pc' => $alias ?: trim("{$merek} {$model}"),
                            'departemen_pemilik' => $deptPemilik,
                            'departemen_pengguna' => $deptPengguna,
                            'sub_departemen' => $subDeptRaw ?: ($karyawan?->sub_departemen ?: null),
                            'departemen' => $deptPengguna,
                            'lokasi_perangkat' => $lokasi,
                            'area_aset' => $area,
                            'karyawan_penanggung_jawab_id' => $karyawanId ?: $pc->karyawan_penanggung_jawab_id,
                            'status_penggunaan' => $statusPenggunaan,
                            'status_pc' => $statusPc,
                            'kondisi' => $kondisi,
                            'perlu_peremajaan' => $perluPeremajaan,
                            'tanggal_beli' => $tglBeli,
                            'tanggal_perolehan' => $tglBeli,
                            'kepemilikan_aset' => $kepemilikan,
                            'nilai_perolehan' => $nilaiPerolehan,
                            'prosesor' => $prosesor ?: $pc->prosesor,
                            'ram' => $ram ?: $pc->ram,
                            'penyimpanan' => $penyimpanan ?: $pc->penyimpanan,
                            'ssd_gb' => $ssd ?: $pc->ssd_gb,
                            'hdd_gb' => $hdd ?: $pc->hdd_gb,
                            'vga' => $vga ?: $pc->vga,
                            'sistem_operasi' => $os ?: $pc->sistem_operasi,
                            'mac_address' => $mac ?: $pc->mac_address,
                        ]);
                        $updated++;
                        $importedCategories[] = $kategori;
                    } else {
                        $kode = $kodeInv !== '' ? $kodeInv : self::generateKodeInventaris($kategori, $tglBeli);
                        $newAsset = DataPc::create([
                            'kode_inventaris' => $kode,
                            'kategori' => $kategori,
                            'nama_pc' => $alias ?: trim("{$merek} {$model}"),
                            'merek' => $merek,
                            'model' => $model,
                            'alias' => $alias,
                            'nomor_seri' => $sn,
                            'departemen_pemilik' => $deptPemilik,
                            'departemen_pengguna' => $deptPengguna,
                            'sub_departemen' => $subDeptRaw ?: ($karyawan?->sub_departemen ?: null),
                            'departemen' => $deptPengguna,
                            'lokasi_perangkat' => $lokasi,
                            'area_aset' => $area,
                            'karyawan_penanggung_jawab_id' => $karyawanId,
                            'status_penggunaan' => $statusPenggunaan,
                            'status_pc' => $statusPc,
                            'kondisi' => $kondisi,
                            'perlu_peremajaan' => $perluPeremajaan,
                            'tanggal_beli' => $tglBeli,
                            'tanggal_perolehan' => $tglBeli,
                            'kepemilikan_aset' => $kepemilikan,
                            'nilai_perolehan' => $nilaiPerolehan,
                            'prosesor' => $prosesor,
                            'ram' => $ram,
                            'penyimpanan' => $penyimpanan,
                            'ssd_gb' => $ssd,
                            'hdd_gb' => $hdd,
                            'vga' => $vga,
                            'sistem_operasi' => $os,
                            'mac_address' => $mac,
                            'token_qr' => 'QR-PC-' . str()->upper(str()->random(10)),
                            'is_draft' => false,
                            'dibuat_oleh' => auth()->user() ? (auth()->user()->name . ' (Import Excel)') : 'Administrator IT (Import Excel)',
                            'created_by_user_id' => auth()->id(),
                        ]);

                        \App\Services\TemplatePmService::scheduleSingleNewAsset($newAsset, auth()->user()?->akunPenggunaId());

                        $created++;
                        $importedCategories[] = $kategori;
                    }
                });
            } catch (\Throwable $e) {
                $skippedRows[] = 'Baris ' . ($i + 1) . " ({$rowLabel}) gagal disimpan: " . $e->getMessage();
            }
        }

        if ($created === 0 && $updated === 0 && ! empty($skippedRows)) {
            return back()->withErrors(['file_excel' => 'Data gagal di-import: ' . implode(' | ', array_slice($skippedRows, 0, 5))]);
        }

        $uniqueCats = array_values(array_unique($importedCategories));
        $redirectKategori = count($uniqueCats) === 1
            ? $this->resolveActiveKategori($uniqueCats[0])
            : null;

        $msg = "Import Excel selesai: {$created} aset baru ditambahkan, {$updated} aset diperbarui.";
        $redirect = redirect()->route('assets.index', $redirectKategori ? ['kategori' => $redirectKategori] : [])->with('success', $msg);

        if (! empty($skippedRows)) {
            $redirect->with('warning', count($skippedRows) . ' baris dilewati: ' . implode(' | ', array_slice($skippedRows, 0, 5)));
        }

        return $redirect;
    }

    public function importCsv(Request $request)
    {
        return $this->importExcel($request);
    }

    public function bulkAction(Request $request)
    {
        $action = $request->input('bulk_action');
        $currentKategori = $this->resolveActiveKategori($request->input('current_kategori'));
        $redirectParams = $currentKategori ? ['kategori' => $currentKategori] : [];

        if ($action === 'delete') {
            $ids = $request->input('ids', []);
            if (! empty($ids) && is_array($ids)) {
                $dipilih = DataPc::whereIn('data_pc_id', $ids)->get();
                $assets = $dipilih->reject(fn (DataPc $a) => SimMwtAset::punya($a));
                $dilewati = $dipilih->count() - $assets->count();
                $count = $assets->count();
                $totalRelasi = 0;

                foreach ($assets as $asset) {
                    $totalRelasi += $asset->totalForeignRelationsCount();
                    $asset->deleteWithRelations();
                }

                $pesan = "{$count} data aset berhasil dihapus.";
                if ($totalRelasi > 0) {
                    $pesan .= " Sebanyak {$totalRelasi} data riwayat (jadwal/pemeriksaan) terkait ikut dibersihkan secara otomatis.";
                }

                if ($dilewati > 0) {
                    $pesan .= " {$dilewati} aset dari sim-mwt dilewati; lepas atau hapus di sim-mwt.";
                }

                return redirect()->route('assets.index', $redirectParams)->with('success', $pesan);
            }
        }

        return redirect()->route('assets.index', $redirectParams)->with('success', 'Tidak ada data aset yang diproses.');
    }

    /**
     * Generate Kode Inventaris unik otomatis berurutan (contoh: PC.220315.001, LP.240520.002).
     * Format: [JENIS].[YYMMDD].[NO_URUT]
     */
    public static function generateKodeInventaris(?string $kategori = 'PC', ?string $tanggalBeli = null): string
    {
        $kat = strtoupper(trim((string) $kategori));
        $prefix = match (true) {
            str_contains($kat, 'LAPTOP') || $kat === 'LP' => 'LP',
            str_contains($kat, 'SERVER') => 'SRV',
            str_contains($kat, 'PRINTER') || str_contains($kat, 'SCANNER') => 'PRN',
            str_contains($kat, 'JARINGAN') || str_contains($kat, 'SWITCH') => 'NET',
            default => 'PC',
        };

        $dateStr = '';
        if (! empty($tanggalBeli)) {
            $ts = strtotime($tanggalBeli);
            if ($ts !== false) {
                $dateStr = date('ymd', $ts);
            }
        }
        if (empty($dateStr)) {
            $dateStr = now()->format('ymd');
        }

        $existingCodes = DataPc::withTrashed()->pluck('kode_inventaris');
        $maxSeq = 0;
        foreach ($existingCodes as $code) {
            if (preg_match('/[.\-](\d{3,})$/', (string) $code, $m)) {
                $maxSeq = max($maxSeq, (int) $m[1]);
            }
        }

        $seq = $maxSeq + 1;

        do {
            $candidate = sprintf('%s.%s.%03d', $prefix, $dateStr, $seq);
            $seq++;
        } while (DataPc::withTrashed()->where('kode_inventaris', $candidate)->exists());

        return $candidate;
    }
}
