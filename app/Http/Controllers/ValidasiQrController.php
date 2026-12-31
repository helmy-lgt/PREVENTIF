<?php

namespace App\Http\Controllers;

use App\Models\DataPc;
use App\Models\KonfirmasiKaryawan;
use App\Models\RiwayatPemindaianQr;
use App\Models\RiwayatStatusPreventif;
use App\Models\ValidasiPreventif;
use App\Support\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ValidasiQrController extends Controller
{
    public function validasiKaryawan(Request $request)
    {
        $validations = ValidasiPreventif::with(['formulir.dataPc.karyawan', 'formulir.teknisi', 'formulir.jadwal', 'riwayatPemindaian'])
            ->where('jenis_validasi', 'karyawan')
            ->when($request->status_validasi, fn ($q, $s) => $q->where('status_validasi', $s))
            ->when($request->q, function ($q, $v) {
                $q->where(function ($sub) use ($v) {
                    $sub->where('token_qr', 'like', "%{$v}%")
                        ->orWhere('nama_validator', 'like', "%{$v}%")
                        ->orWhereHas('formulir', fn ($f) => $f->where('nomor_dokumen', 'like', "%{$v}%"))
                        ->orWhereHas('formulir.dataPc', fn ($pc) => $pc->where('kode_inventaris', 'like', "%{$v}%")->orWhere('nama_pc', 'like', "%{$v}%"));
                });
            })
            ->latest('validasi_preventif_id')
            ->paginate(10)
            ->withQueryString();

        return view('validasi.karyawan', compact('validations'));
    }

    public function prosesValidasiKaryawan(Request $request, ValidasiPreventif $validasi)
    {
        abort_unless($validasi->jenis_validasi === 'karyawan', 404);
        // Rute publik dan ID di URL mudah ditebak: hanya pemegang token QR yang boleh.
        abort_unless(hash_equals($validasi->token_qr, (string) $request->input('token_qr')), 403, 'Token QR tidak valid.');

        $formulir = $validasi->formulir;
        $jadwal = $formulir?->jadwal;
        if ($formulir?->status_formulir === 'selesai' || $jadwal?->status_jadwal === 'selesai') {
            return back()->withErrors(['token_qr' => 'Siklus preventive maintenance ini sudah disahkan dan berstatus selesai.']);
        }

        if ($validasi->status_validasi === 'disetujui') {
            RiwayatPemindaianQr::create([
                'validasi_preventif_id' => $validasi->validasi_preventif_id,
                'jenis_pemindaian' => 'validasi_karyawan',
                'nama_pemindai' => $request->input('nama_validator', $validasi->nama_validator),
                'nomor_induk_pemindai' => $request->input('nomor_induk_validator', $validasi->nomor_induk_validator),
                'alamat_ip' => $request->ip(),
                'perangkat_pemindai' => substr((string) $request->userAgent(), 0, 255),
                'hasil_pemindaian' => 'token_sudah_digunakan',
                'dipindai_pada' => now(),
            ]);

            return back()->withErrors(['token_qr' => 'Token QR Validasi Karyawan ini sudah pernah digunakan (Disetujui).']);
        }

        $data = $request->validate([
            'status_validasi' => ['required', 'in:disetujui,ditolak'],
            'nama_validator' => ['required', 'string', 'max:150'],
            'nomor_induk_validator' => ['nullable', 'string', 'max:50'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($validasi, $data, $request) {
            $formulir = $validasi->formulir;
            $jadwal = $formulir->jadwal;
            $statusLama = $jadwal->status_jadwal;

            $validasi->update([
                'nama_validator' => $data['nama_validator'],
                'nomor_induk_validator' => ($data['nomor_induk_validator'] ?? null) ?: $validasi->nomor_induk_validator,
                'status_validasi' => $data['status_validasi'],
                'catatan' => $data['catatan'] ?? null,
                'divalidasi_pada' => now(),
            ]);

            RiwayatPemindaianQr::create([
                'validasi_preventif_id' => $validasi->validasi_preventif_id,
                'jenis_pemindaian' => 'validasi_karyawan',
                'nama_pemindai' => $data['nama_validator'],
                'nomor_induk_pemindai' => ($data['nomor_induk_validator'] ?? null) ?: $validasi->nomor_induk_validator,
                'alamat_ip' => $request->ip(),
                'perangkat_pemindai' => substr((string) $request->userAgent(), 0, 255),
                'hasil_pemindaian' => 'berhasil',
                'dipindai_pada' => now(),
            ]);

            if ($data['status_validasi'] === 'disetujui') {
                $formulir->update(['status_formulir' => 'menunggu_validasi_ketua_it']);
                $jadwal->update(['status_jadwal' => 'menunggu_validasi_ketua_it']);
                $statusBaru = 'menunggu_validasi_ketua_it';
                $ket = "Karyawan ({$data['nama_validator']}) menyetujui hasil pemeriksaan via QR ({$validasi->token_qr}).";
            } else {
                $formulir->update(['status_formulir' => 'perlu_pemeriksaan_ulang']);
                $jadwal->update(['status_jadwal' => 'dalam_pemeriksaan']);
                $statusBaru = 'dalam_pemeriksaan';
                $ket = "Karyawan ({$data['nama_validator']}) menolak hasil pemeriksaan: " . ($data['catatan'] ?? 'Perlu pemeriksaan ulang.');
            }

            RiwayatStatusPreventif::create([
                'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                'status_sebelumnya' => $statusLama,
                'status_baru' => $statusBaru,
                'diubah_oleh' => $request->user()?->akunPenggunaId() ?? $formulir->teknisi_id,
                'keterangan' => $ket,
            ]);
        });

        NotificationService::clearCache();

        return back()->with('success', 'Validasi QR Karyawan berhasil diproses dan tercatat di Riwayat Pemindaian QR.');
    }

    public function validasiKetua(Request $request)
    {
        $validations = ValidasiPreventif::with([
            'formulir.dataPc.karyawan',
            'formulir.teknisi',
            'formulir.jadwal',
            'formulir.validasiKaryawan',
            'riwayatPemindaian',
        ])
            ->where('jenis_validasi', 'ketua_it')
            ->when($request->status_validasi, fn ($q, $s) => $q->where('status_validasi', $s))
            ->when($request->q, function ($q, $v) {
                $q->where(function ($sub) use ($v) {
                    $sub->where('token_qr', 'like', "%{$v}%")
                        ->orWhereHas('formulir', fn ($f) => $f->where('nomor_dokumen', 'like', "%{$v}%"))
                        ->orWhereHas('formulir.dataPc', fn ($pc) => $pc->where('kode_inventaris', 'like', "%{$v}%")->orWhere('nama_pc', 'like', "%{$v}%"));
                });
            })
            ->latest('validasi_preventif_id')
            ->paginate(10)
            ->withQueryString();

        return view('validasi.ketua', compact('validations'));
    }

    public function prosesValidasiKetua(Request $request, ValidasiPreventif $validasi)
    {
        abort_unless($validasi->jenis_validasi === 'ketua_it', 404);

        if ($request->user() && ! $request->user()->canAccess('validasi.ketua')) {
            return back()->withErrors(['role' => 'Akun Anda tidak memiliki hak akses untuk melakukan Validasi Koor IT.']);
        }

        $validasi->unsetRelation('formulir');
        $formulirFresh = \App\Models\FormulirPreventif::with('validasiKaryawan')
            ->find($validasi->formulir_preventif_id);
        $validasiKaryawan = $formulirFresh?->validasiKaryawan;
        if ($validasiKaryawan && $validasiKaryawan->status_validasi !== 'disetujui') {
            return back()->withErrors([
                'validasi_karyawan' => 'Validasi Karyawan (PIC) harus disetujui terlebih dahulu sebelum pengesahan Koor IT.',
            ]);
        }

        if ($validasi->status_validasi === 'disetujui') {
            RiwayatPemindaianQr::create([
                'validasi_preventif_id' => $validasi->validasi_preventif_id,
                'jenis_pemindaian' => 'validasi_ketua_it',
                'nama_pemindai' => $request->user()?->name ?? $validasi->nama_validator,
                'nomor_induk_pemindai' => 'KETUA-IT',
                'alamat_ip' => $request->ip(),
                'perangkat_pemindai' => substr((string) $request->userAgent(), 0, 255),
                'hasil_pemindaian' => 'token_sudah_digunakan',
                'dipindai_pada' => now(),
            ]);

            return back()->withErrors(['token_qr' => 'Token QR Validasi Ketua IT ini sudah disahkan sebelumnya.']);
        }

        $data = $request->validate([
            'status_validasi' => ['required', 'in:disetujui,ditolak'],
            'nama_validator' => ['nullable', 'string', 'max:150'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($validasi, $data, $request) {
            $formulir = $validasi->formulir;
            $jadwal = $formulir->jadwal;
            $statusLama = $jadwal->status_jadwal;
            $namaValidator = ($data['nama_validator'] ?? null) ?: ($request->user()?->name ?? $validasi->nama_validator);
            $validatorId = $request->user()?->akunPenggunaId() ?? $validasi->validator_id;

            $validasi->update([
                'validator_id' => $validatorId,
                'nama_validator' => $namaValidator,
                'status_validasi' => $data['status_validasi'],
                'catatan' => $data['catatan'] ?? null,
                'divalidasi_pada' => now(),
            ]);

            RiwayatPemindaianQr::create([
                'validasi_preventif_id' => $validasi->validasi_preventif_id,
                'jenis_pemindaian' => 'validasi_ketua_it',
                'nama_pemindai' => $namaValidator,
                'nomor_induk_pemindai' => 'KETUA-IT',
                'alamat_ip' => $request->ip(),
                'perangkat_pemindai' => substr((string) $request->userAgent(), 0, 255),
                'hasil_pemindaian' => 'berhasil',
                'dipindai_pada' => now(),
            ]);

            if ($data['status_validasi'] === 'disetujui') {
                $formulir->update(['status_formulir' => 'selesai']);
                $jadwal->update([
                    'status_jadwal' => 'selesai',
                    'tanggal_realisasi' => $formulir->tanggal_preventif ?: today(),
                ]);
                $statusBaru = 'selesai';
                $ket = "Koor IT ({$namaValidator}) mengesahkan hasil preventive maintenance ({$validasi->token_qr}).";
            } else {
                $formulir->update(['status_formulir' => 'perlu_pemeriksaan_ulang']);
                $jadwal->update(['status_jadwal' => 'ditolak']);
                $statusBaru = 'ditolak';
                $ket = "Koor IT ({$namaValidator}) menolak hasil pemeriksaan: " . ($data['catatan'] ?? 'Perlu revisi teknisi.');
            }

            RiwayatStatusPreventif::create([
                'jadwal_preventif_id' => $jadwal->jadwal_preventif_id,
                'status_sebelumnya' => $statusLama,
                'status_baru' => $statusBaru,
                'diubah_oleh' => $validatorId,
                'keterangan' => $ket,
            ]);
        });

        NotificationService::clearCache();

        return back()->with('success', 'Validasi Koor IT berhasil disimpan. Siklus preventive maintenance telah diperbarui.');
    }

    public function riwayatQr(Request $request)
    {
        $logs = RiwayatPemindaianQr::with(['validasi.formulir.dataPc'])
            ->when($request->jenis_pemindaian, fn ($q, $j) => $q->where('jenis_pemindaian', $j))
            ->when($request->hasil_pemindaian, fn ($q, $h) => $q->where('hasil_pemindaian', $h))
            ->when($request->q, function ($q, $v) {
                $q->where(function ($sub) use ($v) {
                    $sub->where('nama_pemindai', 'like', "%{$v}%")
                        ->orWhere('nomor_induk_pemindai', 'like', "%{$v}%")
                        ->orWhere('alamat_ip', 'like', "%{$v}%")
                        ->orWhereHas('validasi', fn ($val) => $val->where('token_qr', 'like', "%{$v}%"));
                });
            })
            ->latest('dipindai_pada')
            ->paginate(12)
            ->withQueryString();

        return view('validasi.riwayat-qr', compact('logs'));
    }

    public function pindaiToken(Request $request)
    {
        $data = $request->validate([
            'token_qr' => ['required', 'string', 'max:100'],
        ]);

        return redirect()->route('qr.verifikasi', ['token' => trim($data['token_qr'])]);
    }

    public function verifikasiToken(string $token)
    {
        $validasi = ValidasiPreventif::with([
            'formulir.dataPc.karyawan',
            'formulir.teknisi',
            'formulir.jadwal',
            'formulir.hasilChecksheet.checksheet',
            'formulir.validasiKaryawan',
            'formulir.validasiKetuaIt',
        ])->where('token_qr', $token)->first();

        if ($validasi) {
            return view('validasi.verifikasi-qr', [
                'tipe' => 'validasi',
                'token' => $token,
                'validasi' => $validasi,
            ]);
        }

        $konfirmasi = KonfirmasiKaryawan::with(['jadwal.dataPc.karyawan', 'jadwal.teknisi', 'karyawan'])
            ->where('token_qr', $token)
            ->first();

        if ($konfirmasi) {
            $karyawanList = \App\Models\DataKaryawan::where('status_karyawan', 'aktif')->orderBy('nama_karyawan')->get();
            return view('validasi.verifikasi-qr', [
                'tipe' => 'konfirmasi',
                'token' => $token,
                'konfirmasi' => $konfirmasi,
                'karyawanList' => $karyawanList,
            ]);
        }

        $pc = DataPc::with(['karyawan', 'jadwalPreventif.teknisi', 'jadwalPreventif.formulir'])
            ->where('token_qr', $token)
            ->first();

        if ($pc) {
            return view('validasi.verifikasi-qr', [
                'tipe' => 'pc',
                'token' => $token,
                'pc' => $pc,
            ]);
        }

        return redirect()->route('validation.page', ['page' => 'pemindaian-qr'])
            ->withErrors(['token_qr' => "Token QR '{$token}' tidak ditemukan di dalam sistem SIMAIT."]);
    }
}
