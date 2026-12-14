<?php

namespace App\Http\Controllers;

use App\Models\AkunPengguna;
use App\Models\DataKaryawan;
use App\Models\DataKerusakan;
use App\Models\DataPc;
use App\Models\JadwalPreventif;
use App\Support\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class KerusakanController extends Controller
{
    private function getActiveTeknisiList(?int $includeId = null)
    {
        return AkunPengguna::where(function ($q) use ($includeId) {
            $q->whereIn('peran', ['teknisi', 'ketua_it', 'administrator'])
                ->where('status_akun', 'aktif');
            if ($includeId) {
                $q->orWhere('akun_pengguna_id', $includeId);
            }
        })
            ->orderBy('nama_lengkap')
            ->get();
    }

    private function syncAssetLifecycleState(
        DataKerusakan $kerusakan,
        ?string $rekomendasi,
        string $statusKerusakan,
        ?string $prevRekomendasi = null,
        ?int $actorId = null
    ): ?string {
        if (! $kerusakan->data_pc_id) {
            return null;
        }

        $pc = DataPc::with('karyawan')->find($kerusakan->data_pc_id);
        if (! $pc) {
            return null;
        }

        $otherInRepair = DataKerusakan::where('data_pc_id', $pc->data_pc_id)
            ->where('data_kerusakan_id', '!=', $kerusakan->data_kerusakan_id)
            ->whereIn('status_kerusakan', ['dalam_perbaikan', 'menunggu_sparepart'])
            ->exists();

        $otherAfkir = DataKerusakan::where('data_pc_id', $pc->data_pc_id)
            ->where('data_kerusakan_id', '!=', $kerusakan->data_kerusakan_id)
            ->where('status_kerusakan', 'selesai')
            ->where('rekomendasi', 'afkir')
            ->exists();

        $wasUnretiredFromThisTicket = $prevRekomendasi === 'afkir' && ! $otherAfkir;
        $isRetired = ! $wasUnretiredFromThisTicket && (
            $pc->status_pc === 'tidak_digunakan'
            || in_array($pc->status_penggunaan, ['Tidak Digunakan', 'Tidak Digunakan / Afkir'], true)
        );

        // 1. Tiket aktif masuk pengerjaan -> tandai aset Dalam Perbaikan
        if (in_array($statusKerusakan, ['dalam_perbaikan', 'menunggu_sparepart'], true)) {
            if (! $isRetired) {
                $pc->update([
                    'status_pc' => 'rusak',
                    'status_penggunaan' => 'Dalam Perbaikan',
                ]);
            }

            return null;
        }

        // 2. Tiket selesai -> terapkan rekomendasi & pulihkan status operasional bila aman
        if ($statusKerusakan === 'selesai') {
            $updates = [];

            if ($rekomendasi === 'afkir') {
                $updates['status_pc'] = 'tidak_digunakan';
                $updates['status_penggunaan'] = 'Tidak Digunakan / Afkir';
                $updates['perlu_peremajaan'] = false;
            } else {
                if ($rekomendasi === 'perlu_peremajaan') {
                    $updates['perlu_peremajaan'] = true;
                } elseif ($prevRekomendasi === 'perlu_peremajaan') {
                    $stillPeremajaan = DataKerusakan::where('data_pc_id', $pc->data_pc_id)
                        ->where('data_kerusakan_id', '!=', $kerusakan->data_kerusakan_id)
                        ->where('status_kerusakan', 'selesai')
                        ->where('rekomendasi', 'perlu_peremajaan')
                        ->exists();
                    if (! $stillPeremajaan) {
                        $updates['perlu_peremajaan'] = false;
                    }
                }

                if ($wasUnretiredFromThisTicket) {
                    $updates['status_pc'] = $otherInRepair ? 'rusak' : 'aktif';
                    $updates['status_penggunaan'] = $otherInRepair ? 'Dalam Perbaikan' : 'Digunakan';
                } elseif (! $otherInRepair && ($pc->status_pc === 'rusak' || $pc->status_penggunaan === 'Dalam Perbaikan')) {
                    $updates['status_pc'] = 'aktif';
                    $updates['status_penggunaan'] = 'Digunakan';
                }
            }

            if (! empty($updates)) {
                $pc->update($updates);
            }

            // Rekomendasi jadwalkan preventif -> buat jadwal baru bila tahun berjalan/berikutnya belum ada
            if ($rekomendasi === 'jadwalkan_preventif') {
                $curYear = (int) date('Y');
                $existingActive = JadwalPreventif::where('data_pc_id', $pc->data_pc_id)
                    ->where('tahun', $curYear)
                    ->whereNotIn('status_jadwal', ['selesai'])
                    ->orderBy('tanggal_rencana')
                    ->first();

                if ($existingActive) {
                    return "Unit sudah memiliki jadwal preventif aktif ({$existingActive->tanggal_rencana->translatedFormat('d M Y')}).";
                }

                $targetTeknisiId = $kerusakan->teknisi_id
                    ?: AkunPengguna::where('peran', 'teknisi')->where('status_akun', 'aktif')->value('akun_pengguna_id')
                    ?: AkunPengguna::where('status_akun', 'aktif')->value('akun_pengguna_id');

                if (! $targetTeknisiId) {
                    return null;
                }

                $curExists = JadwalPreventif::where('data_pc_id', $pc->data_pc_id)->where('tahun', $curYear)->exists();
                if (! $curExists) {
                    $tglPlan = today()->addDays(3)->toDateString();
                    JadwalPreventif::createWithInitialTracking(
                        $pc,
                        $curYear,
                        $tglPlan,
                        (int) $targetTeknisiId,
                        $actorId ?: (int) $targetTeknisiId,
                        "Jadwal preventif lanjutan dari tiket {$kerusakan->nomor_laporan}."
                    );

                    return "Jadwal preventif tahun {$curYear} otomatis dibuat untuk tanggal " . date('d/m/Y', strtotime($tglPlan)) . '.';
                }

                $nextYear = $curYear + 1;
                $nextExists = JadwalPreventif::where('data_pc_id', $pc->data_pc_id)->where('tahun', $nextYear)->exists();
                if (! $nextExists) {
                    $tglPlan = "{$nextYear}-01-05";
                    JadwalPreventif::createWithInitialTracking(
                        $pc,
                        $nextYear,
                        $tglPlan,
                        (int) $targetTeknisiId,
                        $actorId ?: (int) $targetTeknisiId,
                        "Jadwal preventif tahun {$nextYear} (tindak lanjut tiket {$kerusakan->nomor_laporan})."
                    );

                    return "Jadwal preventif tahun {$curYear} sudah selesai; jadwal tahun {$nextYear} otomatis dibuat.";
                }

                return "Jadwal preventif tahun {$curYear} dan {$nextYear} sudah tercatat di sistem.";
            }

            return null;
        }

        // 3. Tiket dibatalkan / kembali ke dilaporkan -> pulihkan status bila tidak ada perbaikan aktif lain
        if ($wasUnretiredFromThisTicket) {
            $pc->update([
                'status_pc' => $otherInRepair ? 'rusak' : 'aktif',
                'status_penggunaan' => $otherInRepair ? 'Dalam Perbaikan' : 'Digunakan',
            ]);
        } elseif (! $otherInRepair && ($pc->status_pc === 'rusak' || $pc->status_penggunaan === 'Dalam Perbaikan')) {
            $pc->update([
                'status_pc' => 'aktif',
                'status_penggunaan' => 'Digunakan',
            ]);
        }

        if ($prevRekomendasi === 'perlu_peremajaan') {
            $stillPeremajaan = DataKerusakan::where('data_pc_id', $pc->data_pc_id)
                ->where('data_kerusakan_id', '!=', $kerusakan->data_kerusakan_id)
                ->where('status_kerusakan', 'selesai')
                ->where('rekomendasi', 'perlu_peremajaan')
                ->exists();
            if (! $stillPeremajaan) {
                $pc->update(['perlu_peremajaan' => false]);
            }
        }

        return null;
    }

    private function restoreAssetAfterTicketRemoval(?int $dataPcId, bool $wasPeremajaan, bool $wasAfkir = false): void
    {
        if (! $dataPcId) {
            return;
        }

        $pc = DataPc::find($dataPcId);
        if (! $pc) {
            return;
        }

        $otherInRepair = DataKerusakan::where('data_pc_id', $dataPcId)
            ->whereIn('status_kerusakan', ['dalam_perbaikan', 'menunggu_sparepart'])
            ->exists();

        $updates = [];
        if ($wasAfkir) {
            $stillAfkir = DataKerusakan::where('data_pc_id', $dataPcId)
                ->where('status_kerusakan', 'selesai')
                ->where('rekomendasi', 'afkir')
                ->exists();
            if (! $stillAfkir) {
                $updates['status_pc'] = $otherInRepair ? 'rusak' : 'aktif';
                $updates['status_penggunaan'] = $otherInRepair ? 'Dalam Perbaikan' : 'Digunakan';
            }
        } elseif (! $otherInRepair && ($pc->status_pc === 'rusak' || $pc->status_penggunaan === 'Dalam Perbaikan')) {
            $updates['status_pc'] = 'aktif';
            $updates['status_penggunaan'] = 'Digunakan';
        }

        if ($wasPeremajaan) {
            $stillPeremajaan = DataKerusakan::where('data_pc_id', $dataPcId)
                ->where('status_kerusakan', 'selesai')
                ->where('rekomendasi', 'perlu_peremajaan')
                ->exists();
            if (! $stillPeremajaan) {
                $updates['perlu_peremajaan'] = false;
            }
        }

        if (! empty($updates)) {
            $pc->update($updates);
        }
    }

    public function index(Request $request)
    {
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 30, 50, 100], true)) {
            $perPage = 10;
        }

        $query = DataKerusakan::with(['dataPc.karyawan', 'pelapor', 'teknisi'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim($request->input('q'));
                $q->where(function ($sub) use ($term) {
                    $sub->where('nomor_laporan', 'like', "%{$term}%")
                        ->orWhere('judul_kerusakan', 'like', "%{$term}%")
                        ->orWhere('deskripsi_kerusakan', 'like', "%{$term}%")
                        ->orWhereHas('dataPc', function ($pc) use ($term) {
                            $pc->where('nama_pc', 'like', "%{$term}%")
                                ->orWhere('kode_inventaris', 'like', "%{$term}%");
                        })
                        ->orWhereHas('pelapor', function ($k) use ($term) {
                            $k->where('nama_karyawan', 'like', "%{$term}%")
                                ->orWhere('nomor_induk_karyawan', 'like', "%{$term}%");
                        });
                });
            })
            ->when($request->filled('status_kerusakan'), function ($q) use ($request) {
                $status = $request->input('status_kerusakan');
                if ($status === 'aktif') {
                    $q->whereIn('status_kerusakan', ['dilaporkan', 'dalam_perbaikan', 'menunggu_sparepart']);
                } else {
                    $q->where('status_kerusakan', $status);
                }
            })
            ->when($request->filled('kategori_kerusakan'), function ($q) use ($request) {
                $q->where('kategori_kerusakan', $request->input('kategori_kerusakan'));
            })
            ->when($request->filled('tingkat_urgensi'), function ($q) use ($request) {
                $q->where('tingkat_urgensi', $request->input('tingkat_urgensi'));
            })
            ->when($request->filled('akibat_keterlambatan_preventif'), function ($q) use ($request) {
                $q->where('akibat_keterlambatan_preventif', (bool) $request->input('akibat_keterlambatan_preventif'));
            })
            ->latest('tanggal_lapor')
            ->latest('data_kerusakan_id');

        $kerusakans = $query->paginate($perPage)->withQueryString();

        $stats = [
            'total' => DataKerusakan::count(),
            'aktif' => DataKerusakan::whereIn('status_kerusakan', ['dilaporkan', 'dalam_perbaikan', 'menunggu_sparepart'])->count(),
            'selesai' => DataKerusakan::where('status_kerusakan', 'selesai')->count(),
            'akibat_preventif' => DataKerusakan::where('akibat_keterlambatan_preventif', true)->count(),
        ];

        return view('kerusakan.index', compact('kerusakans', 'stats'));
    }

    public function create(Request $request)
    {
        $assets = DataPc::with('karyawan')
            ->where('status_pc', '!=', 'tidak_digunakan')
            ->where(function ($q) {
                $q->whereNull('status_penggunaan')
                    ->orWhereNotIn('status_penggunaan', ['Tidak Digunakan', 'Tidak Digunakan / Afkir']);
            })
            ->orderBy('kode_inventaris')
            ->get();
        $karyawans = DataKaryawan::where('status_karyawan', 'aktif')->orderBy('nama_karyawan')->get();
        $teknisis = $this->getActiveTeknisiList();

        $selectedAssetId = $request->query('data_pc_id');

        return view('kerusakan.form', [
            'kerusakan' => new DataKerusakan([
                'tanggal_lapor' => now(),
                'tingkat_urgensi' => 'sedang',
                'status_kerusakan' => 'dilaporkan',
                'data_pc_id' => $selectedAssetId,
            ]),
            'assets' => $assets,
            'karyawans' => $karyawans,
            'teknisis' => $teknisis,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'data_pc_id' => ['required', 'exists:data_pc,data_pc_id'],
            'pelapor_karyawan_id' => ['required', 'exists:data_karyawan,data_karyawan_id'],
            'teknisi_id' => ['nullable', 'exists:akun_pengguna,akun_pengguna_id'],
            'tanggal_lapor' => ['required', 'date'],
            'kategori_kerusakan' => ['required', 'in:hardware,software,jaringan,operasional,lainnya'],
            'tingkat_urgensi' => ['required', 'in:rendah,sedang,tinggi,kritis'],
            'judul_kerusakan' => ['required', 'string', 'max:150'],
            'deskripsi_kerusakan' => ['required', 'string'],
            'penyebab_kerusakan' => ['nullable', 'string'],
            'tindakan_perbaikan' => ['nullable', 'string'],
            'status_kerusakan' => ['nullable', 'in:dilaporkan,dalam_perbaikan,menunggu_sparepart,selesai,dibatalkan'],
            'tanggal_selesai' => ['nullable', 'date'],
            'biaya_perbaikan' => ['nullable', 'numeric', 'min:0'],
            'akibat_keterlambatan_preventif' => ['nullable', 'boolean'],
            'rekomendasi' => ['nullable', 'in:lanjut_digunakan,jadwalkan_preventif,perlu_peremajaan,afkir'],
            'foto_kerusakan' => ['nullable', 'image', 'max:3072'],
        ]);

        if (empty($data['status_kerusakan'])) {
            $data['status_kerusakan'] = 'dilaporkan';
        }

        // Jika tanggal lapor adalah hari ini, simpan dengan waktu aktual agar durasi downtime akurat
        $tglLapor = Carbon::parse($data['tanggal_lapor']);
        if ($tglLapor->isToday() && $tglLapor->format('H:i:s') === '00:00:00') {
            $data['tanggal_lapor'] = now();
        }

        $data['nomor_laporan'] = DataKerusakan::generateNomorLaporan($tglLapor);

        if ($request->hasFile('foto_kerusakan')) {
            $data['foto_kerusakan'] = $request->file('foto_kerusakan')->store('kerusakan', 'public');
        }

        $data['akibat_keterlambatan_preventif'] = $request->boolean('akibat_keterlambatan_preventif');

        if ($data['status_kerusakan'] === 'selesai') {
            $data['tanggal_selesai'] = empty($data['tanggal_selesai']) ? now() : $data['tanggal_selesai'];
        } else {
            $data['tanggal_selesai'] = null;
        }

        $scheduleNote = null;
        $kerusakan = DB::transaction(function () use ($data, $request, &$scheduleNote) {
            $created = DataKerusakan::create($data);
            $scheduleNote = $this->syncAssetLifecycleState(
                $created,
                $data['rekomendasi'] ?? null,
                $data['status_kerusakan'],
                null,
                $request->user()?->akunPenggunaId()
            );

            return $created;
        });

        NotificationService::clearCache();

        $msg = "Laporan kerusakan {$kerusakan->nomor_laporan} berhasil dicatat.";
        if ($scheduleNote) {
            $msg .= " {$scheduleNote}";
        }

        return redirect()->route('kerusakan.show', $kerusakan)->with('success', $msg);
    }

    public function show(DataKerusakan $kerusakan)
    {
        $kerusakan->load(['dataPc.karyawan', 'dataPc.jadwalPreventif.formulir', 'pelapor', 'teknisi']);

        return view('kerusakan.show', compact('kerusakan'));
    }

    public function edit(DataKerusakan $kerusakan)
    {
        $assets = DataPc::with('karyawan')->orderBy('kode_inventaris')->get();
        $karyawans = DataKaryawan::where('status_karyawan', 'aktif')->orderBy('nama_karyawan')->get();
        $teknisis = $this->getActiveTeknisiList($kerusakan->teknisi_id);

        return view('kerusakan.form', compact('kerusakan', 'assets', 'karyawans', 'teknisis'));
    }

    public function update(Request $request, DataKerusakan $kerusakan)
    {
        $data = $request->validate([
            'data_pc_id' => ['required', 'exists:data_pc,data_pc_id'],
            'pelapor_karyawan_id' => ['required', 'exists:data_karyawan,data_karyawan_id'],
            'teknisi_id' => ['nullable', 'exists:akun_pengguna,akun_pengguna_id'],
            'tanggal_lapor' => ['required', 'date'],
            'kategori_kerusakan' => ['required', 'in:hardware,software,jaringan,operasional,lainnya'],
            'tingkat_urgensi' => ['required', 'in:rendah,sedang,tinggi,kritis'],
            'judul_kerusakan' => ['required', 'string', 'max:150'],
            'deskripsi_kerusakan' => ['required', 'string'],
            'penyebab_kerusakan' => ['nullable', 'string'],
            'tindakan_perbaikan' => ['nullable', 'string'],
            'status_kerusakan' => ['nullable', 'in:dilaporkan,dalam_perbaikan,menunggu_sparepart,selesai,dibatalkan'],
            'tanggal_selesai' => ['nullable', 'date'],
            'biaya_perbaikan' => ['nullable', 'numeric', 'min:0'],
            'akibat_keterlambatan_preventif' => ['nullable', 'boolean'],
            'rekomendasi' => ['nullable', 'in:lanjut_digunakan,jadwalkan_preventif,perlu_peremajaan,afkir'],
            'foto_kerusakan' => ['nullable', 'image', 'max:3072'],
        ]);

        if (empty($data['status_kerusakan'])) {
            $data['status_kerusakan'] = $kerusakan->status_kerusakan ?: 'dilaporkan';
        }

        if ($request->hasFile('foto_kerusakan')) {
            if ($kerusakan->foto_kerusakan) {
                Storage::disk('public')->delete($kerusakan->foto_kerusakan);
            }
            $data['foto_kerusakan'] = $request->file('foto_kerusakan')->store('kerusakan', 'public');
        }

        // Pada form Edit Info Laporan (hanya keluhan awal), jangan menimpa status/tindakan teknisi bila field tersebut tidak dikirim
        if (! $request->has('akibat_keterlambatan_preventif')) {
            unset($data['akibat_keterlambatan_preventif']);
        } else {
            $data['akibat_keterlambatan_preventif'] = $request->boolean('akibat_keterlambatan_preventif');
        }

        if ($data['status_kerusakan'] === 'selesai') {
            $data['tanggal_selesai'] = empty($data['tanggal_selesai'])
                ? ($kerusakan->tanggal_selesai ?: now())
                : $data['tanggal_selesai'];
        } else {
            $data['tanggal_selesai'] = null;
        }

        $oldPcId = $kerusakan->data_pc_id;
        $prevRekomendasi = $kerusakan->rekomendasi;
        $prevPeremajaan = $prevRekomendasi === 'perlu_peremajaan' && $kerusakan->status_kerusakan === 'selesai';
        $prevAfkir = $prevRekomendasi === 'afkir' && $kerusakan->status_kerusakan === 'selesai';
        $scheduleNote = null;

        DB::transaction(function () use ($kerusakan, $data, $oldPcId, $prevRekomendasi, $prevPeremajaan, $prevAfkir, $request, &$scheduleNote) {
            $kerusakan->update($data);
            if ($oldPcId && (int) $oldPcId !== (int) $kerusakan->data_pc_id) {
                $this->restoreAssetAfterTicketRemoval($oldPcId, $prevPeremajaan, $prevAfkir);
            }
            $scheduleNote = $this->syncAssetLifecycleState(
                $kerusakan,
                $data['rekomendasi'] ?? $kerusakan->rekomendasi,
                $data['status_kerusakan'],
                $prevRekomendasi,
                $request->user()?->akunPenggunaId()
            );
        });

        NotificationService::clearCache();

        $msg = "Laporan kerusakan {$kerusakan->nomor_laporan} berhasil diperbarui.";
        if ($scheduleNote) {
            $msg .= " {$scheduleNote}";
        }

        return redirect()->route('kerusakan.show', $kerusakan)->with('success', $msg);
    }

    public function tindakan(Request $request, DataKerusakan $kerusakan)
    {
        $kerusakan->load(['dataPc.karyawan', 'pelapor', 'teknisi']);
        $teknisis = $this->getActiveTeknisiList($kerusakan->teknisi_id);
        $preferSelesai = $request->query('aksi') === 'selesai';

        return view('kerusakan.tindakan', compact('kerusakan', 'teknisis', 'preferSelesai'));
    }

    public function simpanTindakan(Request $request, DataKerusakan $kerusakan)
    {
        $targetStatus = $request->input('submit_action') === 'selesai'
            ? 'selesai'
            : (string) $request->input('status_kerusakan');

        $request->merge(['status_kerusakan' => $targetStatus]);

        $isSelesai = $targetStatus === 'selesai';
        $isActiveWork = in_array($targetStatus, ['dalam_perbaikan', 'menunggu_sparepart'], true);

        $data = $request->validate([
            'teknisi_id' => [$isSelesai || $isActiveWork ? 'required' : 'nullable', 'exists:akun_pengguna,akun_pengguna_id'],
            'status_kerusakan' => ['required', 'in:dilaporkan,dalam_perbaikan,menunggu_sparepart,selesai,dibatalkan'],
            'penyebab_kerusakan' => [$isSelesai ? 'required' : 'nullable', 'string'],
            'tindakan_perbaikan' => [$isSelesai ? 'required' : 'nullable', 'string'],
            'tanggal_selesai' => ['nullable', 'date'],
            'biaya_perbaikan' => ['nullable', 'numeric', 'min:0'],
            'akibat_keterlambatan_preventif' => ['nullable', 'boolean'],
            'rekomendasi' => ['nullable', 'in:lanjut_digunakan,jadwalkan_preventif,perlu_peremajaan,afkir'],
        ], [
            'teknisi_id.required' => 'Silakan pilih Teknisi IT yang menangani tiket ini.',
            'penyebab_kerusakan.required' => 'Analisis akar penyebab wajib diisi sebelum menyelesaikan tiket.',
            'tindakan_perbaikan.required' => 'Tindakan perbaikan / solusi wajib diisi sebelum menyelesaikan tiket.',
        ]);

        $data['akibat_keterlambatan_preventif'] = $request->boolean('akibat_keterlambatan_preventif');
        $data['biaya_perbaikan'] = $data['biaya_perbaikan'] ?? 0;

        if ($isSelesai) {
            if (! empty($data['tanggal_selesai'])) {
                $tglSelesai = Carbon::parse($data['tanggal_selesai']);
                $tglLapor = $kerusakan->tanggal_lapor?->copy()->startOfDay();

                if ($tglLapor && $tglSelesai->copy()->startOfDay()->lt($tglLapor)) {
                    return back()
                        ->withErrors(['tanggal_selesai' => 'Tanggal selesai tidak boleh lebih awal dari tanggal lapor (' . $kerusakan->tanggal_lapor->format('d/m/Y') . ').'])
                        ->withInput();
                }

                if ($tglSelesai->isToday() && $tglSelesai->format('H:i:s') === '00:00:00') {
                    $tglSelesai = now();
                } elseif ($kerusakan->tanggal_lapor && $tglSelesai->lt($kerusakan->tanggal_lapor)) {
                    $tglSelesai = $kerusakan->tanggal_lapor->copy();
                }
                $data['tanggal_selesai'] = $tglSelesai;
            } else {
                $data['tanggal_selesai'] = now();
            }
        } else {
            // Tiket yang belum selesai (atau dibatalkan) tidak boleh menyimpan tanggal selesai
            $data['tanggal_selesai'] = null;
        }

        $prevRekomendasi = $kerusakan->rekomendasi;
        $scheduleNote = null;

        DB::transaction(function () use ($kerusakan, $data, $targetStatus, $prevRekomendasi, $request, &$scheduleNote) {
            $kerusakan->update($data);
            $scheduleNote = $this->syncAssetLifecycleState(
                $kerusakan,
                $data['rekomendasi'] ?? null,
                $targetStatus,
                $prevRekomendasi,
                $request->user()?->akunPenggunaId()
            );
        });

        NotificationService::clearCache();

        $msg = match ($targetStatus) {
            'selesai' => "Tiket trouble {$kerusakan->nomor_laporan} telah selesai diperbaiki dan ditutup.",
            'dibatalkan' => "Tiket trouble {$kerusakan->nomor_laporan} telah dibatalkan.",
            default => "Progres penanganan tiket {$kerusakan->nomor_laporan} berhasil diperbarui.",
        };
        if ($scheduleNote) {
            $msg .= " {$scheduleNote}";
        }

        return redirect()->route('kerusakan.show', $kerusakan)->with('success', $msg);
    }

    public function selesaikanCepat(Request $request, DataKerusakan $kerusakan)
    {
        if ($kerusakan->status_kerusakan === 'selesai') {
            return back()->with('info', "Tiket {$kerusakan->nomor_laporan} sudah berstatus Selesai.");
        }

        if (! $kerusakan->isReadyToComplete()) {
            return redirect()
                ->route('kerusakan.tindakan', [$kerusakan, 'aksi' => 'selesai'])
                ->with('info', "Lengkapi analisis penyebab dan tindakan perbaikan terlebih dahulu untuk menyelesaikan tiket {$kerusakan->nomor_laporan}.");
        }

        $teknisiId = $kerusakan->teknisi_id ?: $request->user()?->akunPenggunaId();
        $scheduleNote = null;

        DB::transaction(function () use ($kerusakan, $teknisiId, $request, &$scheduleNote) {
            $prevRekomendasi = $kerusakan->rekomendasi;
            $kerusakan->update([
                'status_kerusakan' => 'selesai',
                'tanggal_selesai' => now(),
                'teknisi_id' => $teknisiId,
            ]);

            $scheduleNote = $this->syncAssetLifecycleState(
                $kerusakan,
                $kerusakan->rekomendasi,
                'selesai',
                $prevRekomendasi,
                $request->user()?->akunPenggunaId()
            );
        });

        NotificationService::clearCache();

        $msg = "Tiket trouble {$kerusakan->nomor_laporan} telah ditandai Selesai Diperbaiki.";
        if ($scheduleNote) {
            $msg .= " {$scheduleNote}";
        }

        return back()->with('success', $msg);
    }

    public function destroy(DataKerusakan $kerusakan)
    {
        if ($kerusakan->foto_kerusakan) {
            Storage::disk('public')->delete($kerusakan->foto_kerusakan);
        }
        $nomor = $kerusakan->nomor_laporan;
        $pcId = $kerusakan->data_pc_id;
        $wasPeremajaan = $kerusakan->rekomendasi === 'perlu_peremajaan' && $kerusakan->status_kerusakan === 'selesai';
        $wasAfkir = $kerusakan->rekomendasi === 'afkir' && $kerusakan->status_kerusakan === 'selesai';

        DB::transaction(function () use ($kerusakan, $pcId, $wasPeremajaan, $wasAfkir) {
            $kerusakan->delete();
            $this->restoreAssetAfterTicketRemoval($pcId, $wasPeremajaan, $wasAfkir);
        });

        NotificationService::clearCache();

        return redirect()->route('kerusakan.index')
            ->with('success', "Laporan kerusakan {$nomor} berhasil dihapus.");
    }
}
