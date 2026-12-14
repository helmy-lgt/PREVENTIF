<?php

namespace App\Http\Controllers;

use App\Models\DataDepartemen;
use App\Models\DataKaryawan;
use App\Models\DataKerusakan;
use App\Models\DataPc;
use App\Models\KonfirmasiKaryawan;
use App\Support\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KaryawanController extends Controller
{
    public function index(Request $request)
    {
        
        // Sinkronisasi otomatis data karyawan yang belum terhubung ke master departemen
        self::syncMissingDepartemenIds();

        $perPage = in_array((int) $request->per_page, [10, 30, 50, 100]) ? (int) $request->per_page : 10;

        $karyawans = DataKaryawan::withCount('dataPc')
            ->with(['dataPc', 'departemenRelasi'])
            ->when($request->q, function ($q, $v) {
                $q->where(function ($x) use ($v) {
                    $x->where('nomor_induk_karyawan', 'like', "%{$v}%")
                        ->orWhere('nama_karyawan', 'like', "%{$v}%")
                        ->orWhere('departemen', 'like', "%{$v}%")
                        ->orWhere('sub_departemen', 'like', "%{$v}%")
                        ->orWhere('jabatan', 'like', "%{$v}%")
                        ->orWhere('lokasi_kerja', 'like', "%{$v}%")
                        ->orWhere('nomor_telepon', 'like', "%{$v}%")
                        ->orWhere('surel', 'like', "%{$v}%")
                        ->orWhereHas('departemenRelasi', function ($dept) use ($v) {
                            $dept->where('kode_departemen', 'like', "%{$v}%")
                                 ->orWhere('nama_departemen', 'like', "%{$v}%");
                        });
                });
            });

        $this->applyDepartemenFilter($karyawans, $request->departemen);

        $karyawans = $karyawans
            ->when($request->status_karyawan, fn ($q, $s) => $q->where('status_karyawan', $s))
            ->orderBy('nama_karyawan')
            ->paginate($perPage)
            ->withQueryString();

        $departemenList = $this->getDepartemenFilterOptions();

        $stats = [
            'total' => DataKaryawan::count(),
            'aktif' => DataKaryawan::where('status_karyawan', 'aktif')->count(),
            'pemegang_pc' => DataKaryawan::has('dataPc')->count(),
            'departemen' => count($departemenList),
        ];

        return view('karyawan.index', compact('karyawans', 'departemenList', 'stats'));
    }

    public function create()
    {
        $departemenOptions = DataDepartemen::where('status_departemen', 'aktif')
            ->orderBy('kode_departemen')
            ->get()
            ->each(function ($dept) {
                $dept->next_seq = $this->getNextDeptSequence($dept->kode_departemen, $dept->nama_departemen);
            });

        $defaultNik = '';

        return view('karyawan.form', [
            'karyawan' => new DataKaryawan([
                'status_karyawan' => 'aktif',
                'tanggal_masuk' => now()->toDateString(),
            ]),
            'departemenOptions' => $departemenOptions,
            'defaultNik' => $defaultNik,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nomor_induk_karyawan' => ['nullable', 'string', 'max:50'],
            'nama_karyawan' => ['required', 'string', 'max:150'],
            'data_departemen_id' => ['nullable', 'exists:data_departemen,data_departemen_id'],
            'departemen' => ['required', 'string', 'max:150'],
            'sub_departemen' => ['nullable', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'tanggal_masuk' => ['required', 'date'],
            'lokasi_kerja' => ['nullable', 'string', 'max:150'],
            'nomor_telepon' => ['nullable', 'string', 'max:50'],
            'surel' => ['nullable', 'email', 'max:150'],
            'status_karyawan' => ['required', 'in:aktif,tidak_aktif'],
        ]);

        $rawDept = trim($data['departemen'] ?? '');
        $knownProdSubs = ['STAMPING', 'WELDING', 'MACHINING', 'PACKING', 'STAM', 'WELD', 'PACK', 'MACH'];

        // Jika user memilih atau mengetik nama sub departemen sebagai departemen utama
        if (in_array(strtoupper($rawDept), $knownProdSubs, true)) {
            $data['sub_departemen'] = $data['sub_departemen'] ?: strtoupper($rawDept);
            $prod = DataDepartemen::where('kode_departemen', 'PROD')->orWhere('nama_departemen', 'like', '%PRODUKSI%')->first();
            if ($prod) {
                $data['data_departemen_id'] = $prod->data_departemen_id;
                $data['departemen'] = $prod->kode_departemen;
            } else {
                $data['departemen'] = 'PROD';
            }
        }

        $dept = null;
        if (! empty($data['data_departemen_id'])) {
            $dept = DataDepartemen::find($data['data_departemen_id']);
        }
        if (! $dept && ! empty($data['departemen'])) {
            $raw = trim($data['departemen']);
            $dept = DataDepartemen::where('kode_departemen', $raw)
                ->orWhere('nama_departemen', $raw)
                ->first();
        }

        if ($dept) {
            $data['data_departemen_id'] = $dept->data_departemen_id;
            $data['departemen'] = $dept->kode_departemen;
        }

        if ($dept && empty(trim($dept->keterangan ?? ''))) {
            $data['sub_departemen'] = null;
        } else {
            $data['sub_departemen'] = ! empty($data['sub_departemen']) ? strtoupper(trim($data['sub_departemen'])) : null;
        }

        $kodeDept = $dept?->kode_departemen
            ?: strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $data['departemen'] ?? ''), 0, 4) ?: 'GA');
        if ($kodeDept === 'GEN' || $kodeDept === 'UMUM') {
            $kodeDept = 'GA';
        }

        $tanggalMasuk = $data['tanggal_masuk'] ?? now()->toDateString();
        $data['tanggal_masuk'] = $tanggalMasuk;

        $inputNik = trim((string) ($data['nomor_induk_karyawan'] ?? ''));
        if ($inputNik === '' || DataKaryawan::where('nomor_induk_karyawan', $inputNik)->exists()) {
            $data['nomor_induk_karyawan'] = $this->generateUniqueNik(
                $kodeDept,
                $data['nama_karyawan'],
                $tanggalMasuk,
                $data['departemen']
            );
        } else {
            $data['nomor_induk_karyawan'] = $inputNik;
        }

        DataKaryawan::create($data);

        return redirect()->route('karyawan.index')->with('success', 'Data karyawan baru berhasil ditambahkan.');
    }

    private function getNextDeptSequence(string $kodeDept, string $namaDept = ''): int
    {
        $count = DataKaryawan::where(function ($q) use ($kodeDept, $namaDept) {
            if ($namaDept !== '') {
                $q->where('departemen', $namaDept);
            }
            $q->orWhere('nomor_induk_karyawan', 'like', '%.' . strtoupper(trim($kodeDept)))
              ->orWhere('nomor_induk_karyawan', 'like', '%-' . strtoupper(trim($kodeDept)) . '%');
        })->count();

        return $count + 1;
    }

    private function extractTwoFrontNameDigits(string $name): string
    {
        $cleaned = preg_replace('/[^A-Za-z\s]/', '', trim($name));
        $words = array_values(array_filter(preg_split('/\s+/', $cleaned)));

        $char1 = 'A';
        $char2 = 'A';

        if (count($words) >= 2) {
            $char1 = strtoupper($words[0][0]);
            $char2 = strtoupper($words[1][0]);
        } elseif (count($words) === 1) {
            $char1 = strtoupper($words[0][0]);
            $char2 = strlen($words[0]) >= 2 ? strtoupper($words[0][1]) : $char1;
        }

        $d1 = (ord($char1) - 64) % 10;
        $d2 = (ord($char2) - 64) % 10;

        return "{$d1}{$d2}";
    }

    private function generateUniqueNik(string $kodeDept = 'GA', string $namaKaryawan = '', ?string $tanggalMasuk = null, string $namaDept = ''): string
    {
        $cleanKode = strtoupper(trim($kodeDept));
        if ($cleanKode === 'GEN' || $cleanKode === 'UMUM' || empty($cleanKode)) {
            $cleanKode = 'GA';
        }
        $datePrefix = $tanggalMasuk
            ? date('ymd', strtotime($tanggalMasuk))
            : now()->format('ymd');

        $nameDigits = $this->extractTwoFrontNameDigits($namaKaryawan);
        $seq = $this->getNextDeptSequence($cleanKode, $namaDept);

        do {
            $seqFormatted = str_pad((string) ($seq % 100 ?: 1), 2, '0', STR_PAD_LEFT);
            $candidate = "{$datePrefix}.{$nameDigits}{$seqFormatted}.{$cleanKode}";
            $seq++;
        } while (DataKaryawan::where('nomor_induk_karyawan', $candidate)->exists());

        return $candidate;
    }

    public function show(DataKaryawan $karyawan)
    {
        $karyawan->load(['dataPc.jadwalPreventif', 'konfirmasiKaryawan.jadwal.dataPc', 'departemenRelasi']);

        return view('karyawan.show', compact('karyawan'));
    }

    public function edit(DataKaryawan $karyawan)
    {
        $departemenOptions = DataDepartemen::where('status_departemen', 'aktif')
            ->orderBy('nama_departemen')
            ->get()
            ->each(function ($dept) {
                $dept->next_seq = $this->getNextDeptSequence($dept->kode_departemen, $dept->nama_departemen);
            });

        $defaultNik = $karyawan->nomor_induk_karyawan;

        return view('karyawan.form', compact('karyawan', 'departemenOptions', 'defaultNik'));
    }

    public function update(Request $request, DataKaryawan $karyawan)
    {
        $data = $request->validate([
            'nomor_induk_karyawan' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('data_karyawan', 'nomor_induk_karyawan')->ignore($karyawan->data_karyawan_id, 'data_karyawan_id'),
            ],
            'nama_karyawan' => ['required', 'string', 'max:150'],
            'data_departemen_id' => ['nullable', 'exists:data_departemen,data_departemen_id'],
            'departemen' => ['required', 'string', 'max:150'],
            'sub_departemen' => ['nullable', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'tanggal_masuk' => ['required', 'date'],
            'lokasi_kerja' => ['nullable', 'string', 'max:150'],
            'nomor_telepon' => ['nullable', 'string', 'max:50'],
            'surel' => ['nullable', 'email', 'max:150'],
            'status_karyawan' => ['required', 'in:aktif,tidak_aktif'],
        ]);

        $rawDept = trim($data['departemen'] ?? '');
        $knownProdSubs = ['STAMPING', 'WELDING', 'MACHINING', 'PACKING', 'STAM', 'WELD', 'PACK', 'MACH'];

        // Jika user memilih atau mengetik nama sub departemen sebagai departemen utama
        if (in_array(strtoupper($rawDept), $knownProdSubs, true)) {
            $data['sub_departemen'] = $data['sub_departemen'] ?: strtoupper($rawDept);
            $prod = DataDepartemen::where('kode_departemen', 'PROD')->orWhere('nama_departemen', 'like', '%PRODUKSI%')->first();
            if ($prod) {
                $data['data_departemen_id'] = $prod->data_departemen_id;
                $data['departemen'] = $prod->kode_departemen;
            } else {
                $data['departemen'] = 'PROD';
            }
        }

        if (empty($data['nomor_induk_karyawan'])) {
            $data['nomor_induk_karyawan'] = $karyawan->nomor_induk_karyawan;
        }

        $dept = null;
        if (! empty($data['data_departemen_id'])) {
            $dept = DataDepartemen::find($data['data_departemen_id']);
        }
        if (! $dept && ! empty($data['departemen'])) {
            $raw = trim($data['departemen']);
            $dept = DataDepartemen::where('kode_departemen', $raw)
                ->orWhere('nama_departemen', $raw)
                ->first();
        }

        if ($dept) {
            $data['data_departemen_id'] = $dept->data_departemen_id;
            $data['departemen'] = $dept->kode_departemen;
        }

        if ($dept && empty(trim($dept->keterangan ?? ''))) {
            $data['sub_departemen'] = null;
        } else {
            $data['sub_departemen'] = ! empty($data['sub_departemen']) ? strtoupper(trim($data['sub_departemen'])) : null;
        }

        $karyawan->update($data);

        return redirect()->route('karyawan.index')->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function destroy(DataKaryawan $karyawan)
    {
        $statusBaru = $karyawan->status_karyawan === 'aktif' ? 'tidak_aktif' : 'aktif';
        $karyawan->update(['status_karyawan' => $statusBaru]);

        $pesan = $statusBaru === 'tidak_aktif'
            ? "Karyawan {$karyawan->nama_karyawan} telah dinonaktifkan."
            : "Karyawan {$karyawan->nama_karyawan} telah diaktifkan kembali.";

        return redirect()->route('karyawan.index')->with('success', $pesan);
    }

    public function exportExcel(Request $request)
    {
        $karyawans = DataKaryawan::when($request->q, function ($q, $v) {
                $q->where(function ($x) use ($v) {
                    $x->where('nomor_induk_karyawan', 'like', "%{$v}%")
                        ->orWhere('nama_karyawan', 'like', "%{$v}%")
                        ->orWhere('departemen', 'like', "%{$v}%")
                        ->orWhere('sub_departemen', 'like', "%{$v}%")
                        ->orWhere('jabatan', 'like', "%{$v}%");
                });
            });

        $this->applyDepartemenFilter($karyawans, $request->departemen);

        $karyawans = $karyawans
            ->when($request->status_karyawan, fn ($q, $s) => $q->where('status_karyawan', $s))
            ->orderBy('nama_karyawan')
            ->get();

        $filename = 'data_karyawan_' . date('Ymd_His') . '.xlsx';
        return ExcelHelper::exportKaryawan($karyawans, $filename);
    }

    public function exportCsv(Request $request)
    {
        return $this->exportExcel($request);
    }

    public function downloadTemplate()
    {
        return ExcelHelper::templateKaryawan('template_karyawan.xlsx');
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

        // Build dynamic column map from header row (row 0)
        $headerRow = $rows[0] ?? [];
        $colMap = [];
        foreach ($headerRow as $colIdx => $title) {
            $t = strtolower(trim((string) $title));
            if (str_contains($t, 'sub')) {
                $colMap['sub_departemen'] = $colIdx;
            } elseif (str_contains($t, 'nik')) {
                $colMap['nik'] = $colIdx;
            } elseif (str_contains($t, 'nama')) {
                $colMap['nama'] = $colIdx;
            } elseif (str_contains($t, 'departemen') || str_contains($t, 'dept')) {
                $colMap['departemen'] = $colIdx;
            } elseif (str_contains($t, 'masuk') || str_contains($t, 'tgl') || str_contains($t, 'tanggal')) {
                $colMap['tanggal_masuk'] = $colIdx;
            } elseif (str_contains($t, 'jabatan')) {
                $colMap['jabatan'] = $colIdx;
            } elseif (str_contains($t, 'lokasi')) {
                $colMap['lokasi_kerja'] = $colIdx;
            } elseif (str_contains($t, 'telepon') || str_contains($t, 'hp') || str_contains($t, 'wa')) {
                $colMap['nomor_telepon'] = $colIdx;
            } elseif (str_contains($t, 'email') || str_contains($t, 'surel')) {
                $colMap['surel'] = $colIdx;
            } elseif (str_contains($t, 'status')) {
                $colMap['status'] = $colIdx;
            }
        }

        DB::transaction(function () use ($rows, $colMap, &$created, &$updated, &$skippedRows) {
            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                if (empty($row)) {
                    continue;
                }

                // Skip instruction/guide row if present
                $rowStr = implode(' ', array_map('strval', $row));
                if (str_contains($rowStr, '[WAJIB') || str_contains($rowStr, '[OPSIONAL') || str_contains($rowStr, 'PETUNJUK')) {
                    continue;
                }

                // Check if row has any content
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

                $getVal = function ($key, $fallbackIdx) use ($row, $colMap) {
                    $idx = $colMap[$key] ?? $fallbackIdx;
                    if ($idx === -1 || !isset($row[$idx])) {
                        return '';
                    }
                    return trim((string) $row[$idx]);
                };

                // NIK otomatis di-generate sistem (jika ada di excel tetap dibaca, jika tidak ada dibuatkan)
                $nik = isset($colMap['nik']) ? $getVal('nik', -1) : '';
                $nama = $getVal('nama', 0);
                $dept = $getVal('departemen', 1);
                $tglMasukRaw = $getVal('tanggal_masuk', 2);
                $jabatan = $getVal('jabatan', 3);
                $lokasi = $getVal('lokasi_kerja', 4) ?: 'Kantor Pusat';
                $telepon = $getVal('nomor_telepon', 5);
                $surel = $getVal('surel', 6);
                $statusRaw = strtolower($getVal('status', 7) ?: 'aktif');
                $status = in_array($statusRaw, ['aktif', 'tidak_aktif']) ? $statusRaw : 'aktif';

                // Kolom Wajib Karyawan: Nama Karyawan, Departemen, & Tanggal Masuk
                $missingFields = [];
                if (empty($nama)) $missingFields[] = 'Nama Karyawan *';
                if (empty($dept)) $missingFields[] = 'Departemen *';
                if (empty($tglMasukRaw)) $missingFields[] = 'Tanggal Masuk *';

                if (! empty($missingFields)) {
                    $skippedRows[] = 'Baris ' . ($i + 1) . ' dilewati: kolom wajib (' . implode(', ', $missingFields) . ') belum terisi.';
                    continue;
                }

                // Normalisasi Tanggal Masuk (Wajib valid untuk NIK format YYMMDD)
                $tanggalMasukNormalized = null;
                if (!empty($tglMasukRaw)) {
                    if (is_numeric($tglMasukRaw) && (int)$tglMasukRaw > 20000) {
                        $unixDate = ($tglMasukRaw - 25569) * 86400;
                        $tanggalMasukNormalized = gmdate('Y-m-d', (int)$unixDate);
                    } else {
                        $parsed = strtotime($tglMasukRaw);
                        if ($parsed) {
                            $tanggalMasukNormalized = date('Y-m-d', $parsed);
                        }
                    }
                }

                if (empty($tanggalMasukNormalized)) {
                    $skippedRows[] = 'Baris ' . ($i + 1) . ' dilewati: format Tanggal Masuk tidak valid (gunakan format YYYY-MM-DD).';
                    continue;
                }

                $subDept = isset($colMap['sub_departemen']) ? $getVal('sub_departemen', -1) : '';
                $knownProdSubs = ['STAMPING', 'WELDING', 'MACHINING', 'PACKING', 'STAM', 'WELD', 'PACK', 'MACH'];
                if (in_array(strtoupper($dept), $knownProdSubs, true)) {
                    $subDept = $subDept ?: strtoupper($dept);
                    $dept = 'PROD';
                }

                $deptRecord = DataDepartemen::where('kode_departemen', $dept)
                    ->orWhere('nama_departemen', $dept)
                    ->first();
                $deptId = $deptRecord?->data_departemen_id;
                $kodeDept = $deptRecord?->kode_departemen
                    ?: strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $dept), 0, 4) ?: 'GEN');
                $cleanDept = $deptRecord?->kode_departemen ?: $dept;

                // Cek eksistensi karyawan berdasarkan NIK atau Nama + Departemen
                $karyawan = null;
                if (!empty($nik)) {
                    $karyawan = DataKaryawan::where('nomor_induk_karyawan', $nik)->first();
                }
                if (!$karyawan) {
                    $karyawan = DataKaryawan::where('nama_karyawan', $nama)
                        ->where(function ($q) use ($dept, $cleanDept, $deptId) {
                            $q->where('departemen', $dept)
                              ->orWhere('departemen', $cleanDept);
                            if ($deptId) {
                                $q->orWhere('data_departemen_id', $deptId);
                            }
                        })
                        ->first();
                }

                if ($karyawan) {
                    $karyawan->update([
                        'data_departemen_id' => $deptId ?: $karyawan->data_departemen_id,
                        'departemen' => $cleanDept,
                        'sub_departemen' => $subDept ?: $karyawan->sub_departemen,
                        'tanggal_masuk' => $karyawan->tanggal_masuk ?: $tanggalMasukNormalized,
                        'jabatan' => $jabatan ?: $karyawan->jabatan,
                        'lokasi_kerja' => $lokasi ?: $karyawan->lokasi_kerja,
                        'nomor_telepon' => $telepon ?: $karyawan->nomor_telepon,
                        'surel' => $surel ?: $karyawan->surel,
                        'status_karyawan' => $status,
                    ]);
                    $updated++;
                } else {
                    // Generate NIK otomatis jika kosong oleh sistem!
                    if (empty($nik)) {
                        $nik = $this->generateUniqueNik($kodeDept, $nama, $tanggalMasukNormalized, $cleanDept);
                    }

                    DataKaryawan::create([
                        'nomor_induk_karyawan' => $nik,
                        'nama_karyawan' => $nama,
                        'data_departemen_id' => $deptId,
                        'departemen' => $cleanDept,
                        'sub_departemen' => $subDept ?: null,
                        'tanggal_masuk' => $tanggalMasukNormalized,
                        'jabatan' => $jabatan ?: 'Staff',
                        'lokasi_kerja' => $lokasi,
                        'nomor_telepon' => $telepon,
                        'surel' => $surel,
                        'status_karyawan' => $status,
                    ]);
                    $created++;
                }
            }
        });

        if ($created === 0 && $updated === 0 && ! empty($skippedRows)) {
            return back()->withErrors(['file_excel' => 'Data gagal di-import: ' . implode(' | ', array_slice($skippedRows, 0, 3))]);
        }

        $msg = "Import Excel berhasil! {$created} data baru ditambahkan, {$updated} data diperbarui.";
        if (! empty($skippedRows)) {
            $msg .= ' Catatan: ' . count($skippedRows) . ' baris dilewati karena kolom wajib belum lengkap.';
        }

        return redirect()->route('karyawan.index')->with('success', $msg);
    }

    public function importCsv(Request $request)
    {
        return $this->importExcel($request);
    }

    public function bulkAction(Request $request)
    {
        $action = $request->input('bulk_action');

        if ($action === 'delete') {
            $msg = '';
            DB::transaction(function () use ($request, &$msg) {
                if ($request->boolean('all_data')) {
                    $total = DataKaryawan::count();
                    $allIds = DataKaryawan::pluck('data_karyawan_id')->toArray();
                    if (! empty($allIds)) {
                        DataPc::whereIn('karyawan_penanggung_jawab_id', $allIds)->update(['karyawan_penanggung_jawab_id' => null]);
                        KonfirmasiKaryawan::whereIn('data_karyawan_id', $allIds)->delete();
                        DataKerusakan::whereIn('pelapor_karyawan_id', $allIds)->update(['pelapor_karyawan_id' => null]);
                        DataKaryawan::whereIn('data_karyawan_id', $allIds)->delete();
                    }
                    $msg = "Seluruh data karyawan ({$total} data) berhasil dihapus.";
                } else {
                    $ids = $request->input('ids', []);
                    if (! empty($ids) && is_array($ids)) {
                        DataPc::whereIn('karyawan_penanggung_jawab_id', $ids)->update(['karyawan_penanggung_jawab_id' => null]);
                        KonfirmasiKaryawan::whereIn('data_karyawan_id', $ids)->delete();
                        DataKerusakan::whereIn('pelapor_karyawan_id', $ids)->update(['pelapor_karyawan_id' => null]);
                        $count = DataKaryawan::whereIn('data_karyawan_id', $ids)->delete();
                        $msg = "{$count} data karyawan terpilih berhasil dihapus.";
                    }
                }
            });

            return redirect()->route('karyawan.index')->with('success', $msg ?: 'Tidak ada data yang diproses.');
        }

        return redirect()->route('karyawan.index')->with('success', 'Tidak ada data yang diproses.');
    }

    /**
     * Terapkan filter departemen secara komprehensif (mendukung kode seperti PPIC, nama lengkap, atau ID).
     */
    private function applyDepartemenFilter($query, $deptFilter): void
    {
        $raw = trim((string) $deptFilter);
        if ($raw === '') {
            return;
        }

        $dept = DataDepartemen::where('kode_departemen', $raw)
            ->orWhere('nama_departemen', $raw)
            ->when(is_numeric($raw), fn ($q) => $q->orWhere('data_departemen_id', (int) $raw))
            ->first();

        $candidates = array_unique(array_filter([
            $raw,
            $dept?->kode_departemen,
            $dept?->nama_departemen,
        ]));

        $deptId = $dept?->data_departemen_id;

        $query->where(function ($q) use ($candidates, $deptId) {
            if ($deptId) {
                $q->where('data_departemen_id', $deptId)
                  ->orWhereHas('departemenRelasi', function ($r) use ($deptId) {
                      $r->where('data_departemen_id', $deptId);
                  });
            }
            foreach ($candidates as $cand) {
                $q->orWhere('departemen', $cand)
                  ->orWhere('sub_departemen', $cand)
                  ->orWhere('nomor_induk_karyawan', 'like', "%." . strtoupper($cand))
                  ->orWhere('nomor_induk_karyawan', 'like', "%-" . strtoupper($cand) . "%")
                  ->orWhereHas('departemenRelasi', function ($r) use ($cand) {
                      $r->where('kode_departemen', $cand)
                        ->orWhere('nama_departemen', $cand);
                  });
            }
        });
    }

    /**
     * Dapatkan daftar opsi filter departemen terstruktur (kode, nama, label).
     */
    private function getDepartemenFilterOptions(): array
    {
        $options = [];
        $depts = DataDepartemen::where('status_departemen', 'aktif')
            ->orderBy('kode_departemen')
            ->get();

        foreach ($depts as $d) {
            $options[$d->kode_departemen] = [
                'id' => $d->data_departemen_id,
                'kode' => $d->kode_departemen,
                'nama' => $d->nama_departemen,
                'label' => $d->kode_departemen,
            ];
        }

        // Sub departemen tidak boleh muncul sebagai departemen independen di filter
        $knownSubDepts = ['STAMPING', 'WELDING', 'MACHINING', 'PACKING', 'STAM', 'WELD', 'PACK', 'MACH'];

        // Ambil juga departemen kustom jika ada karyawan lama yang belum masuk master
        $customDepts = DataKaryawan::whereNotNull('departemen')
            ->where('departemen', '!=', '')
            ->distinct()
            ->pluck('departemen');

        foreach ($customDepts as $raw) {
            $raw = trim($raw);
            if (in_array(strtoupper($raw), $knownSubDepts, true)) {
                continue;
            }
            if (! isset($options[$raw])) {
                $found = false;
                foreach ($options as $opt) {
                    if (strcasecmp($opt['kode'], $raw) === 0 || strcasecmp($opt['nama'], $raw) === 0) {
                        $found = true;
                        break;
                    }
                }
                if (! $found) {
                    $options[$raw] = [
                        'id' => null,
                        'kode' => $raw,
                        'nama' => $raw,
                        'label' => $raw,
                    ];
                }
            }
        }

        return array_values($options);
    }

    /**
     * Sinkronisasi otomatis data_karyawan:
     * 1. Mengidentifikasi sub-departemen produksi (STAMPING, WELDING, PACKING, MACHINING) dan mengaitkannya ke PROD.
     * 2. Menghubungkan karyawan dengan data_departemen_id yang masih NULL ke master departemen.
     */
    public static function syncMissingDepartemenIds(): void
    {
        try {
            $allDepts = DataDepartemen::all();
            if ($allDepts->isEmpty()) {
                return;
            }

            // Koreksi otomatis jika di master departemen kode ENGINEERING sempat tertulis 'ENF' (typo keyboard F <-> G)
            $enfDept = $allDepts->first(function ($d) {
                return strtoupper($d->kode_departemen) === 'ENF' || (strtoupper($d->nama_departemen) === 'ENGINEERING' && strtoupper($d->kode_departemen) !== 'ENG');
            });
            if ($enfDept) {
                $enfDept->update(['kode_departemen' => 'ENG']);
                $enfDept->kode_departemen = 'ENG';
            }

            // Standarisasi karyawan yang departemennya tertulis 'ENF' atau 'PRODUKSI'
            DataKaryawan::where('departemen', 'ENF')->update(['departemen' => 'ENG']);
            DataKaryawan::where('departemen', 'PRODUKSI')->update(['departemen' => 'PROD']);

            // Temukan departemen Produksi (PROD)
            $prodDept = $allDepts->first(function ($d) {
                return strtoupper($d->kode_departemen) === 'PROD'
                    || str_contains(strtoupper($d->nama_departemen), 'PRODUKSI');
            });

            // Map sub departemen dari keterangan master departemen
            $subDeptMap = [];
            foreach ($allDepts as $d) {
                if (! empty($d->keterangan)) {
                    $subs = array_filter(array_map('trim', explode(',', $d->keterangan)));
                    foreach ($subs as $s) {
                        $subDeptMap[strtoupper($s)] = [
                            'dept' => $d,
                            'sub' => strtoupper($s),
                        ];
                    }
                }
            }

            // Standarisasi sub-departemen produksi
            $knownProdSubs = [
                'STAMPING' => 'STAMPING',
                'STAM' => 'STAMPING',
                'WELDING' => 'WELDING',
                'WELD' => 'WELDING',
                'MACHINING' => 'MACHINING',
                'MACH' => 'MACHINING',
                'PACKING' => 'PACKING',
                'PACK' => 'PACKING',
            ];

            if ($prodDept) {
                foreach ($knownProdSubs as $alias => $officialName) {
                    if (! isset($subDeptMap[$alias])) {
                        $subDeptMap[$alias] = [
                            'dept' => $prodDept,
                            'sub' => $officialName,
                        ];
                    }
                }
            }

            // Periksa seluruh karyawan untuk sinkronisasi sub departemen & relasi
            $allKaryawans = DataKaryawan::all();

            foreach ($allKaryawans as $karyawan) {
                $rawDept = strtoupper(trim((string) $karyawan->departemen));
                $nik = strtoupper(trim((string) $karyawan->nomor_induk_karyawan));

                $matchedSub = null;
                $targetDept = null;

                // 1. Cek apakah kolom departemen saat ini adalah nama sub-departemen
                if (isset($subDeptMap[$rawDept])) {
                    $matchedSub = $subDeptMap[$rawDept]['sub'];
                    $targetDept = $subDeptMap[$rawDept]['dept'];
                } else {
                    // Cek apakah NIK mengandung kode sub-departemen (seperti .STAM, .WELD, .PACK, .MACH)
                    foreach ($knownProdSubs as $alias => $officialName) {
                        if (str_ends_with($nik, '.' . $alias) || str_contains($nik, '.' . $alias)) {
                            $matchedSub = $officialName;
                            $targetDept = $prodDept;
                            break;
                        }
                    }
                }

                if ($matchedSub && $targetDept) {
                    $updates = [];
                    if ($karyawan->departemen !== $targetDept->kode_departemen) {
                        $updates['departemen'] = $targetDept->kode_departemen;
                    }
                    if ($karyawan->data_departemen_id !== $targetDept->data_departemen_id) {
                        $updates['data_departemen_id'] = $targetDept->data_departemen_id;
                    }
                    if (($karyawan->sub_departemen ?? '') !== $matchedSub) {
                        $updates['sub_departemen'] = $matchedSub;
                    }
                    if (! empty($updates)) {
                        $karyawan->update($updates);
                    }
                    continue;
                }

                // 2. Hubungkan data_departemen_id jika masih NULL
                if (empty($karyawan->data_departemen_id)) {
                    $dept = null;
                    if ($rawDept !== '') {
                        $dept = $allDepts->first(function ($d) use ($rawDept) {
                            return strcasecmp($d->kode_departemen, $rawDept) === 0
                                || strcasecmp($d->nama_departemen, $rawDept) === 0;
                        });
                    }

                    if (! $dept && ! empty($nik)) {
                        $parts = explode('.', $nik);
                        $nikCode = strtoupper(trim(end($parts)));
                        if (strlen($nikCode) >= 2 && strlen($nikCode) <= 6) {
                            $dept = $allDepts->first(function ($d) use ($nikCode) {
                                return strcasecmp($d->kode_departemen, $nikCode) === 0;
                            });
                        }
                    }

                    if ($dept) {
                        $karyawan->update([
                            'data_departemen_id' => $dept->data_departemen_id,
                            'departemen' => $dept->kode_departemen,
                        ]);
                    }
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Sync departemen karyawan failed: ' . $e->getMessage());
        }
    }
}
