<?php

namespace App\Http\Controllers;

use App\Models\AkunPengguna;
use App\Models\DaftarChecksheet;
use App\Models\DataKaryawan;
use App\Models\User;
use App\Models\VersiChecksheet;
use App\Support\RolePermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PengaturanController extends Controller
{
    public function index()
    {
        $akunList = AkunPengguna::with('karyawan')
            ->orderByRaw("CASE WHEN peran = 'administrator' THEN 0 WHEN peran = 'ketua_it' THEN 1 ELSE 2 END")
            ->orderBy('nama_lengkap')
            ->get();

        $karyawanList = DataKaryawan::where('status_karyawan', 'aktif')
            ->orderBy('departemen')
            ->orderBy('nama_karyawan')
            ->get();

        $versiList = VersiChecksheet::withCount('daftarChecksheet')->orderByDesc('versi_checksheet_id')->get();
        $checksheets = DaftarChecksheet::with('versi')->orderBy('kategori')->orderBy('urutan')->get();

        $roleDefinitions = RolePermissionService::definitions();
        $roleMatrix = RolePermissionService::matrix();
        $canEditKoorItPerms = auth()->user()?->isAdministrator() ?? false;

        return view('pengaturan.index', compact(
            'akunList',
            'karyawanList',
            'versiList',
            'checksheets',
            'roleDefinitions',
            'roleMatrix',
            'canEditKoorItPerms'
        ));
    }

    public function storeAkun(Request $request)
    {
        $rawPeran = strtolower(trim((string) $request->input('peran')));

        if (in_array($rawPeran, ['administrator', 'admin'], true)) {
            return back()->withErrors([
                'peran' => 'Akun Administrator sistem sudah tersedia permanen. Pilih peran Koor IT atau Teknisi IT.',
            ])->withInput();
        }

        $normalizedPeran = RolePermissionService::normalizeRole($rawPeran);
        if (! in_array($normalizedPeran, ['ketua_it', 'teknisi'], true)) {
            $normalizedPeran = 'teknisi';
        }

        $data = $request->validate([
            'data_karyawan_id' => ['required', 'exists:data_karyawan,data_karyawan_id'],
            'nama_pengguna' => ['required', 'string', 'max:100', 'unique:akun_pengguna,nama_pengguna', 'unique:users,username'],
            'kata_sandi' => ['required', 'string', 'min:5'],
            'status_akun' => ['required', 'in:aktif,tidak_aktif'],
        ]);

        if (strtolower(trim($data['nama_pengguna'])) === 'admin') {
            return back()->withErrors([
                'nama_pengguna' => 'Username admin sudah dicadangkan untuk akun Administrator sistem.',
            ])->withInput();
        }

        $karyawan = DataKaryawan::findOrFail($data['data_karyawan_id']);
        $namaLengkap = $karyawan->nama_karyawan;
        $surel = $karyawan->surel ?: ($data['nama_pengguna'] . '@mwt.co.id');
        $userRole = RolePermissionService::toUserTableRole($normalizedPeran);
        $hashed = Hash::make($data['kata_sandi']);

        $akun = DB::transaction(function () use ($karyawan, $namaLengkap, $data, $surel, $hashed, $normalizedPeran, $userRole) {
            $created = AkunPengguna::create([
                'data_karyawan_id' => $karyawan->data_karyawan_id,
                'nama_lengkap' => $namaLengkap,
                'nama_pengguna' => trim($data['nama_pengguna']),
                'surel' => $surel,
                'kata_sandi' => $hashed,
                'peran' => $normalizedPeran,
                'status_akun' => $data['status_akun'],
            ]);

            User::updateOrCreate(
                ['username' => $created->nama_pengguna],
                [
                    'name' => $created->nama_lengkap,
                    'email' => $created->surel,
                    'password' => $hashed,
                    'role' => $userRole,
                ]
            );

            return $created;
        });

        $labelPeran = $akun->peranLabel();

        return back()->with('success', "Akun {$labelPeran} untuk {$akun->nama_lengkap} (@{$akun->nama_pengguna}) berhasil dibuat.");
    }

    public function toggleAkun(AkunPengguna $akun)
    {
        if ($akun->isProtectedAdmin()) {
            return back()->with('error', "Akun Administrator sistem (@{$akun->nama_pengguna}) dilindungi secara permanen dan tidak dapat dinonaktifkan.");
        }

        if (auth()->check() && auth()->user()->username === $akun->nama_pengguna) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang aktif digunakan.');
        }

        $baru = $akun->status_akun === 'aktif' ? 'tidak_aktif' : 'aktif';
        $akun->update(['status_akun' => $baru]);

        return back()->with('success', "Status akun {$akun->nama_lengkap} diubah menjadi " . ($baru === 'aktif' ? 'Aktif' : 'Tidak Aktif') . '.');
    }

    public function updateAkun(Request $request, AkunPengguna $akun)
    {
        if ($akun->isProtectedAdmin()) {
            if (! $request->user()?->isAdministrator()) {
                return back()->with('error', 'Hanya Administrator sendiri yang dapat memperbarui akun Administrator sistem.');
            }

            $data = $request->validate([
                'nama_lengkap' => ['required', 'string', 'max:150'],
                'surel' => ['nullable', 'email', 'max:150'],
                'kata_sandi' => ['nullable', 'string', 'min:5'],
            ]);

            $namaLengkap = trim($data['nama_lengkap']);
            $surel = ($data['surel'] ?? null) ?: ($akun->surel ?: ($akun->nama_pengguna . '@simait.local'));

            $updateData = [
                'nama_lengkap' => $namaLengkap,
                'surel' => $surel,
                'peran' => 'administrator',
                'data_karyawan_id' => null,
                'status_akun' => 'aktif',
            ];

            $userUpdate = [
                'name' => $namaLengkap,
                'email' => $surel,
                'role' => 'administrator',
            ];

            if (! empty($data['kata_sandi'])) {
                $hashed = Hash::make($data['kata_sandi']);
                $updateData['kata_sandi'] = $hashed;
                $userUpdate['password'] = $hashed;
            }

            DB::transaction(function () use ($akun, $updateData, $userUpdate) {
                $akun->update($updateData);
                User::where('username', $akun->nama_pengguna)->update($userUpdate);
            });

            return back()->with('success', "Profil Administrator ({$namaLengkap}) berhasil diperbarui.");
        }

        $rawPeran = strtolower(trim((string) $request->input('peran')));
        if (in_array($rawPeran, ['administrator', 'admin'], true)) {
            return back()->withErrors([
                'peran' => 'Peran pengguna operasional hanya dapat diatur sebagai Koor IT atau Teknisi IT.',
            ]);
        }

        $normalizedPeran = RolePermissionService::normalizeRole($rawPeran);
        if (! in_array($normalizedPeran, ['ketua_it', 'teknisi'], true)) {
            $normalizedPeran = 'teknisi';
        }

        $data = $request->validate([
            'data_karyawan_id' => ['required', 'exists:data_karyawan,data_karyawan_id'],
            'kata_sandi' => ['nullable', 'string', 'min:5'],
            'status_akun' => ['required', 'in:aktif,tidak_aktif'],
        ]);

        if (auth()->check() && auth()->user()->username === $akun->nama_pengguna && $data['status_akun'] !== 'aktif') {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang aktif digunakan.');
        }

        $karyawan = DataKaryawan::findOrFail($data['data_karyawan_id']);
        $namaLengkap = $karyawan->nama_karyawan;
        $surel = $karyawan->surel ?: ($akun->nama_pengguna . '@mwt.co.id');
        $userRole = RolePermissionService::toUserTableRole($normalizedPeran);

        $updateData = [
            'nama_lengkap' => $namaLengkap,
            'surel' => $surel,
            'peran' => $normalizedPeran,
            'data_karyawan_id' => $karyawan->data_karyawan_id,
            'status_akun' => $data['status_akun'],
        ];

        $userUpdate = [
            'name' => $namaLengkap,
            'email' => $surel,
            'role' => $userRole,
        ];

        if (! empty($data['kata_sandi'])) {
            $hashed = Hash::make($data['kata_sandi']);
            $updateData['kata_sandi'] = $hashed;
            $userUpdate['password'] = $hashed;
        }

        DB::transaction(function () use ($akun, $updateData, $userUpdate) {
            $akun->update($updateData);
            User::where('username', $akun->nama_pengguna)->update($userUpdate);
        });

        return back()->with('success', "Akun {$namaLengkap} (@{$akun->nama_pengguna}) berhasil diperbarui.");
    }

    public function destroyAkun(AkunPengguna $akun)
    {
        // 0. Perlindungan permanen mutlak untuk Administrator sistem (@admin / peran administrator)
        if ($akun->isProtectedAdmin()) {
            return back()->with('error', "Akun Administrator sistem (@{$akun->nama_pengguna}) dilindungi secara permanen dan tidak dapat dihapus.");
        }

        // 1. Cegah menghapus akun yang sedang aktif digunakan untuk login
        if (auth()->check() && auth()->user()->username === $akun->nama_pengguna) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif digunakan.');
        }

        // 2. Cek apakah ada riwayat jadwal preventif atau formulir yang terhubung
        $jadwalCount = $akun->jadwalPreventif()->count();
        $formulirCount = $akun->formulirPreventif()->count();
        $riwayatCount = DB::table('riwayat_penjadwalan')->where('diproses_oleh', $akun->akun_pengguna_id)->count();

        if ($jadwalCount > 0 || $formulirCount > 0 || $riwayatCount > 0) {
            return back()->with('error', "Akun '{$akun->nama_lengkap}' (@{$akun->nama_pengguna}) tidak dapat dihapus permanen karena masih tercatat dalam riwayat jadwal atau formulir preventif. Anda dapat menonaktifkan status akun menggunakan tombol daya (Power).");
        }

        $nama = $akun->nama_lengkap;
        $username = $akun->nama_pengguna;

        DB::transaction(function () use ($akun) {
            User::where('username', $akun->nama_pengguna)->delete();
            $akun->delete();
        });

        return back()->with('success', "Akun pengguna {$nama} (@{$username}) berhasil dihapus secara permanen dari sistem.");
    }

    public function updatePermissions(Request $request)
    {
        $isAdmin = (bool) $request->user()?->isAdministrator();

        if ($request->input('action') === 'reset') {
            RolePermissionService::resetToDefault($isAdmin);

            return back()->with('success', $isAdmin
                ? 'Matriks hak akses Koor IT dan Teknisi IT berhasil dikembalikan ke setelan standar.'
                : 'Matriks hak akses Teknisi IT berhasil dikembalikan ke setelan standar.');
        }

        $submitted = (array) $request->input('permissions', []);
        RolePermissionService::updateMatrix($submitted, $isAdmin);

        return back()->with('success', $isAdmin
            ? 'Pengaturan hak akses Koor IT dan Teknisi IT berhasil disimpan.'
            : 'Pengaturan hak akses Teknisi IT berhasil disimpan.');
    }

    public function storeKaryawan(Request $request)
    {
        $data = $request->validate([
            'nomor_induk_karyawan' => ['required', 'string', 'max:50', 'unique:data_karyawan,nomor_induk_karyawan'],
            'nama_karyawan' => ['required', 'string', 'max:150'],
            'departemen' => ['required', 'string', 'max:150'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'lokasi_kerja' => ['nullable', 'string', 'max:150'],
            'nomor_telepon' => ['nullable', 'string', 'max:50'],
            'surel' => ['nullable', 'email', 'max:150'],
        ]);

        DataKaryawan::create(array_merge($data, ['status_karyawan' => 'aktif']));

        return back()->with('success', 'Data karyawan penanggung jawab PC berhasil ditambahkan.');
    }

    public function storeChecksheet(Request $request)
    {
        $data = $request->validate([
            'kategori' => ['required', 'in:perangkat_keras,perangkat_lunak'],
            'kriteria_pengecekan' => ['required', 'string', 'max:300'],
            'standar' => ['required', 'string', 'max:200'],
            'wajib_diisi' => ['nullable', 'boolean'],
        ]);

        $versi = VersiChecksheet::where('status_aktif', true)->latest('versi_checksheet_id')->first();
        $defaultTpl = \App\Models\TemplatePm::where('kategori_aset', 'PC')->orderBy('template_pm_id')->first();
        $maxUrutan = (int) DaftarChecksheet::where('template_pm_id', $defaultTpl?->template_pm_id)
            ->where('kategori', $data['kategori'])
            ->max('urutan');

        DaftarChecksheet::create([
            'versi_checksheet_id' => $versi?->versi_checksheet_id,
            'template_pm_id' => $defaultTpl?->template_pm_id,
            'kategori' => $data['kategori'],
            'urutan' => $maxUrutan + 1,
            'kriteria_pengecekan' => $data['kriteria_pengecekan'],
            'standar' => $data['standar'],
            'wajib_diisi' => $request->boolean('wajib_diisi', true),
            'status_aktif' => true,
        ]);

        return back()->with('success', 'Item kriteria checksheet baru berhasil ditambahkan.');
    }
}
