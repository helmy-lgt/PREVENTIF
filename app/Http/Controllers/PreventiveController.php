<?php

namespace App\Http\Controllers;

use App\Models\AkunPengguna;
use App\Models\DaftarChecksheet;
use App\Models\DataKaryawan;
use App\Models\DataKerusakan;
use App\Models\DataPc;
use App\Models\FormulirPreventif;
use App\Models\FotoPemeriksaan;
use App\Models\HasilChecksheet;
use App\Models\JadwalPreventif;
use App\Models\KonfirmasiKaryawan;
use App\Models\RiwayatPenjadwalan;
use App\Models\RiwayatStatusPreventif;
use App\Models\ValidasiPreventif;
use App\Support\ExcelHelper;
use App\Support\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class PreventiveController extends Controller
{
    public function jadwal(Request $request)
    {
        if (JadwalPreventif::syncOverdueSchedules() > 0) {
            NotificationService::clearCache();
        }

        \App\Services\TemplatePmService::ensureDefaultTemplates();

        $schedules = JadwalPreventif::with(['dataPc.karyawan', 'templatePm', 'teknisi', 'formulir', 'konfirmasiTerakhir', 'riwayatPenjadwalan'])
            ->when($request->tahun, fn ($q, $t) => $q->where('tahun', $t))
            ->when($request->status_jadwal, fn ($q, $s) => $q->where('status_jadwal', $s))
            ->when($request->q, function ($q, $v) {
                $q->whereHas('dataPc', function ($pc) use ($v) {
                    $pc->where('kode_inventaris', 'like', "%{$v}%")
                        ->orWhere('nama_pc', 'like', "%{$v}%")
                        ->orWhere('departemen', 'like', "%{$v}%")
                        ->orWhereHas('karyawan', fn ($k) => $k->where('nama_karyawan', 'like', "%{$v}%"));
                });
            })
            ->orderBy('tanggal_rencana')
            ->paginate(12)
            ->withQueryString();

        // Pastikan setiap jadwal memiliki entri konfirmasi & token QR
        foreach ($schedules as $s) {
            if (!$s->konfirmasiTerakhir) {
                $k = KonfirmasiKaryawan::create([
                    'jadwal_preventif_id' => $s->jadwal_preventif_id,
                    'data_karyawan_id' => $s->dataPc?->karyawan_penanggung_jawab_id,
                    'nama_pic' => $s->dataPc?->karyawan?->nama_karyawan,
                    'status_konfirmasi' => 'menunggu',
                    'token_qr' => 'QR-KONF-' . str()->upper(str()->random(10)),
                ]);
                $s->setRelation('konfirmasiTerakhir', $k);
            }
        }

        $activeTemplates = \App\Models\TemplatePm::whereIn('kategori_aset', \App\Models\TemplatePm::SUPPORTED_CATEGORIES)
            ->withCount('butirAktif')
            ->orderBy('template_pm_id')
            ->get()
            ->map(function ($tpl) {
                $tpl->perangkat_aktif_count = \App\Services\TemplatePmService::eligibleAssetsForTemplate($tpl)->count();
                $tpl->perangkat_terjadwal_count = \App\Services\TemplatePmService::countScheduledDevices($tpl);
                return $tpl;
            });

        $karyawanList = DataKaryawan::where('status_karyawan', 'aktif')->orderBy('nama_karyawan')->get();

        return view('preventive.jadwal', compact('schedules', 'activeTemplates', 'karyawanList'));
    }

    public function destroyJadwal(JadwalPreventif $jadwal)
    {
        $pcName = $jadwal->dataPc?->kode_inventaris ?? 'PC';
        $tahun = $jadwal->tahun;

        if ($jadwal->formulir()->exists()) {
            return back()->with('error', "Jadwal preventif untuk {$pcName} (Tahun {$tahun}) tidak dapat dihapus karena sudah memiliki data checksheet / telah dilakukan tindakan pemeliharaan preventif.");
        }

        try {
            DB::transaction(function () use ($jadwal) {
                KonfirmasiKaryawan::where('jadwal_preventif_id', $jadwal->jadwal_preventif_id)->delete();
                RiwayatStatusPreventif::where('jadwal_preventif_id', $jadwal->jadwal_preventif_id)->delete();
                RiwayatPenjadwalan::where('jadwal_preventif_id', $jadwal->jadwal_preventif_id)->delete();
                $jadwal->delete();
            });

            NotificationService::clearCache();

            return redirect()->route('preventive.page', ['page' => 'jadwal'])
                ->with('success', "Jadwal preventif untuk {$pcName} (Tahun {$tahun}) berhasil dibatalkan dan dihapus.");
        } catch (\Throwable $e) {
            return back()->with('error', "Gagal menghapus jadwal preventif untuk {$pcName}: data ini masih memiliki relasi aktif di sistem.");
        }
    }

    public function bulkAction(Request $request)
    {
        $action = $request->input('bulk_action');

        if ($action === 'delete') {
            $ids = $request->input('ids', []);
            if (! empty($ids) && is_array($ids)) {
                $deletedCount = 0;
                $skippedCount = 0;

                DB::transaction(function () use ($ids, &$deletedCount, &$skippedCount) {
                    $schedules = JadwalPreventif::with(['dataPc', 'formulir'])->whereIn('jadwal_preventif_id', $ids)->get();

                    foreach ($schedules as $sch) {
                        // Jangan hapus jadwal yang sudah memiliki checksheet / formulir
                        if ($sch->formulir) {
                            $skippedCount++;
                            continue;
                        }

                        KonfirmasiKaryawan::where('jadwal_preventif_id', $sch->jadwal_preventif_id)->delete();
                        RiwayatStatusPreventif::where('jadwal_preventif_id', $sch->jadwal_preventif_id)->delete();
                        RiwayatPenjadwalan::where('jadwal_preventif_id', $sch->jadwal_preventif_id)->delete();
                        $sch->delete();
                        $deletedCount++;
                    }
                });

                NotificationService::clearCache();

                if ($deletedCount > 0 && $skippedCount > 0) {
                    return redirect()->route('preventive.page', ['page' => 'jadwal'])
                        ->with('warning', "{$deletedCount} jadwal preventif berhasil dihapus. Sebanyak {$skippedCount} jadwal dilewati karena sudah memiliki data checksheet.");
                }

                if ($deletedCount > 0) {
                    return redirect()->route('preventive.page', ['page' => 'jadwal'])
                        ->with('success', "{$deletedCount} jadwal preventif terpilih berhasil dihapus.");
                }

                if ($skippedCount > 0) {
                    return redirect()->route('preventive.page', ['page' => 'jadwal'])
                        ->with('error', "Seluruh jadwal yang dipilih ({$skippedCount} jadwal) tidak dapat dihapus karena sudah memiliki data checksheet.");
                }
            }
        }

        return redirect()->route('preventive.page', ['page' => 'jadwal'])
            ->with('info', 'Tidak ada data jadwal preventif yang diproses.');
    }

    public function konfirmasi(Request $request)
    {
        $confirmations = KonfirmasiKaryawan::with(['jadwal.dataPc', 'jadwal.teknisi', 'karyawan'])
            ->when($request->status_konfirmasi, fn ($q, $s) => $q->where('status_konfirmasi', $s))
            ->when($request->q, function ($q, $v) {
                $q->where(function ($sub) use ($v) {
                    $sub->where('token_qr', 'like', "%{$v}%")
                        ->orWhereHas('karyawan', fn ($k) => $k->where('nama_karyawan', 'like', "%{$v}%")->orWhere('nomor_induk_karyawan', 'like', "%{$v}%"))
                        ->orWhereHas('jadwal.dataPc', fn ($pc) => $pc->where('kode_inventaris', 'like', "%{$v}%")->orWhere('nama_pc', 'like', "%{$v}%"));
                });
            })
            ->latest('konfirmasi_karyawan_id')
            ->paginate(10)
            ->withQueryString();

        return view('preventive.konfirmasi', compact('confirmations'));
    }

    public function prosesKonfirmasi(Request $request, KonfirmasiKaryawan $konfirmasi)
    {
        // Rute publik dan ID di URL mudah ditebak: hanya pemegang token QR yang boleh.
        abort_unless(hash_equals($konfirmasi->token_qr, (string) $request->input('token_qr')), 403, 'Token QR tidak valid.');

        $data = $request->validate([
            'status_konfirmasi' => ['required', 'in:tersedia,tidak_tersedia'],
            'data_karyawan_id' => ['nullable', 'exists:data_karyawan,data_karyawan_id'],
            'nama_pic' => ['nullable', 'string', 'max:150'],
            'tanggal_waktu_konfirmasi' => ['nullable', 'date'],
            'tanggal_usulan_baru' => ['required_if:status_konfirmasi,tidak_tersedia', 'nullable', 'date'],
            'alasan_ketidaksesuaian' => ['required_if:status_konfirmasi,tidak_tersedia', 'nullable', 'string', 'max:500'],
        ]);

        $karyawan = null;
        if (!empty($data['data_karyawan_id'])) {
            $karyawan = DataKaryawan::find($data['data_karyawan_id']);
        }

        $namaPic = $karyawan ? $karyawan->nama_karyawan : (!empty($data['nama_pic']) ? $data['nama_pic'] : ($konfirmasi->nama_pic ?: ($konfirmasi->jadwal->dataPc?->karyawan?->nama_karyawan ?? 'Pengguna Unit')));
        $karyawanId = $karyawan ? $karyawan->data_karyawan_id : (!empty($data['data_karyawan_id']) ? $data['data_karyawan_id'] : $konfirmasi->data_karyawan_id);
        $waktuKonfirmasi = !empty($data['tanggal_waktu_konfirmasi']) ? $data['tanggal_waktu_konfirmasi'] : now();

        DB::transaction(function () use ($konfirmasi, $data, $namaPic, $karyawanId, $waktuKonfirmasi, $request) {
            $jadwal = $konfirmasi->jadwal;
            $statusLama = $jadwal->status_jadwal;

            $konfirmasi->update([
                'data_karyawan_id' => $karyawanId,
                'nama_pic' => $namaPic,
                'status_konfirmasi' => $data['status_konfirmasi'],
                'tanggal_konfirmasi' => $waktuKonfirmasi,
                'tanggal_usulan_baru' => $data['status_konfirmasi'] === 'tidak_tersedia' ? $data['tanggal_usulan_baru'] : null,
                'alasan_ketidaksesuaian' => $data['status_konfirmasi'] === 'tidak_tersedia' ? $data['alasan_ketidaksesuaian'] : null,
            ]);

            if ($data['status_konfirmasi'] === 'tersedia') {
                $jadwal->update(['status_jadwal' => 'siap_diperiksa']);
                $statusBaru = 'siap_diperiksa';
                $ket = "Karyawan ({$namaPic}) mengonfirmasi perangkat PC tersedia dan siap diperiksa.";
            } else {
                $jadwal->update(['status_jadwal' => 'menunggu_penjadwalan_ulang']);
                $statusBaru = 'menunggu_penjadwalan_ulang';
                $ket = "Karyawan ({$namaPic}) mengajukan penjadwalan ulang ke tanggal " . $data['tanggal_usulan_baru'] . ': ' . $data['alasan_ketidaksesuaian'];

                $pemrosesId = $request->user()?->akunPenggunaId() ?? $jadwal->teknisi_id;
                RiwayatPenjadwalan::create([
                    'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                    'tanggal_sebelumnya' => $jadwal->tanggal_rencana,
                    'tanggal_pengganti' => $data['tanggal_usulan_baru'],
                    'alasan_perubahan' => $data['alasan_ketidaksesuaian'],
                    'diajukan_oleh' => 'karyawan',
                    'nama_pengaju' => $namaPic,
                    'karyawan_id' => $karyawanId,
                    'diproses_oleh' => $pemrosesId,
                    'diproses_pada' => null,
                ]);
            }

            RiwayatStatusPreventif::create([
                'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                'status_sebelumnya' => $statusLama,
                'status_baru' => $statusBaru,
                'diubah_oleh' => $request->user()?->akunPenggunaId() ?? $jadwal->teknisi_id,
                'keterangan' => $ket,
            ]);
        });

        NotificationService::clearCache();

        return back()->with('success', 'Konfirmasi berhasil disimpan. Terima kasih. Proses konfirmasi Anda telah selesai.');
    }

    public function reschedule(Request $request)
    {
        $histories = RiwayatPenjadwalan::with(['jadwal.dataPc', 'karyawan', 'pemroses'])
            ->latest('riwayat_penjadwalan_id')
            ->paginate(10)
            ->withQueryString();

        $activeSchedules = JadwalPreventif::with(['dataPc.karyawan', 'konfirmasiTerakhir'])
            ->whereNotIn('status_jadwal', ['selesai'])
            ->orderBy('tanggal_rencana')
            ->get();

        return view('preventive.reschedule', compact('histories', 'activeSchedules'));
    }

    public function storeReschedule(Request $request)
    {
        $data = $request->validate([
            'jadwal_preventif_id' => ['required', 'exists:jadwal_preventif,jadwal_preventif_id'],
            'tanggal_pengganti' => ['required', 'date'],
            'alasan_perubahan' => ['required', 'string', 'max:500'],
            'diajukan_oleh' => ['required', 'in:teknisi,karyawan'],
            'nama_pengaju' => ['nullable', 'string', 'max:150'],
            'karyawan_id' => ['nullable', 'exists:data_karyawan,data_karyawan_id'],
        ]);

        $redirectRoute = $request->input('redirect_to', 'jadwal');

        DB::transaction(function () use ($data, $request) {
            $jadwal = JadwalPreventif::with('dataPc')->findOrFail($data['jadwal_preventif_id']);
            $tanggalLama = $jadwal->tanggal_rencana;
            $statusLama = $jadwal->status_jadwal;

            RiwayatPenjadwalan::create([
                'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                'tanggal_sebelumnya' => $tanggalLama,
                'tanggal_pengganti' => $data['tanggal_pengganti'],
                'alasan_perubahan' => $data['alasan_perubahan'],
                'diajukan_oleh' => $data['diajukan_oleh'],
                'nama_pengaju' => $data['nama_pengaju'] ?? null,
                'karyawan_id' => $data['karyawan_id'] ?? $jadwal->dataPc?->karyawan_penanggung_jawab_id,
                'diproses_oleh' => $request->user()->akunPenggunaId(),
                'diproses_pada' => now(),
            ]);

            // Bersihkan formulir draf jika ada agar tidak menggantung di antrean periksa
            $draftFormulir = FormulirPreventif::where('jadwal_preventif_id', $jadwal->jadwal_preventif_id)
                ->where('status_formulir', 'draf')
                ->first();
            if ($draftFormulir) {
                $hasilIds = HasilChecksheet::where('formulir_preventif_id', $draftFormulir->formulir_preventif_id)->pluck('hasil_checksheet_id');
                FotoPemeriksaan::whereIn('hasil_checksheet_id', $hasilIds)->delete();
                HasilChecksheet::where('formulir_preventif_id', $draftFormulir->formulir_preventif_id)->delete();
                $draftFormulir->delete();
            }

            // PERBAIKAN PENTING: Status diubah ke 'menunggu_penjadwalan_ulang', BUKAN 'siap_diperiksa'
            // Sehingga jadwal masa depan (reschedule) TIDAK masuk ke antrean periksa aktif
            $jadwal->update([
                'tanggal_rencana' => $data['tanggal_pengganti'],
                'status_jadwal' => 'menunggu_penjadwalan_ulang',
            ]);

            KonfirmasiKaryawan::where('jadwal_preventif_id', $jadwal->jadwal_preventif_id)
                ->latest('konfirmasi_karyawan_id')
                ->first()
                ?->update([
                    'status_konfirmasi' => 'menunggu',
                    'tanggal_konfirmasi' => null,
                    'tanggal_usulan_baru' => $data['tanggal_pengganti'],
                    'alasan_ketidaksesuaian' => $data['alasan_perubahan'],
                ]);

            RiwayatStatusPreventif::create([
                'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                'status_sebelumnya' => $statusLama,
                'status_baru' => 'menunggu_penjadwalan_ulang',
                'diubah_oleh' => $request->user()->akunPenggunaId(),
                'keterangan' => "Jadwal diubah dari {$tanggalLama->format('d/m/Y')} ke " . date('d/m/Y', strtotime($data['tanggal_pengganti'])) . " atas pengajuan " . (($data['nama_pengaju'] ?? null) ?: $data['diajukan_oleh']) . ": {$data['alasan_perubahan']}",
            ]);
        });

        NotificationService::clearCache();

        return redirect()->route('preventive.page', ['page' => $redirectRoute])
            ->with('success', 'Jadwal preventif berhasil diperbarui ke tanggal baru.');
    }

    public function approveReschedule(Request $request, JadwalPreventif $jadwal)
    {
        $jadwal->load(['konfirmasiTerakhir', 'dataPc.karyawan']);
        $konf = $jadwal->konfirmasiTerakhir;
        $pendingRiwayat = RiwayatPenjadwalan::where('jadwal_preventif_id', $jadwal->jadwal_preventif_id)
            ->whereNull('diproses_pada')
            ->latest('riwayat_penjadwalan_id')
            ->first();

        $proposedDate = $konf?->tanggal_usulan_baru ?: $pendingRiwayat?->tanggal_pengganti;
        if (! $proposedDate) {
            return back()->with('error', 'Tidak ada usulan tanggal penjadwalan ulang dari karyawan untuk jadwal ini.');
        }

        $tglBaruCarbon = Carbon::parse($proposedDate);
        $tglBaru = $tglBaruCarbon->toDateString();
        $newStatus = $tglBaruCarbon->lte(today()) ? 'siap_diperiksa' : 'terjadwal';

        DB::transaction(function () use ($jadwal, $konf, $pendingRiwayat, $tglBaru, $newStatus, $request) {
            $statusLama = $jadwal->status_jadwal;
            $tanggalLama = $jadwal->tanggal_rencana;
            $actorId = $request->user()->akunPenggunaId();

            $jadwal->update([
                'tanggal_rencana' => $tglBaru,
                'status_jadwal' => $newStatus,
            ]);

            if ($konf) {
                $konf->update([
                    'status_konfirmasi' => $newStatus === 'siap_diperiksa' ? 'tersedia' : 'menunggu',
                    'tanggal_konfirmasi' => $newStatus === 'siap_diperiksa' ? now() : null,
                    'tanggal_usulan_baru' => null,
                ]);
            }

            if ($pendingRiwayat) {
                $pendingRiwayat->update([
                    'diproses_oleh' => $actorId,
                    'diproses_pada' => now(),
                ]);
            } else {
                RiwayatPenjadwalan::create([
                    'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                    'tanggal_sebelumnya' => $tanggalLama,
                    'tanggal_pengganti' => $tglBaru,
                    'alasan_perubahan' => $konf?->alasan_ketidaksesuaian ?: 'Persetujuan usulan tanggal baru karyawan.',
                    'diajukan_oleh' => 'karyawan',
                    'nama_pengaju' => $konf?->nama_pic ?: $jadwal->dataPc?->karyawan?->nama_karyawan,
                    'karyawan_id' => $konf?->data_karyawan_id ?: $jadwal->dataPc?->karyawan_penanggung_jawab_id,
                    'diproses_oleh' => $actorId,
                    'diproses_pada' => now(),
                ]);
            }

            RiwayatStatusPreventif::create([
                'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                'status_sebelumnya' => $statusLama,
                'status_baru' => $newStatus,
                'diubah_oleh' => $actorId,
                'keterangan' => 'Usulan tanggal baru karyawan (' . date('d/m/Y', strtotime($tglBaru)) . ') disetujui.',
            ]);
        });

        NotificationService::clearCache();

        return redirect()->route('preventive.page', ['page' => 'jadwal'])
            ->with('success', "Usulan tanggal baru {$tglBaruCarbon->translatedFormat('d M Y')} untuk {$jadwal->dataPc?->kode_inventaris} disetujui.");
    }

    public function konfirmasiTeknisi(Request $request, JadwalPreventif $jadwal)
    {
        $data = $request->validate([
            'data_karyawan_id' => ['nullable', 'exists:data_karyawan,data_karyawan_id'],
            'nama_pic' => ['nullable', 'string', 'max:150'],
            'tanggal_waktu_konfirmasi' => ['required', 'date'],
            'kesiapan_unit' => ['required', 'in:tersedia,tidak_tersedia'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $karyawan = null;
        if (!empty($data['data_karyawan_id'])) {
            $karyawan = DataKaryawan::find($data['data_karyawan_id']);
        }

        $namaPic = $karyawan ? $karyawan->nama_karyawan : ($data['nama_pic'] ?: ($jadwal->dataPc?->karyawan?->nama_karyawan ?? 'Pengguna Unit'));
        $departemen = $karyawan ? $karyawan->departemen : ($jadwal->dataPc?->departemen ?? null);
        $karyawanId = $karyawan ? $karyawan->data_karyawan_id : $jadwal->dataPc?->karyawan_penanggung_jawab_id;
        $tglKonfirmasi = date('Y-m-d', strtotime($data['tanggal_waktu_konfirmasi']));

        DB::transaction(function () use ($jadwal, $data, $namaPic, $departemen, $karyawanId, $tglKonfirmasi, $request) {
            $statusLama = $jadwal->status_jadwal;

            $konfirmasi = KonfirmasiKaryawan::where('jadwal_preventif_id', $jadwal->jadwal_preventif_id)->first();
            if (!$konfirmasi) {
                $konfirmasi = new KonfirmasiKaryawan([
                    'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                    'token_qr' => 'QR-KONF-' . str()->upper(str()->random(10)),
                ]);
            }

            $konfirmasi->data_karyawan_id = $karyawanId;
            $konfirmasi->nama_pic = $namaPic;
            $konfirmasi->status_konfirmasi = $data['kesiapan_unit'];
            $konfirmasi->tanggal_konfirmasi = $data['tanggal_waktu_konfirmasi'];
            $konfirmasi->catatan = $data['catatan'] ?? null;
            $konfirmasi->save();

            if ($data['kesiapan_unit'] === 'tersedia') {
                $jadwal->update([
                    'status_jadwal' => 'siap_diperiksa',
                    'tanggal_rencana' => $tglKonfirmasi,
                ]);

                $formulir = FormulirPreventif::firstOrCreate(
                    ['jadwal_preventif_id' => $jadwal->jadwal_preventif_id],
                    [
                        'data_pc_id' => $jadwal->data_pc_id,
                        'teknisi_id' => $request->user()->akunPenggunaId(),
                        'nomor_dokumen' => 'FRM-PM/' . $jadwal->tahun . '/' . str_pad((string)$jadwal->jadwal_preventif_id, 4, '0', STR_PAD_LEFT),
                        'tanggal_preventif' => $tglKonfirmasi,
                        'nama_karyawan' => $namaPic,
                        'departemen' => $departemen,
                        'status_formulir' => 'draf',
                        'kondisi_setelah_preventif' => 'berfungsi_normal',
                    ]
                );

                $formulir->update([
                    'nama_karyawan' => $namaPic,
                    'departemen' => $departemen,
                    'tanggal_preventif' => $tglKonfirmasi,
                    'teknisi_id' => $request->user()->akunPenggunaId(),
                ]);

                RiwayatStatusPreventif::create([
                    'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                    'status_sebelumnya' => $statusLama,
                    'status_baru' => 'siap_diperiksa',
                    'diubah_oleh' => $request->user()->akunPenggunaId(),
                    'keterangan' => "Konfirmasi teknisi ke PIC ({$namaPic}) selesai. Unit siap diperiksa.",
                ]);
            } else {
                $jadwal->update(['status_jadwal' => 'tidak_tersedia']);
                RiwayatStatusPreventif::create([
                    'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                    'status_sebelumnya' => $statusLama,
                    'status_baru' => 'tidak_tersedia',
                    'diubah_oleh' => $request->user()->akunPenggunaId(),
                    'keterangan' => "Konfirmasi teknisi: Unit tidak tersedia/sedang sibuk (" . ($data['catatan'] ?? 'Perlu reschedule') . ").",
                ]);
            }
        });

        if ($data['kesiapan_unit'] === 'tersedia') {
            NotificationService::clearCache();

            return redirect()->route('preventive.checklist.edit', $jadwal)
                ->with('success', "Konfirmasi berhasil! Unit {$jadwal->dataPc?->kode_inventaris} siap diperiksa bersama {$namaPic}. Silakan lengkapi checksheet berikut.");
        }

        NotificationService::clearCache();

        return redirect()->route('preventive.page', ['page' => 'jadwal'])
            ->with('warning', "Status unit {$jadwal->dataPc?->kode_inventaris} ditandai tidak tersedia. Silakan gunakan tombol 'Ubah Jadwal' untuk menentukan tanggal pengganti.");
    }

    public function checklist(Request $request)
    {
        // Antrean pemeriksaan: jadwal siap/dalam pemeriksaan (tanggal <= hari ini), plus jadwal ditolak / perlu pemeriksaan ulang
        $schedulesReady = JadwalPreventif::with(['dataPc.karyawan', 'templatePm', 'teknisi', 'formulir.validasiKaryawan', 'formulir.validasiKetuaIt'])
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereIn('status_jadwal', ['siap_diperiksa', 'dalam_pemeriksaan'])
                        ->whereDate('tanggal_rencana', '<=', today());
                })->orWhere('status_jadwal', 'ditolak')
                  ->orWhereHas('formulir', fn ($f) => $f->where('status_formulir', 'perlu_pemeriksaan_ulang'));
            })
            ->orderBy('tanggal_rencana')
            ->get();

        $formulirs = FormulirPreventif::with(['dataPc', 'teknisi', 'jadwal.templatePm', 'validasiKaryawan', 'validasiKetuaIt'])
            ->when($request->status_formulir, fn ($q, $s) => $q->where('status_formulir', $s))
            ->when($request->q, function ($q, $v) {
                $q->where(function ($sub) use ($v) {
                    $sub->where('nomor_dokumen', 'like', "%{$v}%")
                        ->orWhere('nama_karyawan', 'like', "%{$v}%")
                        ->orWhereHas('dataPc', fn ($pc) => $pc->where('kode_inventaris', 'like', "%{$v}%")->orWhere('nama_pc', 'like', "%{$v}%"));
                });
            })
            ->latest('formulir_preventif_id')
            ->paginate(10)
            ->withQueryString();

        return view('preventive.checklist', compact('schedulesReady', 'formulirs'));
    }

    public function editChecklist(Request $request, JadwalPreventif $jadwal)
    {
        $jadwal->load(['dataPc.karyawan', 'teknisi', 'formulir.validasiKaryawan', 'formulir.validasiKetuaIt']);

        $allowedToOpen = in_array($jadwal->status_jadwal, [
            'siap_diperiksa',
            'dalam_pemeriksaan',
            'menunggu_validasi_karyawan',
            'menunggu_validasi_ketua_it',
            'selesai',
            'ditolak',
        ], true) || $jadwal->formulir !== null;

        if (! $allowedToOpen) {
            $kode = $jadwal->dataPc?->kode_inventaris ?? 'unit ini';

            return redirect()->route('preventive.page', ['page' => 'jadwal'])
                ->with('warning', "Unit {$kode} belum dikonfirmasi siap diperiksa. Lakukan Konfirmasi ketersediaan PIC terlebih dahulu.");
        }

        $formulir = FormulirPreventif::firstOrCreate(
            ['jadwal_preventif_id' => $jadwal->jadwal_preventif_id],
            [
                'data_pc_id' => $jadwal->data_pc_id,
                'teknisi_id' => $jadwal->teknisi_id ?: $request->user()->akunPenggunaId(),
                'nomor_dokumen' => 'FRM-PM/' . $jadwal->tahun . '/' . str_pad((string) $jadwal->jadwal_preventif_id, 4, '0', STR_PAD_LEFT),
                'nama_karyawan' => $jadwal->dataPc?->karyawan?->nama_karyawan ?? 'Staf Pengguna',
                'departemen' => $jadwal->dataPc?->departemen ?? $jadwal->dataPc?->karyawan?->departemen ?? 'Umum',
                'tanggal_preventif' => today(),
                'jenis_pc_laptop' => true,
                'tindakan_pembersihan_perangkat' => true,
                'tindakan_pemeriksaan_jaringan' => true,
                'tindakan_pembaruan_sistem' => true,
                'kondisi_setelah_preventif' => 'berfungsi_normal',
                'status_formulir' => 'draf',
            ]
        );
        $formulir->load(['validasiKaryawan', 'validasiKetuaIt']);

        if (in_array($jadwal->status_jadwal, ['siap_diperiksa', 'ditolak'], true)) {
            $statusLama = $jadwal->status_jadwal;
            $jadwal->update(['status_jadwal' => 'dalam_pemeriksaan']);
            RiwayatStatusPreventif::create([
                'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                'status_sebelumnya' => $statusLama,
                'status_baru' => 'dalam_pemeriksaan',
                'diubah_oleh' => $request->user()->akunPenggunaId(),
                'keterangan' => $statusLama === 'ditolak'
                    ? "Teknisi membuka kembali checksheet {$formulir->nomor_dokumen} untuk revisi / pemeriksaan ulang."
                    : "Teknisi membuka dan mengisi checksheet {$formulir->nomor_dokumen}.",
            ]);
            NotificationService::clearCache();
        }

        $items = \App\Services\TemplatePmService::resolveChecklistItemsForSchedule($jadwal);

        $existingHasil = HasilChecksheet::with('foto')
            ->where('formulir_preventif_id', $formulir->formulir_preventif_id)
            ->get()
            ->keyBy('daftar_checksheet_id');

        if ($existingHasil->isNotEmpty()) {
            $missingIds = $existingHasil->keys()->diff($items->pluck('daftar_checksheet_id'));
            if ($missingIds->isNotEmpty()) {
                $legacyItems = DaftarChecksheet::whereIn('daftar_checksheet_id', $missingIds)
                    ->orderBy('kategori')
                    ->orderBy('urutan')
                    ->get();
                $items = $items->concat($legacyItems)->values();
            }
        }

        $linkedKerusakan = DataKerusakan::where('data_pc_id', $jadwal->data_pc_id)
            ->where('deskripsi_kerusakan', 'like', "%{$formulir->nomor_dokumen}%")
            ->latest('data_kerusakan_id')
            ->first();

        return view('preventive.checklist-form', compact('jadwal', 'formulir', 'items', 'existingHasil', 'linkedKerusakan'));
    }

    public function simpanChecklist(Request $request, JadwalPreventif $jadwal)
    {
        $data = $request->validate([
            'tanggal_preventif' => ['required', 'date'],
            'nama_karyawan' => ['required', 'string', 'max:150'],
            'departemen' => ['nullable', 'string', 'max:150'],
            'jenis_pc_laptop' => ['nullable', 'boolean'],
            'jenis_cctv_nvr_dvr' => ['nullable', 'boolean'],
            'jenis_printer_scanner' => ['nullable', 'boolean'],
            'jenis_software' => ['nullable', 'boolean'],
            'tindakan_pembersihan_perangkat' => ['nullable', 'boolean'],
            'tindakan_pemeriksaan_jaringan' => ['nullable', 'boolean'],
            'tindakan_pembaruan_sistem' => ['nullable', 'boolean'],
            'tindakan_peningkatan_perangkat' => ['nullable', 'boolean'],
            'tindakan_lainnya' => ['nullable', 'boolean'],
            'rincian_tindakan_lainnya' => ['nullable', 'string'],
            'kondisi_setelah_preventif' => ['required', 'in:berfungsi_normal,ada_masalah'],
            'rincian_masalah' => ['nullable', 'string'],
            'kesimpulan' => ['nullable', 'string'],
            'aksi' => ['required', 'in:simpan_draf,ajukan_validasi'],
            'hasil' => ['required', 'array'],
        ]);

        $createdTicket = null;

        DB::transaction(function () use ($data, $request, $jadwal, &$createdTicket) {
            $formulir = FormulirPreventif::where('jadwal_preventif_id', $jadwal->jadwal_preventif_id)->firstOrFail();
            $ajukan = $data['aksi'] === 'ajukan_validasi';

            $formulir->update([
                'teknisi_id' => $request->user()->akunPenggunaId(),
                'nama_karyawan' => $data['nama_karyawan'],
                'departemen' => $data['departemen'] ?? null,
                'tanggal_preventif' => $data['tanggal_preventif'],
                'jenis_pc_laptop' => $request->boolean('jenis_pc_laptop'),
                'jenis_cctv_nvr_dvr' => $request->boolean('jenis_cctv_nvr_dvr'),
                'jenis_printer_scanner' => $request->boolean('jenis_printer_scanner'),
                'jenis_software' => $request->boolean('jenis_software'),
                'tindakan_pembersihan_perangkat' => $request->boolean('tindakan_pembersihan_perangkat'),
                'tindakan_pemeriksaan_jaringan' => $request->boolean('tindakan_pemeriksaan_jaringan'),
                'tindakan_pembaruan_sistem' => $request->boolean('tindakan_pembaruan_sistem'),
                'tindakan_peningkatan_perangkat' => $request->boolean('tindakan_peningkatan_perangkat'),
                'tindakan_lainnya' => $request->boolean('tindakan_lainnya'),
                'rincian_tindakan_lainnya' => $data['rincian_tindakan_lainnya'] ?? null,
                'kondisi_setelah_preventif' => $data['kondisi_setelah_preventif'],
                'rincian_masalah' => $data['rincian_masalah'] ?? null,
                'kesimpulan' => $data['kesimpulan'] ?? null,
                'status_formulir' => $ajukan ? 'menunggu_validasi_karyawan' : 'draf',
            ]);

            foreach ($data['hasil'] as $checksheetId => $row) {
                $hasil = HasilChecksheet::updateOrCreate(
                    [
                        'formulir_preventif_id' => $formulir->formulir_preventif_id,
                        'daftar_checksheet_id' => (int) $checksheetId,
                    ],
                    [
                        'kondisi_sebelum' => $row['kondisi_sebelum'] ?? 'baik',
                        'kondisi_sesudah' => $row['kondisi_sesudah'] ?? 'baik',
                        'catatan' => $row['catatan'] ?? null,
                    ]
                );

                foreach (['sebelum', 'sesudah'] as $jenisFoto) {
                    $fileKey = "foto.{$checksheetId}.{$jenisFoto}";
                    if ($request->hasFile($fileKey)) {
                        $file = $request->file($fileKey);
                        $filename = 'pm_' . $formulir->formulir_preventif_id . '_' . $checksheetId . '_' . $jenisFoto . '_' . time() . '.' . $file->getClientOriginalExtension();
                        $destDir = public_path('uploads/pemeriksaan');
                        if (! is_dir($destDir)) {
                            mkdir($destDir, 0775, true);
                        }
                        $file->move($destDir, $filename);

                        FotoPemeriksaan::create([
                            'hasil_checksheet_id' => $hasil->hasil_checksheet_id,
                            'jenis_foto' => $jenisFoto,
                            'lokasi_berkas' => 'uploads/pemeriksaan/' . $filename,
                            'nama_berkas' => $file->getClientOriginalName(),
                            'keterangan' => "Foto {$jenisFoto} item #{$checksheetId}",
                        ]);
                    }
                }
            }

            if ($ajukan) {
                $statusLama = $jadwal->status_jadwal;
                $jadwal->update(['status_jadwal' => 'menunggu_validasi_karyawan']);

                // 1. Validasi Karyawan (tahap pertama — selalu di-reset menunggu saat pengajuan ulang)
                ValidasiPreventif::updateOrCreate(
                    [
                        'formulir_preventif_id' => $formulir->formulir_preventif_id,
                        'jenis_validasi' => 'karyawan',
                    ],
                    [
                        'karyawan_id' => $jadwal->dataPc?->karyawan_penanggung_jawab_id,
                        'nama_validator' => $data['nama_karyawan'] ?: ($jadwal->dataPc?->karyawan?->nama_karyawan ?? 'Karyawan PIC'),
                        'nomor_induk_validator' => $jadwal->dataPc?->karyawan?->nomor_induk_karyawan,
                        'token_qr' => ValidasiPreventif::where('formulir_preventif_id', $formulir->formulir_preventif_id)->where('jenis_validasi', 'karyawan')->value('token_qr')
                            ?: ('QR-VAL-KRY-' . str()->upper(str()->random(8))),
                        'status_validasi' => 'menunggu',
                        'catatan' => null,
                        'divalidasi_pada' => null,
                    ]
                );

                // 2. Validasi Koor IT (tahap kedua — menunggu pengesahan setelah karyawan menyetujui)
                $ketuaIt = AkunPengguna::where('peran', 'ketua_it')->where('status_akun', 'aktif')->first();
                ValidasiPreventif::updateOrCreate(
                    [
                        'formulir_preventif_id' => $formulir->formulir_preventif_id,
                        'jenis_validasi' => 'ketua_it',
                    ],
                    [
                        'validator_id' => $ketuaIt?->akun_pengguna_id,
                        'nama_validator' => $ketuaIt?->nama_lengkap ?? 'Koor IT',
                        'nomor_induk_validator' => 'KETUA-IT',
                        'token_qr' => ValidasiPreventif::where('formulir_preventif_id', $formulir->formulir_preventif_id)->where('jenis_validasi', 'ketua_it')->value('token_qr')
                            ?: ('QR-VAL-KIT-' . str()->upper(str()->random(8))),
                        'status_validasi' => 'menunggu',
                        'catatan' => null,
                        'divalidasi_pada' => null,
                    ]
                );

                // 3. Otomatis buat tiket Data Kerusakan apabila hasil preventif ditemukan "ada_masalah"
                if ($data['kondisi_setelah_preventif'] === 'ada_masalah') {
                    $existingActive = DataKerusakan::where('data_pc_id', $jadwal->data_pc_id)
                        ->where('deskripsi_kerusakan', 'like', "%{$formulir->nomor_dokumen}%")
                        ->whereIn('status_kerusakan', ['dilaporkan', 'dalam_perbaikan', 'menunggu_sparepart'])
                        ->first();

                    if (! $existingActive) {
                        $tglTemuan = Carbon::parse($data['tanggal_preventif']);
                        if ($tglTemuan->isToday()) {
                            $tglTemuan = now();
                        }
                        $ringkasan = trim((string) ($data['rincian_masalah'] ?? ''))
                            ?: trim((string) ($data['kesimpulan'] ?? ''))
                            ?: "Temuan saat preventif {$formulir->nomor_dokumen}";

                        $createdTicket = DataKerusakan::create([
                            'nomor_laporan' => DataKerusakan::generateNomorLaporan($tglTemuan),
                            'data_pc_id' => $jadwal->data_pc_id,
                            'pelapor_karyawan_id' => $jadwal->dataPc?->karyawan_penanggung_jawab_id,
                            'teknisi_id' => $formulir->teknisi_id,
                            'tanggal_lapor' => $tglTemuan,
                            'kategori_kerusakan' => 'hardware',
                            'tingkat_urgensi' => 'sedang',
                            'judul_kerusakan' => 'Temuan Preventif: ' . Str::limit($ringkasan, 120),
                            'deskripsi_kerusakan' => "Ditemukan kendala saat pemeliharaan preventif ({$formulir->nomor_dokumen}):\n{$ringkasan}",
                            'status_kerusakan' => 'dilaporkan',
                            'akibat_keterlambatan_preventif' => $jadwal->tanggal_rencana
                                && Carbon::parse($data['tanggal_preventif'])->gt($jadwal->tanggal_rencana),
                        ]);
                    }
                }

                RiwayatStatusPreventif::create([
                    'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                    'status_sebelumnya' => $statusLama,
                    'status_baru' => 'menunggu_validasi_karyawan',
                    'diubah_oleh' => $request->user()->akunPenggunaId(),
                    'keterangan' => "Checksheet {$formulir->nomor_dokumen} selesai diisi dan diajukan untuk validasi Karyawan & Koor IT.",
                ]);
            }
        });

        NotificationService::clearCache();

        $msg = $data['aksi'] === 'ajukan_validasi'
            ? 'Checksheet berhasil diajukan dan sedang menunggu validasi Karyawan (PIC).'
            : 'Draf checksheet pemeriksaan berhasil disimpan.';

        if ($createdTicket) {
            $msg .= " Tiket kerusakan {$createdTicket->nomor_laporan} otomatis dibuat dari temuan masalah.";
        }

        return redirect()->route('preventive.page', ['page' => 'checklist'])->with('success', $msg);
    }

    public function cetakFormulir(FormulirPreventif $formulir)
    {
        $formulir->load([
            'dataPc.karyawan',
            'teknisi',
            'jadwal',
            'hasilChecksheet.checksheet',
            'hasilChecksheet.foto',
            'validasiKaryawan',
            'validasiKetuaIt',
        ]);

        return view('preventive.cetak', compact('formulir'));
    }

    public function downloadTemplateExcel()
    {
        return ExcelHelper::templatePreventif('template_import_preventif_' . date('Ymd_His') . '.xlsx');
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'berkas' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $file = $request->file('berkas');

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            return back()->withErrors(['berkas' => 'Gagal membaca berkas Excel: ' . $e->getMessage()]);
        }

        if (count($rows) < 2) {
            return back()->withErrors(['berkas' => 'Berkas Excel kosong atau tidak memiliki baris data.']);
        }

        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
        $findCol = function (array $patterns) use ($headers): ?int {
            foreach ($headers as $idx => $h) {
                foreach ($patterns as $p) {
                    if (str_contains($h, $p)) {
                        return $idx;
                    }
                }
            }
            return null;
        };

        $colKodePc = $findCol(['kode pc', 'kode inventaris', 'kode']);
        $colTgl = $findCol(['tanggal pelaksanaan', 'tanggal preventif', 'tanggal']);
        $colPic = $findCol(['nama pic', 'pic pengguna', 'pic', 'karyawan']);
        $colDept = $findCol(['departemen', 'dept']);
        $colKondisi = $findCol(['kondisi akhir', 'kondisi']);
        $colTindakan = $findCol(['ringkasan tindakan', 'tindakan']);
        $colCatatan = $findCol(['kesimpulan', 'catatan']);

        if ($colKodePc === null || $colTgl === null) {
            return back()->withErrors(['berkas' => 'Format kolom Excel tidak sesuai template. Pastikan terdapat kolom "Kode PC" dan "Tanggal Pelaksanaan".']);
        }

        $teknisiId = (method_exists($request->user(), 'akunPenggunaId') ? $request->user()->akunPenggunaId() : null)
            ?? $request->user()?->akun_pengguna_id
            ?? AkunPengguna::where('peran', 'teknisi')->where('status_akun', 'aktif')->value('akun_pengguna_id')
            ?? 1;

        $checksheetItems = DaftarChecksheet::where('status_aktif', true)->get();

        $successCount = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                $lineNum = $i + 1;

                $kodePcRaw = trim((string) ($row[$colKodePc] ?? ''));
                $tglRaw = trim((string) ($row[$colTgl] ?? ''));

                if ($kodePcRaw === '' && $tglRaw === '') {
                    continue;
                }

                if ($kodePcRaw === '') {
                    $errors[] = "Baris {$lineNum}: Kolom Kode PC tidak boleh kosong.";
                    continue;
                }

                $pc = DataPc::where('kode_inventaris', $kodePcRaw)->first();
                if (! $pc) {
                    $errors[] = "Baris {$lineNum}: Perangkat PC dengan kode '{$kodePcRaw}' tidak ditemukan di Data Aset.";
                    continue;
                }

                $timestamp = strtotime($tglRaw);
                if (! $timestamp) {
                    $errors[] = "Baris {$lineNum}: Format tanggal '{$tglRaw}' tidak valid (gunakan format YYYY-MM-DD).";
                    continue;
                }
                $tglPreventif = date('Y-m-d', $timestamp);
                $tahun = (int) date('Y', $timestamp);

                if ($pc->tanggal_beli && $tglPreventif < $pc->tanggal_beli->format('Y-m-d')) {
                    $errors[] = "Baris {$lineNum}: Tanggal preventif ({$tglPreventif}) mendahului tanggal pembelian PC ({$pc->tanggal_beli->format('Y-m-d')}).";
                    continue;
                }

                $namaPic = trim((string) ($colPic !== null ? ($row[$colPic] ?? '') : ''));
                if ($namaPic === '') {
                    $namaPic = $pc->karyawan?->nama_karyawan ?? 'Staf Pengguna';
                }

                $dept = trim((string) ($colDept !== null ? ($row[$colDept] ?? '') : ''));
                if ($dept === '') {
                    $dept = $pc->departemen ?: ($pc->karyawan?->departemen ?? 'Umum');
                }

                $kondisiRaw = strtolower(trim((string) ($colKondisi !== null ? ($row[$colKondisi] ?? '') : '')));
                $kondisi = (str_contains($kondisiRaw, 'masalah') || str_contains($kondisiRaw, 'rusak')) ? 'ada_masalah' : 'berfungsi_normal';

                $tindakan = trim((string) ($colTindakan !== null ? ($row[$colTindakan] ?? '') : ''));
                $catatan = trim((string) ($colCatatan !== null ? ($row[$colCatatan] ?? '') : ''));
                if ($catatan === '') {
                    $catatan = 'Pemeliharaan preventif selesai dilaksanakan.';
                }

                // 1. Buat atau perbarui Jadwal Preventif
                $jadwal = JadwalPreventif::updateOrCreate(
                    [
                        'data_pc_id' => $pc->data_pc_id,
                        'tahun' => $tahun,
                    ],
                    [
                        'tanggal_rencana' => $tglPreventif,
                        'tanggal_realisasi' => $tglPreventif,
                        'teknisi_id' => $teknisiId,
                        'status_jadwal' => 'selesai',
                        'keterangan' => 'Riwayat preventif di-import dari file Excel.',
                    ]
                );

                // 2. Buat atau perbarui Formulir Preventif
                $nomorDokumen = 'FRM-PM/' . $tahun . '/' . str_pad((string) $jadwal->jadwal_preventif_id, 4, '0', STR_PAD_LEFT);
                $isHardware = str_contains(strtolower($tindakan), 'fisik') || str_contains(strtolower($tindakan), 'hardware');
                $isNetwork = str_contains(strtolower($tindakan), 'jaringan');
                $isUpdate = str_contains(strtolower($tindakan), 'sistem') || str_contains(strtolower($tindakan), 'av') || str_contains(strtolower($tindakan), 'update');
                $isUpgrade = str_contains(strtolower($tindakan), 'upgrade');

                $formulir = FormulirPreventif::updateOrCreate(
                    [
                        'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                    ],
                    [
                        'data_pc_id' => $pc->data_pc_id,
                        'teknisi_id' => $teknisiId,
                        'nomor_dokumen' => $nomorDokumen,
                        'nama_karyawan' => $namaPic,
                        'departemen' => $dept,
                        'tanggal_preventif' => $tglPreventif,
                        'jenis_pc_laptop' => true,
                        'tindakan_pembersihan_perangkat' => $isHardware || true,
                        'tindakan_pemeriksaan_jaringan' => $isNetwork || true,
                        'tindakan_pembaruan_sistem' => $isUpdate || true,
                        'tindakan_peningkatan_perangkat' => $isUpgrade,
                        'kondisi_setelah_preventif' => $kondisi,
                        'kesimpulan' => $catatan,
                        'status_formulir' => 'selesai',
                    ]
                );

                // 3. Buat butir HasilChecksheet otomatis
                foreach ($checksheetItems as $ci) {
                    HasilChecksheet::updateOrCreate(
                        [
                            'formulir_preventif_id' => $formulir->formulir_preventif_id,
                            'daftar_checksheet_id' => $ci->daftar_checksheet_id,
                        ],
                        [
                            'kondisi_sebelum' => 'baik',
                            'kondisi_sesudah' => 'baik',
                            'catatan' => 'Sesuai standar pemeliharaan rutin',
                        ]
                    );
                }

                // 4. Catat riwayat status
                RiwayatStatusPreventif::create([
                    'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                    'status_sebelumnya' => 'dalam_pemeriksaan',
                    'status_baru' => 'selesai',
                    'diubah_oleh' => $teknisiId,
                    'keterangan' => "Import data pemeliharaan preventif dari file Excel ({$nomorDokumen}).",
                ]);

                $successCount++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['berkas' => 'Terjadi kesalahan sistem saat memproses baris Excel: ' . $e->getMessage()]);
        }

        $msg = "Berhasil meng-import {$successCount} data riwayat preventif.";
        if (count($errors) > 0) {
            $msg .= ' Beberapa baris dilewati: ' . implode(' | ', array_slice($errors, 0, 5));
        }

        return back()->with('success', $msg);
    }
}

