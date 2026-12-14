<?php

namespace App\Http\Controllers;

use App\Models\AkunPengguna;
use App\Models\DaftarChecksheet;
use App\Models\TemplatePm;
use App\Services\TemplatePmService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TemplatePmController extends Controller
{
    public function index()
    {
        TemplatePmService::ensureDefaultTemplates();

        $templates = TemplatePm::with('teknisiDefault')
            ->withCount(['butirAktif', 'butirChecksheet'])
            ->orderByRaw("CASE WHEN kategori_aset IN ('PC', 'Laptop') THEN 0 ELSE 1 END")
            ->orderBy('template_pm_id')
            ->get()
            ->map(function (TemplatePm $tpl) {
                $tpl->perangkat_aktif_count = TemplatePmService::eligibleAssetsForTemplate($tpl)->count();
                $tpl->perangkat_terjadwal_count = TemplatePmService::countScheduledDevices($tpl);
                return $tpl;
            });

        $teknisiList = AkunPengguna::where('status_akun', 'aktif')
            ->whereIn('peran', ['teknisi', 'ketua_it', 'admin'])
            ->orderBy('nama_lengkap')
            ->get();

        return view('preventive.template-pm', compact('templates', 'teknisiList'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_template' => ['required', 'string', 'max:120'],
            'kategori_aset' => ['required', 'in:PC,Laptop,Printer,Infrastruktur'],
            'interval_bulan' => ['required', 'integer', 'min:1', 'max:24'],
            'tanggal_mulai' => ['required', 'date'],
            'lead_hari' => ['nullable', 'integer', 'min:0', 'max:60'],
            'teknisi_default_id' => ['nullable', 'exists:akun_pengguna,akun_pengguna_id'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $isSupported = in_array($data['kategori_aset'], TemplatePm::SUPPORTED_CATEGORIES, true);
        $aktif = $isSupported && $request->boolean('aktif');

        $template = TemplatePm::create([
            'nama_template' => $data['nama_template'],
            'kategori_aset' => $data['kategori_aset'],
            'interval_bulan' => (int) $data['interval_bulan'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'lead_hari' => (int) ($data['lead_hari'] ?? 7),
            'teknisi_default_id' => $data['teknisi_default_id'] ?? null,
            'aktif' => $aktif,
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        $msg = "Template PM '{$template->nama_template}' berhasil dibuat.";
        if ($request->boolean('aktif') && ! $isSupported) {
            $msg .= " Status diset Nonaktif karena fokus modul aset saat ini masih pada kategori PC dan Laptop.";
        } elseif ($aktif) {
            $sync = TemplatePmService::syncSchedules($template, $request->user()->akunPenggunaId(), false);
            if ($sync['created'] > 0) {
                $msg .= " {$sync['created']} jadwal otomatis diterbitkan.";
            }
        }

        return redirect()->route('template-pm.edit', $template)->with('success', $msg);
    }

    public function edit(TemplatePm $template)
    {
        $template->load(['teknisiDefault']);
        $items = DaftarChecksheet::where('template_pm_id', $template->template_pm_id)
            ->withCount('hasil')
            ->orderBy('kategori')
            ->orderBy('urutan')
            ->orderBy('daftar_checksheet_id')
            ->get();

        $teknisiList = AkunPengguna::where('status_akun', 'aktif')
            ->whereIn('peran', ['teknisi', 'ketua_it', 'admin'])
            ->orderBy('nama_lengkap')
            ->get();

        $perangkatAktifCount = TemplatePmService::eligibleAssetsForTemplate($template)->count();
        $perangkatTerjadwalCount = TemplatePmService::countScheduledDevices($template);

        return view('preventive.template-pm-edit', compact(
            'template',
            'items',
            'teknisiList',
            'perangkatAktifCount',
            'perangkatTerjadwalCount'
        ));
    }

    public function update(Request $request, TemplatePm $template)
    {
        $data = $request->validate([
            'nama_template' => ['required', 'string', 'max:120'],
            'kategori_aset' => ['required', 'in:PC,Laptop,Printer,Infrastruktur'],
            'interval_bulan' => ['required', 'integer', 'min:1', 'max:24'],
            'tanggal_mulai' => ['required', 'date'],
            'lead_hari' => ['nullable', 'integer', 'min:0', 'max:60'],
            'teknisi_default_id' => ['nullable', 'exists:akun_pengguna,akun_pengguna_id'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $isSupported = in_array($data['kategori_aset'], TemplatePm::SUPPORTED_CATEGORIES, true);
        $wasActive = $template->aktif;
        $nextActive = $isSupported && $request->boolean('aktif');

        $template->update([
            'nama_template' => $data['nama_template'],
            'kategori_aset' => $data['kategori_aset'],
            'interval_bulan' => (int) $data['interval_bulan'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'lead_hari' => (int) ($data['lead_hari'] ?? 7),
            'teknisi_default_id' => $data['teknisi_default_id'] ?? null,
            'aktif' => $nextActive,
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        if ($request->boolean('aktif') && ! $isSupported) {
            return back()->with('warning', "Template disimpan, namun tetap Nonaktif karena fokus modul aset saat ini khusus PC dan Laptop.");
        }

        $msg = "Perubahan template '{$template->nama_template}' berhasil disimpan.";
        if ($nextActive && ! $wasActive) {
            $sync = TemplatePmService::syncSchedules($template, $request->user()->akunPenggunaId(), false);
            $msg .= " Template diaktifkan: {$sync['created']} jadwal baru dibuat.";
        }

        return back()->with('success', $msg);
    }

    public function toggle(Request $request, TemplatePm $template)
    {
        if (! $template->aktif && ! $template->isSupportedCategory()) {
            return back()->with('warning', "Template '{$template->nama_template}' ({$template->kategori_aset}) belum dapat diaktifkan. Fokus operasional saat ini khusus kategori PC dan Laptop.");
        }

        $next = ! $template->aktif;
        $template->update(['aktif' => $next]);

        if ($next) {
            $sync = TemplatePmService::syncSchedules($template, $request->user()->akunPenggunaId(), false);
            return back()->with('success', "Template '{$template->nama_template}' diaktifkan ({$sync['created']} jadwal baru diterbitkan, {$sync['skipped']} sudah terjadwal).");
        }

        return back()->with('info', "Template '{$template->nama_template}' dinonaktifkan. Template nonaktif tidak membuat jadwal baru.");
    }

    public function distributeWeekly(Request $request, TemplatePm $template)
    {
        if (! $template->isSupportedCategory()) {
            return back()->with('warning', "Penyebaran jadwal saat ini hanya mendukung kategori PC dan Laptop.");
        }

        if (! $template->aktif) {
            return back()->with('warning', "Aktifkan template '{$template->nama_template}' terlebih dahulu sebelum membagi jadwal per minggu.");
        }

        $sync = TemplatePmService::syncSchedules($template, $request->user()->akunPenggunaId(), true);

        return back()->with(
            'success',
            "Distribusi mingguan '{$template->nama_template}' selesai: {$sync['created']} jadwal baru dibuat, {$sync['updated']} jadwal disesuaikan per minggu, {$sync['skipped']} sudah berjalan/selesai."
        );
    }

    public function destroy(TemplatePm $template)
    {
        if ($template->jadwal()->exists()) {
            return back()->withErrors(['template' => "Template '{$template->nama_template}' tidak dapat dihapus karena sudah terhubung ke riwayat jadwal preventif."]);
        }

        $usedInHasil = DaftarChecksheet::where('template_pm_id', $template->template_pm_id)
            ->whereHas('hasil')
            ->exists();

        if ($usedInHasil) {
            return back()->withErrors(['template' => "Template '{$template->nama_template}' memiliki butir checksheet yang sudah dipakai di Berita Acara. Nonaktifkan saja alih-alih menghapus."]);
        }

        DB::transaction(function () use ($template) {
            DaftarChecksheet::where('template_pm_id', $template->template_pm_id)->delete();
            $template->delete();
        });

        return redirect()->route('template-pm.index')->with('success', "Template '{$template->nama_template}' berhasil dihapus.");
    }

    public function storeItem(Request $request, TemplatePm $template)
    {
        $data = $request->validate([
            'kategori' => ['required', 'in:perangkat_keras,perangkat_lunak'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:999'],
            'kriteria_pengecekan' => ['required', 'string', 'max:500'],
            'standar' => ['required', 'string', 'max:500'],
            'wajib_diisi' => ['nullable', 'boolean'],
        ]);

        $urutan = $data['urutan'] ?? ((int) DaftarChecksheet::where('template_pm_id', $template->template_pm_id)
            ->where('kategori', $data['kategori'])
            ->max('urutan') + 1);

        DaftarChecksheet::create([
            'versi_checksheet_id' => $template->versi_checksheet_id,
            'template_pm_id' => $template->template_pm_id,
            'kategori' => $data['kategori'],
            'urutan' => max(1, (int) $urutan),
            'kriteria_pengecekan' => $data['kriteria_pengecekan'],
            'standar' => $data['standar'],
            'wajib_diisi' => $request->has('wajib_diisi') ? $request->boolean('wajib_diisi') : true,
            'status_aktif' => true,
        ]);

        return back()->with('success', 'Butir checksheet baru berhasil ditambahkan ke template.');
    }

    public function updateItem(Request $request, TemplatePm $template, DaftarChecksheet $item)
    {
        abort_unless((int) $item->template_pm_id === (int) $template->template_pm_id, 404);

        $data = $request->validate([
            'kategori' => ['required', 'in:perangkat_keras,perangkat_lunak'],
            'urutan' => ['required', 'integer', 'min:1', 'max:999'],
            'kriteria_pengecekan' => ['required', 'string', 'max:500'],
            'standar' => ['required', 'string', 'max:500'],
            'wajib_diisi' => ['nullable', 'boolean'],
            'status_aktif' => ['nullable', 'boolean'],
        ]);

        $item->update([
            'kategori' => $data['kategori'],
            'urutan' => (int) $data['urutan'],
            'kriteria_pengecekan' => $data['kriteria_pengecekan'],
            'standar' => $data['standar'],
            'wajib_diisi' => $request->boolean('wajib_diisi'),
            'status_aktif' => $request->boolean('status_aktif'),
        ]);

        return back()->with('success', 'Butir checksheet berhasil diperbarui.');
    }

    public function toggleItem(TemplatePm $template, DaftarChecksheet $item)
    {
        abort_unless((int) $item->template_pm_id === (int) $template->template_pm_id, 404);

        $item->update(['status_aktif' => ! $item->status_aktif]);

        return back()->with('success', 'Status butir checksheet diperbarui.');
    }

    public function destroyItem(TemplatePm $template, DaftarChecksheet $item)
    {
        abort_unless((int) $item->template_pm_id === (int) $template->template_pm_id, 404);

        if ($item->hasil()->exists()) {
            $item->update(['status_aktif' => false]);
            return back()->with('warning', 'Butir ini sudah dipakai di formulir preventif lama, sehingga dinonaktifkan otomatis agar histori pemeriksaan tetap aman.');
        }

        $item->delete();

        return back()->with('success', 'Butir checksheet berhasil dihapus.');
    }
}
