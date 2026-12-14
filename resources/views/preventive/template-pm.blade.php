@extends('layouts.app')

@section('content')
<x-page-header
    title="Master Template PM"
    subtitle="Sumber utama periode, interval, dan checklist per kategori perangkat (fokus aktif saat ini: PC &amp; Laptop). Seluruh jadwal ditempatkan pada hari Jumat dengan kuota maksimal 3 unit gabungan PC + Laptop per hari."
    :crumbs="['Master', 'Template PM']">
    <x-slot:actions>
        <a class="btn btn-outline" href="{{ route('preventive.page', ['page' => 'jadwal']) }}">
            <x-icon name="calendar-check" :size="15" />
            <span>Lihat Jadwal Preventif</span>
        </a>
        <button type="button" class="btn btn-primary" onclick="openCreateTemplateModal()">
            <x-icon name="plus" :size="15" />
            <span>Template baru</span>
        </button>
    </x-slot:actions>
</x-page-header>

@php
    $activeTplCount = $templates->where('aktif', true)->count();
    $supportedTotalUnits = $templates->filter(fn($t) => $t->isSupportedCategory())->sum('perangkat_aktif_count');
    $supportedScheduledUnits = $templates->filter(fn($t) => $t->isSupportedCategory())->sum('perangkat_terjadwal_count');
    $totalActiveItems = $templates->where('aktif', true)->sum('butir_aktif_count');
@endphp

<div class="kpi-grid" style="grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));gap:14px;margin-bottom:20px">
    <div class="kpi">
        <span class="kpi-ico teal"><x-icon name="layers" :size="20" /></span>
        <div>
            <div class="kpi-label">Template Aktif</div>
            <div class="kpi-value">{{ $activeTplCount }}</div>
            <div class="kpi-note up">Fokus PC &amp; Laptop</div>
        </div>
    </div>
    <div class="kpi">
        <span class="kpi-ico blue"><x-icon name="clipboard-check" :size="20" /></span>
        <div>
            <div class="kpi-label">Butir Checksheet Aktif</div>
            <div class="kpi-value">{{ $totalActiveItems }}</div>
            <div class="kpi-note">Tersebar per kategori</div>
        </div>
    </div>
    <div class="kpi">
        <span class="kpi-ico green"><x-icon name="calendar" :size="20" /></span>
        <div>
            <div class="kpi-label">Perangkat Terjadwal</div>
            <div class="kpi-value">{{ $supportedScheduledUnits }} <span style="font-size:15px;font-weight:600;color:var(--muted)">/ {{ $supportedTotalUnits }}</span></div>
            <div class="kpi-note">Unit aktif PC &amp; Laptop</div>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <div>
            <div class="panel-title">
                <span class="tico"><x-icon name="clipboard-check" :size="16" /></span>
                <span>Daftar Master Template PM</span>
            </div>
            <div class="panel-desc">Atur interval pemeriksaan, butir checksheet, status aktif, dan distribusi jadwal mingguan per kategori.</div>
        </div>
        <span class="badge badge-primary plain">{{ $templates->count() }} template</span>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Template</th>
                    <th>Kategori</th>
                    <th class="t-center">Interval</th>
                    <th>Mulai</th>
                    <th class="t-center">Butir</th>
                    <th class="t-right">Perangkat Terjadwal</th>
                    <th class="t-center">Aktif</th>
                    <th class="t-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($templates as $tpl)
                    @php
                        $isSupported = $tpl->isSupportedCategory();
                    @endphp
                    <tr>
                        <td>
                            <div class="cell">
                                <span class="cell-icon {{ $isSupported ? 'navy' : '' }}">
                                    <x-icon :name="$tpl->kategori_aset === 'Laptop' ? 'laptop' : ($tpl->kategori_aset === 'PC' ? 'monitor' : 'layers')" :size="16" />
                                </span>
                                <div class="cell-text">
                                    <strong>{{ $tpl->nama_template }}</strong>
                                    <small>{{ $tpl->teknisiDefault ? ('Teknisi: ' . $tpl->teknisiDefault->nama_lengkap) : ($tpl->keterangan ?: 'Standar pemeliharaan berkala') }}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                                <span class="badge {{ $isSupported ? 'badge-primary' : 'badge-neutral' }} plain">{{ $tpl->kategori_aset }}</span>
                                @if(! $isSupported)
                                    <span class="badge badge-neutral plain" style="font-size:10.5px">Tahap Berikutnya</span>
                                @endif
                            </div>
                        </td>
                        <td class="t-center">
                            <strong>{{ $tpl->intervalLabel() }}</strong>
                        </td>
                        <td class="nowrap">
                            {{ $tpl->tanggal_mulai ? $tpl->tanggal_mulai->translatedFormat('d M Y') : '-' }}
                        </td>
                        <td class="t-center">
                            <span class="mono" style="font-weight:700">{{ $tpl->butir_aktif_count }}</span>
                        </td>
                        <td class="t-right">
                            @if($isSupported)
                                <strong class="mono">{{ $tpl->perangkat_terjadwal_count }}</strong>
                                <span class="muted" style="font-size:11.5px">/ {{ $tpl->perangkat_aktif_count }}</span>
                            @else
                                <span class="muted mono">0</span>
                            @endif
                        </td>
                        <td class="t-center">
                            <form method="post" action="{{ route('template-pm.toggle', $tpl) }}" style="display:inline-flex;justify-content:center;margin:0">
                                @csrf
                                <label class="ui-switch" title="{{ $isSupported ? ($tpl->aktif ? 'Nonaktifkan template' : 'Aktifkan template & buat jadwal') : 'Kategori tahap berikutnya (nonaktif)' }}">
                                    <input type="checkbox" {{ $tpl->aktif ? 'checked' : '' }} onchange="this.form.submit()">
                                    <span class="ui-switch-slider"></span>
                                </label>
                            </form>
                        </td>
                        <td class="t-right">
                            <div class="row-actions">
                                <a class="btn btn-sm btn-outline" href="{{ route('template-pm.edit', $tpl) }}">
                                    <x-icon name="edit" :size="14" />
                                    <span>Ubah</span>
                                </a>
                                @if($isSupported && $tpl->aktif)
                                    <form method="post" action="{{ route('template-pm.distribute', $tpl) }}"
                                        onsubmit="return simaitConfirmForm(event, this, {title: 'Bagi Jadwal Hari Jumat', message: 'Jadwal perangkat aktif kategori {{ $tpl->kategori_aset }} akan dibuat dan disebar ke hari Jumat (maksimal 3 unit gabungan PC + Laptop per Jumat) mulai {{ $tpl->tanggal_mulai ? $tpl->tanggal_mulai->translatedFormat('d M Y') : 'hari ini' }}. Lanjutkan?', confirmText: 'Ya, Bagi Jadwal', variant: 'info'})">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline" title="Sebar jadwal aktif rata per minggu dalam interval template">
                                            <x-icon name="calendar" :size="14" />
                                            <span>Bagi per minggu</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty">
                                <div class="empty-ico"><x-icon name="layers" :size="24" /></div>
                                <strong>Belum ada Master Template PM</strong>
                                <p>Klik tombol &ldquo;+ Template baru&rdquo; untuk membuat template checklist &amp; interval PM.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Tambah Template PM Baru --}}
<div id="templateCreateModal" class="category-modal-backdrop" onclick="if(event.target === this) closeCreateTemplateModal()">
    <div class="category-modal-box" style="max-width:560px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
            <div>
                <h3 style="margin:0;font-size:17px;font-weight:750;color:var(--navy)">Buat Master Template PM</h3>
                <p class="muted" style="font-size:12px;margin-top:2px">Tetapkan kategori, interval pemeriksaan, dan tanggal mulai siklus.</p>
            </div>
            <button type="button" class="icon-btn" onclick="closeCreateTemplateModal()" aria-label="Tutup">
                <x-icon name="x" :size="16" />
            </button>
        </div>

        <form method="post" action="{{ route('template-pm.store') }}">
            @csrf
            <div class="field">
                <label>Nama Template *</label>
                <input type="text" name="nama_template" required placeholder="Contoh: PM Laptop Semesteran">
            </div>

            <div class="form-grid">
                <div class="field">
                    <label>Kategori Perangkat *</label>
                    <select name="kategori_aset" id="createKategoriSelect" required onchange="syncCreateAktifCheckbox()">
                        <option value="PC">PC (Aktif)</option>
                        <option value="Laptop">Laptop (Aktif)</option>
                        <option value="Printer">Printer (Tahap Berikutnya)</option>
                        <option value="Infrastruktur">Infrastruktur (Tahap Berikutnya)</option>
                    </select>
                </div>
                <div class="field">
                    <label>Interval (Bulan) *</label>
                    <select name="interval_bulan" required>
                        <option value="1">1 bulan (Bulanan)</option>
                        <option value="3">3 bulan (Triwulan)</option>
                        <option value="6">6 bulan (Semester)</option>
                        <option value="12" selected>12 bulan (Tahunan)</option>
                    </select>
                </div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label>Tanggal Mulai *</label>
                    <input type="date" name="tanggal_mulai" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="field">
                    <label>Teknisi Default</label>
                    <select name="teknisi_default_id">
                        <option value="">-- Otomatis Teknisi Aktif --</option>
                        @foreach($teknisiList as $tek)
                            <option value="{{ $tek->akun_pengguna_id }}">{{ $tek->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label>Terbit Notifikasi (Hari Sebelum)</label>
                    <input type="number" name="lead_hari" value="7" min="0" max="60">
                </div>
                <div class="field" style="display:flex;align-items:flex-end;padding-bottom:6px">
                    <label class="check-pill" id="createAktifPill" style="width:100%;justify-content:center">
                        <input type="checkbox" name="aktif" id="createAktifCheck" value="1" checked>
                        <span>Aktifkan sekarang</span>
                    </label>
                </div>
            </div>

            <div class="field">
                <label>Keterangan</label>
                <input type="text" name="keterangan" placeholder="Catatan singkat kebijakan template ini">
            </div>

            <div id="createFutureNotice" class="alert alert-warning" style="display:none;margin-bottom:14px">
                <x-icon name="info" :size="16" />
                <span>Kategori ini disiapkan untuk tahap pengembangan berikutnya, sehingga template akan dibuat dalam kondisi Nonaktif.</span>
            </div>

            <div class="form-actions" style="justify-content:flex-end;margin-top:16px">
                <button type="button" class="btn btn-outline" onclick="closeCreateTemplateModal()">Batal</button>
                <button type="submit" class="btn btn-primary"><x-icon name="save" :size="15" />Simpan Template</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCreateTemplateModal() {
    document.getElementById('templateCreateModal')?.classList.add('open');
}
function closeCreateTemplateModal() {
    document.getElementById('templateCreateModal')?.classList.remove('open');
}
function syncCreateAktifCheckbox() {
    const sel = document.getElementById('createKategoriSelect');
    const chk = document.getElementById('createAktifCheck');
    const notice = document.getElementById('createFutureNotice');
    if (!sel || !chk) return;
    const supported = sel.value === 'PC' || sel.value === 'Laptop';
    if (!supported) {
        chk.checked = false;
        chk.disabled = true;
        if (notice) notice.style.display = 'flex';
    } else {
        chk.disabled = false;
        if (notice) notice.style.display = 'none';
    }
}
</script>
@endsection
