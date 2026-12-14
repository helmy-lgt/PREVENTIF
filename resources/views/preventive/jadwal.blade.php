@extends('layouts.app')

@section('content')
<x-page-header title="Jadwal Preventif" :crumbs="['Pemeliharaan Preventif', 'Jadwal']">
    <x-slot:actions>
        <a class="btn btn-primary" href="{{ route('template-pm.index') }}">
            <x-icon name="layers" :size="15" />
            <span>Master Template PM</span>
        </a>
        <a class="btn btn-outline" href="{{ route('preventive.excel.template') }}">
            <x-icon name="download" :size="15" />
            <span>Unduh Template</span>
        </a>
        <button type="button" class="btn btn-navy" onclick="openImportPreventifModal()" style="font-weight:600">
            <x-icon name="upload" :size="15" />
            <span>Import Riwayat Excel</span>
        </button>
    </x-slot:actions>
</x-page-header>

{{-- RINGKASAN PENJADWALAN OTOMATIS DARI MASTER TEMPLATE PM --}}
<div class="panel" style="margin-bottom:20px">
    <div class="panel-head">
        <div>
            <div class="panel-title">
                <span class="tico"><x-icon name="calendar-check" :size="16" /></span>
                <span>Penjadwalan Otomatis Template PM</span>
            </div>
            <div class="panel-desc">Seluruh jadwal diterbitkan otomatis oleh Master Template PM maupun saat pendaftaran aset baru pada <strong>hari Jumat (maks. 3 unit gabungan PC + Laptop per hari)</strong>.</div>
        </div>
        <a href="{{ route('template-pm.index') }}" class="btn btn-sm btn-outline">
            <x-icon name="settings" :size="14" />
            <span>Atur &amp; Bagi Jadwal</span>
        </a>
    </div>
    <div class="panel-body" style="padding:14px 20px">
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(260px, 1fr));gap:12px">
            @foreach($activeTemplates as $tpl)
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border:1px solid var(--line);border-radius:12px;background:var(--surface-2)">
                    <div style="display:flex;align-items:center;gap:10px;min-width:0">
                        <span class="cell-icon navy" style="width:34px;height:34px">
                            <x-icon :name="$tpl->kategori_aset === 'Laptop' ? 'laptop' : 'monitor'" :size="16" />
                        </span>
                        <div style="min-width:0">
                            <strong style="display:block;font-size:13px;color:var(--ink)">{{ $tpl->nama_template }}</strong>
                            <small class="muted" style="font-size:11.5px">Interval {{ $tpl->intervalLabel() }} &middot; {{ $tpl->perangkat_terjadwal_count }} / {{ $tpl->perangkat_aktif_count }} unit terjadwal</small>
                        </div>
                    </div>
                    <span class="badge {{ $tpl->aktif ? 'badge-success' : 'badge-neutral' }} plain">{{ $tpl->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-toolbar">
        <form class="filters" method="get" action="{{ route('preventive.page', ['page' => 'jadwal']) }}">
            <div class="field-inline"><x-icon name="search" :size="16" /><input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode aset, perangkat, PIC, departemen…"></div>
            <select name="tahun">
                <option value="">Semua tahun</option>
                @foreach([date('Y') - 1, date('Y'), date('Y') + 1] as $yr)<option value="{{ $yr }}" {{ (string) request('tahun') === (string) $yr ? 'selected' : '' }}>Tahun {{ $yr }}</option>@endforeach
            </select>
            <select name="status_jadwal">
                <option value="">Semua status</option>
                @foreach(['terjadwal','menunggu_konfirmasi_karyawan','siap_diperiksa','menunggu_penjadwalan_ulang','terlambat','dalam_pemeriksaan','menunggu_validasi_karyawan','menunggu_validasi_ketua_it','selesai','ditolak'] as $st)
                    <option value="{{ $st }}" {{ request('status_jadwal') === $st ? 'selected' : '' }}>{{ \App\Models\JadwalPreventif::labelStatus($st) }}</option>
                @endforeach
            </select>
            <button class="btn" type="submit"><x-icon name="filter" :size="15" />Terapkan</button>
            <button type="button" id="bulkDeleteBtn" class="btn btn-danger" disabled onclick="submitBulkDelete()" style="padding:7px 12px;font-size:12.5px;gap:6px">
                <x-icon name="trash" :size="15" />Hapus (<span id="bulkCount">0</span>)
            </button>
            <a class="btn btn-outline" href="{{ route('preventive.page', ['page' => 'jadwal']) }}">Reset</a>
        </form>
    </div>

    <div class="table-wrap">
        <table style="width:100%;table-layout:auto">
            <thead style="white-space:nowrap">
                <tr>
                    <th style="width:40px;text-align:center">
                        <input type="checkbox" id="selectAllCheckbox" class="table-checkbox" onclick="toggleSelectAll(this)" title="Pilih Semua Jadwal">
                    </th>
                    <th style="width:140px">Kode Aset</th>
                    <th>PIC</th>
                    <th style="width:125px">Template</th>
                    <th style="width:105px">Rencana</th>
                    <th style="width:95px">Realisasi</th>
                    <th style="width:120px">Teknisi</th>
                    <th style="width:130px">Status</th>
                    <th style="width:115px">SLA Kepatuhan</th>
                    <th class="t-right" style="width:160px">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($schedules as $s)
                @php
                    $qrToken = $s->konfirmasiTerakhir?->token_qr ?? ('QR-KONF-' . str_pad($s->jadwal_preventif_id, 8, '0', STR_PAD_LEFT));
                    $qrUrl = route('qr.verifikasi', $qrToken);
                    $usulanBaru = $s->konfirmasiTerakhir?->tanggal_usulan_baru;
                    $hasUsulanKaryawan = in_array($s->status_jadwal, ['menunggu_penjadwalan_ulang', 'terlambat'], true) && $usulanBaru;
                @endphp
                <tr>
                    <td style="text-align:center">
                        <input type="checkbox" class="table-checkbox row-checkbox" value="{{ $s->jadwal_preventif_id }}" {{ $s->formulir ? 'disabled title="Sudah memiliki checksheet"' : '' }} onclick="updateBulkState()">
                    </td>
                    <td class="nowrap">
                        <a href="{{ route('assets.show', $s->data_pc_id) }}" class="mono" style="font-weight:700;color:#0f172a;text-decoration:none;font-size:13px" title="{{ $s->dataPc->nama_pc ?? '' }}">{{ $s->dataPc->kode_inventaris ?? '-' }}</a>
                        <div>
                            <span class="badge {{ ($s->dataPc->kategori ?? 'PC') === 'Laptop' ? 'badge-info' : 'badge-primary' }} plain" style="font-size:10px;padding:1px 6px;margin-top:3px">{{ $s->dataPc->kategori ?? 'PC' }}</span>
                        </div>
                    </td>
                    <td>
                        <div class="cell" style="gap:8px">
                            <x-avatar :name="$s->dataPc?->karyawan?->nama_karyawan ?? 'N A'" :size="28" />
                            <div class="cell-text">
                                <strong style="font-weight:600;font-size:12.5px">{{ $s->dataPc?->karyawan?->nama_karyawan ?? 'Belum ada PIC' }}</strong>
                                <small style="font-size:11px;color:#64748b">{{ $s->dataPc->departemen ?? '-' }}</small>
                            </div>
                        </div>
                    </td>
                    <td class="nowrap">
                        <span style="font-size:12px;font-weight:600;color:var(--ink)">{{ $s->templatePm->nama_template ?? ('PM ' . ($s->dataPc->kategori ?? 'PC')) }}</span>
                        <div class="muted" style="font-size:10.5px">Periode ke-{{ $s->periode_ke ?? 1 }}</div>
                    </td>
                    <td class="nowrap">
                        <strong style="font-weight:650">{{ $s->tanggal_rencana->translatedFormat('d M Y') }}</strong>
                        @if($hasUsulanKaryawan)
                            <div style="margin-top:2px">
                                <span class="badge badge-info plain" style="font-size:10px;padding:1px 6px" title="{{ $s->konfirmasiTerakhir->alasan_ketidaksesuaian ?? 'Usulan tanggal dari karyawan' }}">
                                    Usulan: {{ \Carbon\Carbon::parse($usulanBaru)->translatedFormat('d M Y') }}
                                </span>
                            </div>
                        @elseif($s->riwayatPenjadwalan && $s->riwayatPenjadwalan->isNotEmpty())
                            <div style="margin-top:2px"><span class="badge" style="background:#fef3c7;color:#92400e;font-size:10px;padding:1px 6px">Jadwal Baru</span></div>
                        @endif
                    </td>
                    <td class="nowrap">{{ $s->tanggal_realisasi ? $s->tanggal_realisasi->translatedFormat('d M Y') : '—' }}</td>
                    <td><span style="font-size:12.5px">{{ $s->teknisi->nama_lengkap ?? '-' }}</span></td>
                    <td><span class="badge {{ \App\Models\JadwalPreventif::badgeClass($s->status_jadwal) }}">{{ \App\Models\JadwalPreventif::labelStatus($s->status_jadwal) }}</span></td>
                    <td class="nowrap">
                        <span class="badge" style="{{ $s->sla_info['badge_style'] }};font-size:11px;padding:2px 7px;font-weight:600" title="{{ $s->sla_info['note'] }}">
                            {{ $s->sla_info['label'] }}
                        </span>
                    </td>
                    <td class="t-right">
                        <div id="qr-svg-holder-{{ $s->jadwal_preventif_id }}" style="display:none">{!! \App\Support\QrSvgGenerator::render($qrUrl, 160) !!}</div>
                        <div class="row-actions" style="justify-content:flex-end;gap:5px;flex-wrap:nowrap">
                            @php
                                $isRevisionNeeded = $s->status_jadwal === 'ditolak' || $s->formulir?->status_formulir === 'perlu_pemeriksaan_ulang';
                            @endphp
                            @if($isRevisionNeeded)
                                @if(auth()->user()?->canAccess('preventive.checklist'))
                                    <a class="btn btn-sm btn-warning" href="{{ route('preventive.checklist.edit', $s) }}"
                                       style="padding:4px 9px;font-size:11.5px;gap:4px;border-radius:6px;text-decoration:none;white-space:nowrap"
                                       title="Periksa ulang &amp; revisi checksheet">
                                        <x-icon name="refresh-cw" :size="13" />
                                        <span>Periksa Ulang</span>
                                    </a>
                                @endif
                            @elseif(in_array($s->status_jadwal, ['terjadwal', 'menunggu_konfirmasi_karyawan', 'tidak_tersedia', 'terlambat', 'menunggu_penjadwalan_ulang']))
                                @if($hasUsulanKaryawan)
                                    <form method="post" action="{{ route('preventive.jadwal.approve-reschedule', $s) }}" style="display:inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm"
                                                onclick="return simaitConfirmForm(event, 'Setujui usulan tanggal baru dari karyawan ({{ \Carbon\Carbon::parse($usulanBaru)->translatedFormat('d M Y') }})?', 'Setujui Reschedule Karyawan', 'Ya, Setujui', 'success')"
                                                style="padding:4px 8px;font-size:11.5px;gap:4px;background:#0284c7;color:#fff;border-radius:6px;border:none;cursor:pointer;white-space:nowrap"
                                                title="Setujui usulan tanggal baru ({{ \Carbon\Carbon::parse($usulanBaru)->translatedFormat('d M Y') }})">
                                            <x-icon name="check" :size="13" />
                                            <span>Setujui ({{ \Carbon\Carbon::parse($usulanBaru)->translatedFormat('d M') }})</span>
                                        </button>
                                    </form>
                                @endif
                                {{-- 1. Tombol Konfirmasi --}}
                                <button type="button" class="btn btn-sm"
                                        onclick="openKonfirmasiModal(
                                            '{{ $s->jadwal_preventif_id }}', 
                                            '{{ addslashes($s->dataPc->kode_inventaris ?? 'PC') }}', 
                                            '{{ addslashes($s->dataPc->nama_pc ?? '') }}', 
                                            '{{ addslashes($s->dataPc->departemen ?? '-') }}', 
                                            '{{ $s->dataPc->karyawan_penanggung_jawab_id ?? '' }}', 
                                            '{{ addslashes($s->dataPc->karyawan->nama_karyawan ?? 'Pengguna Unit') }}',
                                            '{{ $s->tanggal_rencana->format('Y-m-d') }}',
                                            '{{ $qrToken }}',
                                            '{{ $qrUrl }}'
                                        )"
                                        style="padding:4px 8px;font-size:11.5px;gap:4px;background:var(--ok);color:#fff;border-radius:6px;border:none;cursor:pointer;white-space:nowrap"
                                        title="Konfirmasi jadwal">
                                    <x-icon name="check-circle" :size="13" />
                                    <span>Konfirmasi</span>
                                </button>

                                {{-- 2. Tombol Ubah Jadwal --}}
                                <button type="button" class="btn btn-sm btn-outline"
                                        onclick="openRescheduleModal(
                                            '{{ $s->jadwal_preventif_id }}', 
                                            '{{ addslashes($s->dataPc->kode_inventaris ?? 'PC') }}', 
                                            '{{ addslashes($s->dataPc->nama_pc ?? '') }}', 
                                            '{{ $s->tanggal_rencana->format('Y-m-d') }}',
                                            '{{ $s->tanggal_rencana->translatedFormat('d M Y') }}',
                                            '{{ addslashes($s->dataPc->karyawan->nama_karyawan ?? '') }}'
                                        )"
                                        style="padding:4px 8px;font-size:11.5px;gap:4px;border-radius:6px;white-space:nowrap"
                                        title="Ubah Tanggal Jadwal">
                                    <x-icon name="calendar" :size="13" />
                                    <span>Ubah</span>
                                </button>

                                {{-- 3. Tombol Hapus (jika belum ada checksheet) --}}
                                @if(!$s->formulir)
                                <form method="post" action="{{ route('preventive.jadwal.destroy', $s) }}" style="display:inline">
                                    @csrf
                                    @method('DELETE')
                                    <button class="icon-btn text-danger" type="button" 
                                            onclick="simaitConfirmForm(event, 'Apakah Anda yakin ingin membatalkan dan menghapus jadwal preventif untuk {{ $s->dataPc->kode_inventaris ?? 'PC' }}?', 'Hapus Jadwal Preventif', 'Ya, Hapus Jadwal', 'danger')" 
                                            title="Hapus / Batalkan Jadwal" 
                                            style="color:#ef4444;background:none;border:none;cursor:pointer;padding:3px">
                                        <x-icon name="trash" :size="14" />
                                    </button>
                                </form>
                                @endif

                            @elseif(in_array($s->status_jadwal, ['siap_diperiksa', 'dalam_pemeriksaan']))
                                {{-- Siap diperiksa / sedang diperiksa: Sudah dikonfirmasi, langsung tombol Isi Checksheet --}}
                                @if(auth()->user()?->canAccess('preventive.checklist'))
                                    <a class="btn btn-sm" href="{{ route('preventive.checklist.edit', $s) }}"
                                       style="padding:4px 9px;font-size:11.5px;gap:4px;background:#0284c7;color:#fff;border-radius:6px;text-decoration:none;white-space:nowrap"
                                       title="Buka Formulir Pemeriksaan Checksheet">
                                        <x-icon name="clipboard-check" :size="13" />
                                        <span>Isi Checksheet</span>
                                    </a>
                                @endif
                            @else
                                {{-- Selesai / Menunggu Validasi --}}
                                @if(in_array($s->status_jadwal, ['menunggu_validasi_karyawan', 'menunggu_validasi_ketua_it'], true))
                                    @php $waitLabel = $s->status_jadwal === 'menunggu_validasi_karyawan' ? 'Menunggu Karyawan' : 'Menunggu Validasi'; @endphp
                                    @if(auth()->user()?->canAccess('preventive.checklist'))
                                        <a class="btn btn-sm btn-outline" href="{{ route('preventive.checklist.edit', $s) }}" 
                                           style="padding:4px 8px;font-size:11.5px;gap:4px;border-radius:6px;white-space:nowrap;color:#0284c7;border-color:#bae6fd;background:#f0f9ff"
                                           title="{{ $waitLabel }}">
                                            <x-icon name="shield-check" :size="13" />
                                            <span>{{ $waitLabel }}</span>
                                        </a>
                                    @else
                                        <span class="badge badge-info plain" style="font-size:11px">{{ $waitLabel }}</span>
                                    @endif
                                @elseif(auth()->user()?->canAccess('preventive.checklist'))
                                    <a class="btn btn-sm btn-outline" href="{{ route('preventive.checklist.edit', $s) }}" 
                                       style="padding:4px 9px;font-size:11.5px;gap:4px;border-radius:6px;white-space:nowrap;color:#334155"
                                       title="Lihat Detail Hasil Pemeliharaan">
                                        <x-icon name="eye" :size="13" />
                                        <span>Lihat Detail</span>
                                    </a>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="10"><div class="empty" style="padding:24px 0"><div class="empty-ico"><x-icon name="calendar" :size="24" /></div><strong>Belum ada jadwal preventif</strong></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="panel-foot">{{ $schedules->links() }}</div>
</div>

<form id="bulkDeleteForm" method="post" action="{{ route('preventive.jadwal.bulk') }}" style="display:none">
    @csrf
    <input type="hidden" name="bulk_action" value="delete">
    <div id="bulkIdsContainer"></div>
</form>

<script>
function toggleSelectAll(master) {
    const checkboxes = document.querySelectorAll('.row-checkbox:not(:disabled)');
    checkboxes.forEach(cb => cb.checked = master.checked);
    updateBulkState();
}

function updateBulkState() {
    const checked = document.querySelectorAll('.row-checkbox:checked');
    const deleteBtn = document.getElementById('bulkDeleteBtn');
    const countText = document.getElementById('bulkCount');
    const master = document.getElementById('selectAllCheckbox');
    const totalRows = document.querySelectorAll('.row-checkbox:not(:disabled)').length;

    if (countText) {
        countText.textContent = checked.length;
    }

    if (deleteBtn) {
        deleteBtn.disabled = checked.length === 0;
    }

    if (master && totalRows > 0) {
        master.checked = (checked.length === totalRows);
        master.indeterminate = (checked.length > 0 && checked.length < totalRows);
    }
}

function submitBulkDelete() {
    const checked = document.querySelectorAll('.row-checkbox:checked');
    if (checked.length === 0) return;

    simaitConfirm({
        title: 'Hapus Jadwal Terpilih',
        message: `Apakah Anda yakin ingin membatalkan dan menghapus ${checked.length} jadwal preventif terpilih? Jadwal yang sudah memiliki data checksheet tidak akan dihapus.`,
        confirmText: 'Ya, Hapus',
        variant: 'danger',
        onConfirm: () => {
            const form = document.getElementById('bulkDeleteForm');
            const container = document.getElementById('bulkIdsContainer');
            container.innerHTML = '';

            checked.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = cb.value;
                container.appendChild(input);
            });

            form.submit();
        }
    });
}
function toggleCombobox(comboId) {
    const wrap = document.getElementById(comboId);
    if (!wrap) return;
    const wasOpen = wrap.classList.contains('open');
    closeAllComboboxes();
    if (!wasOpen) {
        wrap.classList.add('open');
        const input = wrap.querySelector('.combo-search-input');
        if (input) {
            input.value = '';
            if (comboId === 'comboKonfPic') {
                filterComboPic('');
            }
            setTimeout(() => input.focus(), 60);
        }
    }
}

function closeAllComboboxes() {
    document.querySelectorAll('.searchable-combobox.open').forEach(el => el.classList.remove('open'));
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('.searchable-combobox')) {
        closeAllComboboxes();
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeAllComboboxes();
    }
});

// --- Modal Konfirmasi Preventif ---
function openKonfirmasiModal(jadwalId, pcKode, pcNama, defaultDept, defaultKaryawanId, defaultKaryawanNama, tglRencana, qrToken, qrUrl) {
    const modal = document.getElementById('modalKonfirmasiTeknisi');
    const form = document.getElementById('formKonfirmasiTeknisi');
    if (!modal || !form) return;

    form.action = `{{ url('preventive/jadwal') }}/${jadwalId}/konfirmasi`;
    document.getElementById('konfPcName').textContent = `${pcKode}`;
    document.getElementById('konfPcMeta').textContent = `Perangkat: ${pcNama || '-'} · Dept: ${defaultDept || '-'}`;
    
    document.getElementById('konfDataKaryawanId').value = defaultKaryawanId || '';
    document.getElementById('konfNamaPic').value = defaultKaryawanNama || '';
    document.getElementById('selectedKonfPicText').textContent = defaultKaryawanNama ? `${defaultKaryawanNama} (${defaultDept || 'PIC Aset'})` : '-- Pilih / Cari Nama PIC --';

    const now = new Date();
    const pad = n => String(n).padStart(2, '0');
    const todayStr = `${now.getFullYear()}-${pad(now.getMonth()+1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
    document.getElementById('konfTanggalWaktu').value = todayStr;
    document.getElementById('konfKesiapanUnit').value = 'tersedia';
    document.getElementById('konfCatatan').value = '';

    // Render QR Code di Tab 2
    const holder = document.getElementById('qr-svg-holder-' + jadwalId);
    const qrContainer = document.getElementById('konfQrContainer');
    if (holder && qrContainer) {
        qrContainer.innerHTML = holder.innerHTML;
    }
    const tokenPill = document.getElementById('konfQrTokenPill');
    if (tokenPill) tokenPill.textContent = qrToken || '-';
    const linkInput = document.getElementById('konfQrUrlInput');
    if (linkInput) linkInput.value = qrUrl || '';
    const openLink = document.getElementById('konfQrOpenLink');
    if (openLink) openLink.href = qrUrl || '#';

    switchKonfTab('direct');

    modal.classList.add('open');
}

function switchKonfTab(tab) {
    const secDirect = document.getElementById('konfSectionDirect');
    const secQr = document.getElementById('konfSectionQr');
    const tabDirect = document.getElementById('tabBtnDirect');
    const tabQr = document.getElementById('tabBtnQr');
    if (tab === 'qr') {
        if (secDirect) secDirect.style.display = 'none';
        if (secQr) secQr.style.display = 'block';
        if (tabDirect) {
            tabDirect.style.background = '#fff';
            tabDirect.style.color = '#334155';
            tabDirect.style.border = '1px solid #cbd5e1';
        }
        if (tabQr) {
            tabQr.style.background = '#4f46e5';
            tabQr.style.color = '#fff';
            tabQr.style.border = '1px solid #4f46e5';
        }
    } else {
        if (secDirect) secDirect.style.display = 'block';
        if (secQr) secQr.style.display = 'none';
        if (tabDirect) {
            tabDirect.style.background = '#4f46e5';
            tabDirect.style.color = '#fff';
            tabDirect.style.border = '1px solid #4f46e5';
        }
        if (tabQr) {
            tabQr.style.background = '#fff';
            tabQr.style.color = '#334155';
            tabQr.style.border = '1px solid #cbd5e1';
        }
    }
}

function copyKonfQrUrl() {
    const input = document.getElementById('konfQrUrlInput');
    if (input) {
        navigator.clipboard.writeText(input.value).then(() => {
            alert('Tautan formulir konfirmasi publik berhasil disalin.');
        }).catch(() => {
            input.select();
            document.execCommand('copy');
            alert('Tautan disalin.');
        });
    }
}

function closeKonfirmasiModal() {
    const modal = document.getElementById('modalKonfirmasiTeknisi');
    modal?.classList.remove('open');
    closeAllComboboxes();
}

function filterComboPic(query) {
    const q = (query || '').toLowerCase().trim();
    document.querySelectorAll('#listComboKonfPic .combo-item').forEach(el => {
        const title = (el.getAttribute('data-title') || '').toLowerCase();
        const sub = (el.getAttribute('data-subtitle') || '').toLowerCase();
        el.style.display = (!q || title.includes(q) || sub.includes(q)) ? 'flex' : 'none';
    });
}

function selectKonfPic(id, nama, dept) {
    document.getElementById('konfDataKaryawanId').value = id;
    document.getElementById('konfNamaPic').value = nama;
    document.getElementById('selectedKonfPicText').textContent = `${nama} (${dept})`;
    closeAllComboboxes();
}

// --- Modal Ubah Jadwal ---
function openRescheduleModal(jadwalId, pcKode, pcNama, tglLamaStr, tglLamaFormatted, defaultKaryawanNama) {
    const modal = document.getElementById('modalReschedule');
    if (!modal) return;

    document.getElementById('reschedJadwalId').value = jadwalId;
    document.getElementById('reschedPcName').textContent = `${pcKode}`;
    document.getElementById('reschedPcMeta').textContent = `Jadwal Saat Ini: ${tglLamaFormatted} · Perangkat: ${pcNama || '-'}`;
    
    const d = new Date();
    d.setDate(d.getDate() + 1);
    const pad = n => String(n).padStart(2, '0');
    const tomorrow = `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}`;
    
    const inputTgl = document.getElementById('reschedTanggalPengganti');
    inputTgl.value = tomorrow;
    inputTgl.min = tomorrow;

    document.getElementById('reschedNamaPengaju').value = defaultKaryawanNama || '';
    document.getElementById('reschedAlasan').value = '';
    
    const rKaryawan = document.querySelector('input[name="diajukan_oleh"][value="karyawan"]');
    if (rKaryawan) rKaryawan.checked = true;
    toggleDiajukanOleh('karyawan');

    modal.classList.add('open');
}

function closeRescheduleModal() {
    const modal = document.getElementById('modalReschedule');
    modal?.classList.remove('open');
}

function toggleDiajukanOleh(val) {
    const label = document.getElementById('labelNamaPengaju');
    const input = document.getElementById('reschedNamaPengaju');
    if (val === 'teknisi') {
        if (label) label.textContent = 'Nama Teknisi yang Mengajukan *';
        if (input && !input.value) input.value = '{{ auth()->user()->name ?? 'Teknisi IT' }}';
    } else {
        if (label) label.textContent = 'Nama Karyawan / Pemohon *';
    }
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeKonfirmasiModal();
        closeRescheduleModal();
    }
});
</script>

{{-- ======================================================== --}}
{{-- 1. MODAL POP-UP KONFIRMASI PREVENTIF (LANGSUNG & QR CODE) --}}
{{-- ======================================================== --}}
<div id="modalKonfirmasiTeknisi" class="confirm-modal-backdrop" onclick="if(event.target === this) closeKonfirmasiModal()">
    <div class="confirm-modal-box" style="max-width:540px;text-align:left;padding:22px 24px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;border-bottom:1px solid #f1f5f9;padding-bottom:10px">
            <div style="display:flex;align-items:center;gap:10px">
                <div style="width:36px;height:36px;border-radius:10px;background:var(--brand-soft);color:var(--brand-600);display:flex;align-items:center;justify-content:center;flex-shrink:0">
                    <x-icon name="check-circle" :size="20" />
                </div>
                <div>
                    <h3 style="margin:0;font-size:15px;font-weight:700;color:#0f172a">Konfirmasi Jadwal Preventif</h3>
                    <p style="margin:2px 0 0;font-size:11.5px;color:#64748b">Konfirmasi langsung oleh teknisi atau scan QR Code oleh Karyawan</p>
                </div>
            </div>
            <button type="button" onclick="closeKonfirmasiModal()" style="background:none;border:none;cursor:pointer;font-size:22px;color:#94a3b8;line-height:1">&times;</button>
        </div>

        {{-- Device info preview --}}
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:9px;padding:8px 12px;margin-bottom:12px;display:flex;align-items:center;gap:10px">
            <div style="width:30px;height:30px;border-radius:7px;background:#e0f2fe;color:#0284c7;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <x-icon name="monitor" :size="16" />
            </div>
            <div style="flex:1">
                <div style="font-size:13px;font-weight:700;color:#0f172a" class="mono" id="konfPcName">-</div>
                <div style="font-size:11px;color:#64748b" id="konfPcMeta">-</div>
            </div>
        </div>

        {{-- Tab Buttons --}}
        <div style="display:flex;gap:8px;margin-bottom:14px;border-bottom:1px solid #f1f5f9;padding-bottom:10px">
            <button type="button" id="tabBtnDirect" onclick="switchKonfTab('direct')" class="btn btn-sm" style="background:var(--brand-600);color:#fff;border:1px solid var(--brand-600);border-radius:7px;padding:6px 12px;font-size:12px;font-weight:600;cursor:pointer">
                <x-icon name="check-circle" :size="13" /> Konfirmasi Langsung
            </button>
            <button type="button" id="tabBtnQr" onclick="switchKonfTab('qr')" class="btn btn-sm btn-outline" style="border-radius:7px;padding:6px 12px;font-size:12px;font-weight:600;cursor:pointer">
                <x-icon name="qr" :size="13" /> Scan QR Code (HP Karyawan)
            </button>
        </div>

        {{-- TAB 1: KONFIRMASI LANGSUNG OLEH TEKNISI --}}
        <div id="konfSectionDirect">
            <form method="post" id="formKonfirmasiTeknisi" action="">
                @csrf

                {{-- Searchable Dropdown PIC / Pengguna PC --}}
                <div class="field" style="margin-bottom:12px">
                    <label style="font-size:12px;font-weight:600;margin-bottom:4px;display:flex;justify-content:space-between">
                        <span>Nama PIC / Pengguna PC Saat Ini *</span>
                        <span style="font-size:11px;color:var(--brand-600);font-weight:500">Pilih dari Master Karyawan</span>
                    </label>
                    
                    <div class="searchable-combobox" id="comboKonfPic" data-placeholder="-- Cari nama karyawan pemakai PC --">
                        <button type="button" class="combo-trigger" onclick="toggleCombobox('comboKonfPic')" style="min-height:38px;padding:6px 12px;border-radius:8px;background:#fff;border:1px solid #cbd5e1">
                            <div class="combo-selected-text" id="selectedKonfPicText" style="font-size:12.5px;font-weight:600;color:#0f172a">
                                -- Cari nama karyawan pemakai PC --
                            </div>
                            <x-icon name="chevron-down" :size="15" class="combo-chev" />
                        </button>
                        <input type="hidden" name="data_karyawan_id" id="konfDataKaryawanId" value="">
                        <input type="hidden" name="nama_pic" id="konfNamaPic" value="">

                        <div class="combo-dropdown" style="z-index:300;border-radius:12px;box-shadow:0 16px 36px -4px rgba(15, 23, 42, 0.22)">
                            <div class="combo-search-wrap" style="padding:6px 10px;border-bottom:1px solid #f1f5f9">
                                <x-icon name="search" :size="14" class="combo-search-ico" />
                                <input type="text" class="combo-search-input" placeholder="Ketik nama karyawan atau NIK..." oninput="filterComboPic(this.value)" autocomplete="off" style="font-size:12px">
                            </div>
                            <div class="combo-list" id="listComboKonfPic" style="max-height:160px;overflow-y:auto">
                                @foreach($karyawanList as $k)
                                    <div class="combo-item" 
                                         id="pic-item-{{ $k->data_karyawan_id }}"
                                         data-id="{{ $k->data_karyawan_id }}"
                                         data-nama="{{ $k->nama_karyawan }}"
                                         data-nik="{{ $k->nomor_induk_karyawan }}"
                                         data-dept="{{ $k->departemen }}"
                                         data-title="{{ $k->nama_karyawan }} {{ $k->nomor_induk_karyawan }}"
                                         data-subtitle="{{ $k->departemen ?? 'Tanpa Dept' }}"
                                         onclick="selectKonfPic('{{ $k->data_karyawan_id }}', '{{ addslashes($k->nama_karyawan) }}', '{{ addslashes($k->departemen ?? '-') }}')">
                                        <div class="combo-item-text">
                                            <strong class="combo-item-title">{{ $k->nama_karyawan }}</strong>
                                            <small class="combo-item-sub">{{ $k->nomor_induk_karyawan }} &middot; {{ $k->departemen ?? 'Tanpa Dept' }}</small>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tanggal & Waktu Konfirmasi --}}
                <div class="form-grid" style="gap:10px;margin-bottom:12px">
                    <div class="field">
                        <label style="font-size:12px;font-weight:600;margin-bottom:4px">Waktu &amp; Tanggal Konfirmasi *</label>
                        <input type="datetime-local" name="tanggal_waktu_konfirmasi" id="konfTanggalWaktu" required style="font-size:12px;padding:6px 10px;border-radius:7px">
                    </div>
                    <div class="field">
                        <label style="font-size:12px;font-weight:600;margin-bottom:4px">Status Kesiapan Unit *</label>
                        <select name="kesiapan_unit" id="konfKesiapanUnit" required style="font-size:12px;padding:6px 10px;border-radius:7px">
                            <option value="tersedia">Unit Siap Diperiksa (Tersedia)</option>
                            <option value="tidak_tersedia">Unit Sedang Digunakan (Belum Siap)</option>
                        </select>
                    </div>
                </div>

                {{-- Catatan --}}
                <div class="field" style="margin-bottom:16px">
                    <label style="font-size:12px;font-weight:600;margin-bottom:4px">Catatan Teknisi (Opsional)</label>
                    <input type="text" name="catatan" id="konfCatatan" placeholder="Contoh: Dikonfirmasi langsung ke user di meja kerja..." style="font-size:12px;padding:7px 10px;border-radius:7px">
                </div>

                {{-- Actions --}}
                <div style="display:flex;justify-content:flex-end;gap:8px;border-top:1px solid #f1f5f9;padding-top:12px">
                    <button type="button" class="btn btn-outline" onclick="closeKonfirmasiModal()">Batal</button>
                    <button type="submit" class="btn" style="font-weight:600;padding:7px 14px;font-size:12.5px">
                        <x-icon name="check-circle" :size="15" />
                        <span>Konfirmasi &amp; Lanjut Isi Checksheet &rarr;</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- TAB 2: QR CODE UNTUK DIPINDAI KARYAWAN --}}
        <div id="konfSectionQr" style="display:none;text-align:center">
            <div style="background:#f8fafc;border:1px dashed #cbd5e1;border-radius:12px;padding:16px;margin:8px 0 14px">
                <div id="konfQrContainer" style="display:flex;justify-content:center;margin-bottom:10px"></div>
                <div><span class="code-pill" id="konfQrTokenPill" style="font-size:12.5px;font-weight:700">-</span></div>
            </div>

            <div style="display:flex;gap:6px;align-items:center;margin-bottom:12px">
                <input type="text" id="konfQrUrlInput" readonly style="flex:1;font-size:11.5px;padding:7px 10px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:7px;color:#334155" onclick="this.select()">
                <button type="button" class="btn btn-sm" onclick="copyKonfQrUrl()" style="padding:7px 12px;font-size:12px;border-radius:7px;cursor:pointer">
                    Salin Tautan
                </button>
                <a id="konfQrOpenLink" href="#" target="_blank" class="btn btn-sm btn-outline" style="padding:7px 12px;font-size:12px;border-radius:7px">
                    Buka Halaman
                </a>
            </div>

            <p style="font-size:11.5px;color:#64748b;margin:0 0 14px;line-height:1.5">
                Karyawan dapat memindai QR Code di atas menggunakan ponsel untuk mengonfirmasi jadwal secara mandiri tanpa memerlukan login ke sistem.
            </p>

            <div style="display:flex;justify-content:flex-end;border-top:1px solid #f1f5f9;padding-top:12px">
                <button type="button" class="btn btn-outline" onclick="closeKonfirmasiModal()">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- ======================================================== --}}
{{-- 2. MODAL POP-UP UBAH JADWAL (RESCHEDULE) --}}
{{-- ======================================================== --}}
<div id="modalReschedule" class="confirm-modal-backdrop" onclick="if(event.target === this) closeRescheduleModal()">
    <div class="confirm-modal-box" style="max-width:520px;text-align:left;padding:24px 26px">
        <form method="post" id="formReschedule" action="{{ route('preventive.reschedule.store') }}">
            @csrf
            <input type="hidden" name="jadwal_preventif_id" id="reschedJadwalId" value="">
            <input type="hidden" name="redirect_to" value="jadwal">

            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;border-bottom:1px solid #f1f5f9;padding-bottom:12px">
                <div style="display:flex;align-items:center;gap:10px">
                    <div style="width:38px;height:38px;border-radius:10px;background:#fef3c7;color:#b45309;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                        <x-icon name="calendar" :size="20" />
                    </div>
                    <div>
                        <h3 style="margin:0;font-size:15px;font-weight:700;color:#0f172a">Ubah / Ganti Jadwal Preventif</h3>
                        <p style="margin:2px 0 0;font-size:11.5px;color:#64748b">Tentukan tanggal pengganti dan pihak yang mengajukan perubahan</p>
                    </div>
                </div>
                <button type="button" onclick="closeRescheduleModal()" style="background:none;border:none;cursor:pointer;font-size:22px;color:#94a3b8;line-height:1">&times;</button>
            </div>

            {{-- Device info preview --}}
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 14px;margin-bottom:14px;display:flex;align-items:center;gap:12px">
                <div style="width:34px;height:34px;border-radius:8px;background:#e0f2fe;color:#0284c7;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                    <x-icon name="monitor" :size="18" />
                </div>
                <div style="flex:1">
                    <div style="font-size:13px;font-weight:700;color:#0f172a" id="reschedPcName">-</div>
                    <div style="font-size:11px;color:#64748b" id="reschedPcMeta">-</div>
                </div>
            </div>

            {{-- Tanggal Baru --}}
            <div class="field" style="margin-bottom:14px">
                <label style="font-size:12px;font-weight:600;margin-bottom:4px">Tanggal Rencana Baru (Pengganti) *</label>
                <input type="date" name="tanggal_pengganti" id="reschedTanggalPengganti" required style="font-size:12.5px;padding:8px 12px;border-radius:8px">
            </div>

            {{-- Pihak yang Mengajukan --}}
            <div class="field" style="margin-bottom:14px">
                <label style="font-size:12px;font-weight:600;margin-bottom:4px">Diajukan Oleh *</label>
                <div style="display:flex;gap:18px;align-items:center;margin-top:4px">
                    <label style="display:flex;align-items:center;gap:6px;font-size:12.5px;cursor:pointer">
                        <input type="radio" name="diajukan_oleh" value="karyawan" checked onchange="toggleDiajukanOleh(this.value)">
                        <span>Karyawan / PIC Pengguna</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:6px;font-size:12.5px;cursor:pointer">
                        <input type="radio" name="diajukan_oleh" value="teknisi" onchange="toggleDiajukanOleh(this.value)">
                        <span>Teknisi IT</span>
                    </label>
                </div>
            </div>

            {{-- Siapa Nama yang Mengajukan --}}
            <div class="field" style="margin-bottom:14px">
                <label style="font-size:12px;font-weight:600;margin-bottom:4px" id="labelNamaPengaju">Nama yang Mengajukan *</label>
                <input type="text" name="nama_pengaju" id="reschedNamaPengaju" required placeholder="Ketik nama karyawan / pemohon perubahan..." style="font-size:12.5px;padding:8px 12px;border-radius:8px">
            </div>

            {{-- Alasan Perubahan --}}
            <div class="field" style="margin-bottom:18px">
                <label style="font-size:12px;font-weight:600;margin-bottom:4px">Alasan Perubahan Jadwal *</label>
                <textarea name="alasan_perubahan" id="reschedAlasan" required placeholder="Contoh: Unit sedang digunakan untuk proses produksi / lembur..." style="font-size:12.5px;padding:8px 12px;border-radius:8px;height:70px"></textarea>
            </div>

            {{-- Actions --}}
            <div style="display:flex;justify-content:flex-end;gap:8px;border-top:1px solid #f1f5f9;padding-top:14px">
                <button type="button" class="btn btn-outline" onclick="closeRescheduleModal()">Batal</button>
                <button type="submit" class="btn btn-warning" style="font-weight:600;padding:8px 16px">
                    <x-icon name="calendar" :size="15" />
                    <span>Simpan Jadwal Baru</span>
                </button>
            </div>
        </form>
    </div>
</div>

@include('preventive.partials.modal-import-excel')
@endsection
