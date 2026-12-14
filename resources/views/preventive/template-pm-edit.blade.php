@extends('layouts.app')

@section('content')
@php
    $isSupported = $template->isSupportedCategory();
@endphp

<x-page-header
    :title="'Ubah Template: ' . $template->nama_template"
    :subtitle="'Kelola pengaturan interval dan daftar butir checksheet khusus untuk kategori ' . $template->kategori_aset"
    :crumbs="['Master', ['Template PM', route('template-pm.index')], $template->nama_template]">
    <x-slot:actions>
        <a class="btn btn-outline" href="{{ route('template-pm.index') }}">
            <x-icon name="arrow-left" :size="15" />
            <span>Kembali</span>
        </a>
        @if($isSupported && $template->aktif)
            <form method="post" action="{{ route('template-pm.distribute', $template) }}" style="margin:0"
                onsubmit="return simaitConfirmForm(event, this, {title: 'Bagi Jadwal Hari Jumat', message: 'Sebar jadwal perangkat kategori {{ $template->kategori_aset }} ke hari Jumat (maksimal 3 unit gabungan PC + Laptop per hari)?', confirmText: 'Ya, Bagi Jadwal', variant: 'info'})">
                @csrf
                <button type="submit" class="btn btn-outline">
                    <x-icon name="calendar" :size="15" />
                    <span>Bagi per minggu</span>
                </button>
            </form>
        @endif
        <form method="post" action="{{ route('template-pm.destroy', $template) }}" style="margin:0"
            onsubmit="return simaitConfirmForm(event, this, {title: 'Hapus Template PM', message: 'Hapus template {{ $template->nama_template }} beserta butir checksheet yang belum terpakai?', confirmText: 'Ya, Hapus', variant: 'danger'})">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline" style="color:var(--bad);border-color:var(--bad-line)">
                <x-icon name="trash" :size="15" />
                <span>Hapus</span>
            </button>
        </form>
    </x-slot:actions>
</x-page-header>

@if(! $isSupported)
    <div class="alert alert-warning" style="margin-bottom:18px">
        <x-icon name="info" :size="18" />
        <span><strong>Kategori Tahap Berikutnya:</strong> Anda dapat menyiapkan butir checksheet dari sekarang, namun penjadwalan otomatis &amp; aktivasi saat ini difokuskan khusus untuk kategori <strong>PC</strong> dan <strong>Laptop</strong>.</span>
    </div>
@endif

{{-- 1. PENGATURAN TEMPLATE --}}
<div class="panel">
    <div class="panel-head">
        <div>
            <div class="panel-title"><span class="tico"><x-icon name="settings" :size="16" /></span>Pengaturan Template &amp; Interval</div>
            <div class="panel-desc">Cakupan saat ini: {{ $perangkatTerjadwalCount }} dari {{ $perangkatAktifCount }} unit aktif kategori {{ $template->kategori_aset }} terjadwal.</div>
        </div>
        <span class="badge {{ $template->aktif ? 'badge-success' : 'badge-neutral' }}">{{ $template->aktif ? 'Aktif' : 'Nonaktif' }}</span>
    </div>

    <form method="post" action="{{ route('template-pm.update', $template) }}">
        @csrf
        @method('PUT')
        <div class="panel-body">
            <div class="form-grid cols-3">
                <div class="field">
                    <label>Nama Template *</label>
                    <input type="text" name="nama_template" value="{{ old('nama_template', $template->nama_template) }}" required>
                </div>
                <div class="field">
                    <label>Kategori Perangkat *</label>
                    <select name="kategori_aset" required>
                        @foreach(['PC' => 'PC (Aktif)', 'Laptop' => 'Laptop (Aktif)', 'Printer' => 'Printer (Tahap Berikutnya)', 'Infrastruktur' => 'Infrastruktur (Tahap Berikutnya)'] as $katVal => $katLbl)
                            <option value="{{ $katVal }}" {{ old('kategori_aset', $template->kategori_aset) === $katVal ? 'selected' : '' }}>{{ $katLbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>Interval (Bulan) *</label>
                    <input type="number" name="interval_bulan" min="1" max="24" value="{{ old('interval_bulan', $template->interval_bulan) }}" required>
                </div>
            </div>

            <div class="form-grid cols-3">
                <div class="field">
                    <label>Tanggal Mulai *</label>
                    <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', $template->tanggal_mulai?->format('Y-m-d')) }}" required>
                </div>
                <div class="field">
                    <label>Teknisi Default</label>
                    <select name="teknisi_default_id">
                        <option value="">-- Otomatis Teknisi Aktif --</option>
                        @foreach($teknisiList as $tek)
                            <option value="{{ $tek->akun_pengguna_id }}" {{ (int) old('teknisi_default_id', $template->teknisi_default_id) === (int) $tek->akun_pengguna_id ? 'selected' : '' }}>{{ $tek->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>Terbit Notifikasi (Hari Sebelum)</label>
                    <input type="number" name="lead_hari" min="0" max="60" value="{{ old('lead_hari', $template->lead_hari) }}">
                </div>
            </div>

            <div class="form-grid">
                <div class="field mb-0">
                    <label>Keterangan</label>
                    <input type="text" name="keterangan" value="{{ old('keterangan', $template->keterangan) }}" placeholder="Deskripsi kebijakan template">
                </div>
                <div class="field mb-0" style="display:flex;align-items:flex-end;justify-content:space-between;gap:12px">
                    <label class="check-pill" style="flex:1;justify-content:center">
                        <input type="checkbox" name="aktif" value="1" {{ old('aktif', $template->aktif) ? 'checked' : '' }} {{ ! $isSupported ? 'disabled' : '' }}>
                        <span>Template Aktif</span>
                    </label>
                    <button type="submit" class="btn btn-primary">
                        <x-icon name="save" :size="15" />
                        <span>Simpan Pengaturan</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

{{-- 2. KELOLA BUTIR CHECKSHEET TEMPLATE --}}
<div class="panel">
    <div class="panel-head">
        <div>
            <div class="panel-title"><span class="tico"><x-icon name="clipboard-check" :size="16" /></span>Daftar Butir Checksheet</div>
            <div class="panel-desc">{{ $items->where('status_aktif', true)->count() }} butir aktif dari total {{ $items->count() }} butir untuk {{ $template->nama_template }}</div>
        </div>
        <span class="badge badge-primary plain">{{ $items->count() }} butir</span>
    </div>

    <form method="post" action="{{ route('template-pm.items.store', $template) }}">
        @csrf
        <div class="panel-body" style="border-bottom:1px solid var(--line-2);background:var(--surface-2)">
            <div style="display:grid;grid-template-columns:160px 80px 1fr 1fr auto;gap:10px;align-items:end">
                <div class="field mb-0">
                    <label>Kategori *</label>
                    <select name="kategori" required>
                        <option value="perangkat_keras">Hardware</option>
                        <option value="perangkat_lunak">Software</option>
                    </select>
                </div>
                <div class="field mb-0">
                    <label>Urutan</label>
                    <input type="number" name="urutan" min="1" placeholder="Auto">
                </div>
                <div class="field mb-0">
                    <label>Kriteria Pengecekan *</label>
                    <input type="text" name="kriteria_pengecekan" required placeholder="Contoh: Kesehatan baterai & adaptor charger">
                </div>
                <div class="field mb-0">
                    <label>Standar Kelayakan *</label>
                    <input type="text" name="standar" required placeholder="Contoh: Pengisian normal, tidak kembung">
                </div>
                <button type="submit" class="btn btn-primary">
                    <x-icon name="plus" :size="15" />
                    <span>Tambah Butir</span>
                </button>
            </div>
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th class="t-center" style="width:70px">No</th>
                    <th style="width:130px">Kategori</th>
                    <th>Kriteria Pengecekan</th>
                    <th>Standar Kelayakan</th>
                    <th class="t-center">Wajib</th>
                    <th class="t-center">Aktif</th>
                    <th class="t-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $it)
                    <tr>
                        <td class="t-center"><strong class="mono">{{ $it->urutan }}</strong></td>
                        <td>
                            <span class="badge {{ $it->kategori === 'perangkat_keras' ? 'badge-info' : 'badge-neutral' }} plain">
                                {{ $it->kategori === 'perangkat_keras' ? 'Hardware' : 'Software' }}
                            </span>
                        </td>
                        <td><strong style="font-weight:600">{{ $it->kriteria_pengecekan }}</strong></td>
                        <td class="muted">{{ $it->standar }}</td>
                        <td class="t-center">{{ $it->wajib_diisi ? 'Ya' : 'Opsional' }}</td>
                        <td class="t-center">
                            <form method="post" action="{{ route('template-pm.items.toggle', [$template, $it]) }}" style="display:inline-flex;margin:0">
                                @csrf
                                <label class="ui-switch" title="Aktif / Nonaktifkan butir checksheet">
                                    <input type="checkbox" {{ $it->status_aktif ? 'checked' : '' }} onchange="this.form.submit()">
                                    <span class="ui-switch-slider"></span>
                                </label>
                            </form>
                        </td>
                        <td class="t-right">
                            <div class="row-actions">
                                <button type="button" class="icon-btn" title="Ubah butir"
                                    data-url="{{ route('template-pm.items.update', [$template, $it]) }}"
                                    data-kategori="{{ $it->kategori }}"
                                    data-urutan="{{ $it->urutan }}"
                                    data-kriteria="{{ $it->kriteria_pengecekan }}"
                                    data-standar="{{ $it->standar }}"
                                    data-wajib="{{ $it->wajib_diisi ? '1' : '0' }}"
                                    data-aktif="{{ $it->status_aktif ? '1' : '0' }}"
                                    onclick="openEditItemModal(this)">
                                    <x-icon name="edit" :size="14" />
                                </button>
                                <form method="post" action="{{ route('template-pm.items.destroy', [$template, $it]) }}"
                                    onsubmit="return simaitConfirmForm(event, this, {title: 'Hapus Butir Checksheet', message: 'Hapus butir pemeriksaan ini? (Jika sudah pernah dipakai di formulir lama, butir akan otomatis dinonaktifkan agar histori tetap aman.)', confirmText: 'Ya, Lanjutkan', variant: 'danger'})">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-btn danger" title="Hapus butir"><x-icon name="trash" :size="14" /></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty">
                                <strong>Belum ada butir checksheet pada template ini</strong>
                                <p>Gunakan form di atas untuk menambahkan kriteria Hardware maupun Software.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Edit Butir Checksheet --}}
<div id="editItemModal" class="category-modal-backdrop" onclick="if(event.target === this) closeEditItemModal()">
    <div class="category-modal-box" style="max-width:520px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
            <h3 style="margin:0;font-size:17px;font-weight:750;color:var(--navy)">Ubah Butir Checksheet</h3>
            <button type="button" class="icon-btn" onclick="closeEditItemModal()" aria-label="Tutup"><x-icon name="x" :size="16" /></button>
        </div>
        <form id="editItemForm" method="post" action="#">
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="field">
                    <label>Kategori *</label>
                    <select name="kategori" id="editItemKategori" required>
                        <option value="perangkat_keras">Hardware</option>
                        <option value="perangkat_lunak">Software</option>
                    </select>
                </div>
                <div class="field">
                    <label>Urutan *</label>
                    <input type="number" name="urutan" id="editItemUrutan" min="1" required>
                </div>
            </div>
            <div class="field">
                <label>Kriteria Pengecekan *</label>
                <input type="text" name="kriteria_pengecekan" id="editItemKriteria" required>
            </div>
            <div class="field">
                <label>Standar Kelayakan *</label>
                <input type="text" name="standar" id="editItemStandar" required>
            </div>
            <div class="check-row" style="margin-bottom:16px">
                <label class="check-pill"><input type="checkbox" name="wajib_diisi" id="editItemWajib" value="1">Wajib Diisi</label>
                <label class="check-pill"><input type="checkbox" name="status_aktif" id="editItemAktif" value="1">Status Aktif</label>
            </div>
            <div class="form-actions" style="justify-content:flex-end">
                <button type="button" class="btn btn-outline" onclick="closeEditItemModal()">Batal</button>
                <button type="submit" class="btn btn-primary"><x-icon name="save" :size="15" />Simpan Butir</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditItemModal(btn) {
    const form = document.getElementById('editItemForm');
    if (!form) return;
    form.action = btn.dataset.url;
    document.getElementById('editItemKategori').value = btn.dataset.kategori || 'perangkat_keras';
    document.getElementById('editItemUrutan').value = btn.dataset.urutan || 1;
    document.getElementById('editItemKriteria').value = btn.dataset.kriteria || '';
    document.getElementById('editItemStandar').value = btn.dataset.standar || '';
    document.getElementById('editItemWajib').checked = btn.dataset.wajib === '1';
    document.getElementById('editItemAktif').checked = btn.dataset.aktif === '1';
    document.getElementById('editItemModal')?.classList.add('open');
}
function closeEditItemModal() {
    document.getElementById('editItemModal')?.classList.remove('open');
}
</script>
@endsection
