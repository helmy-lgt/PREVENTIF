@extends('layouts.app')

@section('content')
@php
    $u = auth()->user();
    $canAssetManage = $u && $u->canAccess('assets.manage');
    $canAssetDelete = $u && $u->canAccess('assets.delete');
    $canPenilaianView = $u && $u->canAccess('penilaian.view');
    $activeKategori = $activeKategori ?? null;
    $unitLabel = $activeKategori ?: 'Aset';
    $unitLower = strtolower($unitLabel);
    $unitIcon = $activeKategori === 'Laptop' ? 'laptop' : 'monitor';
    $baseRouteParams = $activeKategori ? ['kategori' => $activeKategori] : [];
    $crumbs = $activeKategori ? ['Operasional', ['Data Aset', route('assets.index')], $activeKategori] : ['Operasional', 'Data Aset'];
@endphp

<x-page-header :title="$activeKategori ? 'Data Aset ' . $activeKategori : 'Data Aset'" :crumbs="$crumbs">
    <x-slot:actions>
        @if($canAssetManage)
            <button type="button" class="btn btn-outline" onclick="openImportModal()"><x-icon name="upload" :size="15" />Import Excel</button>
        @endif
        <a class="btn btn-outline" href="{{ route('assets.export', request()->query()) }}"><x-icon name="download" :size="15" />Export Excel</a>
        @if($canPenilaianView)
            <a class="btn btn-outline" href="{{ route('assets.export.wp') }}" title="Unduh Lembar Perangkingan SPK Weighted Product (ISO 55001)"><x-icon name="calculator" :size="15" />Rekap WP (Excel)</a>
        @endif
        @if($canAssetManage)
            <a class="btn" href="{{ route('assets.create', $baseRouteParams) }}"><x-icon name="plus" :size="16" />Tambah {{ $unitLabel }}</a>
        @endif
    </x-slot:actions>
</x-page-header>

{{-- 4 Kartu Ringkasan Kondisi & Status Aset --}}
@php
    $curKondisi = request('kondisi');
@endphp
<div class="kpi-grid" style="grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));gap:14px;margin-bottom:18px">
    {{-- 1. Total --}}
    <a href="{{ route('assets.index', $baseRouteParams) }}" class="kpi" style="text-decoration:none;cursor:pointer;{{ empty($curKondisi) && !request('q') && !request('departemen') ? 'border-color:var(--brand-500);background:var(--brand-soft);' : '' }}">
        <span class="kpi-ico teal"><x-icon :name="$unitIcon" :size="22" /></span>
        <div>
            <div class="kpi-label">Total {{ $unitLabel }}</div>
            <div class="kpi-value">{{ $summary['total'] }}</div>
            <div class="kpi-note">Aktif</div>
        </div>
    </a>

    {{-- 2. Kondisi Prima --}}
    <a href="{{ route('assets.index', array_merge($baseRouteParams, ['kondisi' => 'prima'])) }}" class="kpi" style="text-decoration:none;cursor:pointer;{{ $curKondisi === 'prima' ? 'border-color:var(--ok);background:var(--ok-soft);' : '' }}">
        <span class="kpi-ico green"><x-icon name="check-circle" :size="22" /></span>
        <div>
            <div class="kpi-label">Kondisi Prima</div>
            <div class="kpi-value" style="color:var(--ok)">{{ $summary['prima'] }}</div>
            <div class="kpi-note up">Normal</div>
        </div>
    </a>

    {{-- 3. Belum Diperiksa --}}
    <a href="{{ route('assets.index', array_merge($baseRouteParams, ['kondisi' => 'belum_diperiksa'])) }}" class="kpi" style="text-decoration:none;cursor:pointer;{{ $curKondisi === 'belum_diperiksa' ? 'border-color:#0284c7;background:#f0f9ff;' : '' }}">
        <span class="kpi-ico blue"><x-icon name="clock" :size="22" /></span>
        <div>
            <div class="kpi-label">Belum Diperiksa</div>
            <div class="kpi-value" style="color:#0284c7">{{ $summary['belum_diperiksa'] }}</div>
            <div class="kpi-note">Menunggu jadwal</div>
        </div>
    </a>

    {{-- 4. Tidak Aktif --}}
    <a href="{{ route('assets.index', array_merge($baseRouteParams, ['kondisi' => 'tidak_aktif'])) }}" class="kpi" style="text-decoration:none;cursor:pointer;{{ $curKondisi === 'tidak_aktif' ? 'border-color:#64748b;background:#f8fafc;' : '' }}">
        <span class="kpi-ico" style="background:#fee2e2;color:#dc2626"><x-icon name="power" :size="22" /></span>
        <div>
            <div class="kpi-label">Tidak Aktif</div>
            <div class="kpi-value" style="color:#dc2626">{{ $summary['afkir'] + $summary['perlu_pantauan'] }}</div>
            <div class="kpi-note warn">Nonaktif</div>
        </div>
    </a>
</div>

<div class="panel">
    <div class="panel-toolbar">
        <form class="filters" method="get" action="{{ route('assets.index') }}" style="display:flex;align-items:center;gap:10px;flex-wrap:nowrap;overflow-x:auto">
            @if($activeKategori)
                <input type="hidden" name="kategori" value="{{ $activeKategori }}">
            @endif
            <div class="field-inline" style="flex:1 1 auto;min-width:240px">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode, nama {{ $unitLower }}, PIC, departemen…">
            </div>

            <select name="kondisi" onchange="this.form.submit()" style="width:auto;min-width:160px">
                <option value="">Semua status</option>
                <option value="prima" {{ request('kondisi') === 'prima' ? 'selected' : '' }}>Kondisi Prima</option>
                <option value="belum_diperiksa" {{ request('kondisi') === 'belum_diperiksa' ? 'selected' : '' }}>Belum Diperiksa</option>
                <option value="perlu_pantauan" {{ request('kondisi') === 'perlu_pantauan' ? 'selected' : '' }}>Perlu Pantauan</option>
                <option value="tidak_aktif" {{ in_array(request('kondisi'), ['tidak_aktif', 'afkir']) ? 'selected' : '' }}>Tidak Aktif</option>
            </select>

            <select name="departemen" onchange="this.form.submit()" style="width:auto;min-width:160px">
                <option value="">Semua departemen</option>
                @foreach($departemenList ?? [] as $dept)
                    <option value="{{ $dept }}" {{ request('departemen') === $dept ? 'selected' : '' }}>{{ $dept }}</option>
                @endforeach
            </select>

            <button class="btn" type="submit"><x-icon name="filter" :size="15" />Terapkan</button>
            @if($canAssetDelete)
                <button type="button" id="bulkDeleteBtn" class="btn btn-danger" onclick="submitBulkDelete()" style="display:none;padding:7px 12px;font-size:12.5px;gap:6px;white-space:nowrap">
                    <x-icon name="trash" :size="15" />Hapus (<span id="bulkCount">0</span>)
                </button>
            @endif
            @if(request()->anyFilled(['q', 'kondisi', 'departemen', 'status_penggunaan', 'status_pc', 'perlu_peremajaan', 'per_page']))
                <a class="btn btn-outline" href="{{ route('assets.index', $baseRouteParams) }}">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table style="width:100%;table-layout:auto">
            <thead style="white-space:nowrap">
                <tr>
                    @if($canAssetDelete)
                        <th style="width:40px;text-align:center">
                            <input type="checkbox" id="selectAllCheckbox" class="table-checkbox" onclick="toggleSelectAll(this)" title="Pilih Semua {{ $unitLabel }}">
                        </th>
                    @endif
                    <th style="width:170px;white-space:nowrap">Kode {{ $activeKategori === 'Laptop' ? 'Laptop' : 'PC' }}</th>
                    <th>Perangkat</th>
                    <th>PIC &amp; Departemen</th>
                    <th style="width:170px;white-space:nowrap">Tanggal Masuk</th>
                    <th style="width:170px">Status &amp; Kondisi</th>
                    <th class="t-right w-1" style="width:110px">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($assets as $asset)
                @php
                    $kondisi = $asset->kondisi_preventif;
                    $namaBersih = trim((string) $asset->nama_pc);
                    if (strcasecmp($namaBersih, 'RAKITAN RAKITAN') === 0 || strcasecmp($namaBersih, 'PC Rakitan Workstation') === 0 || empty($namaBersih)) {
                        $namaBersih = 'PC Rakitan';
                    }
                    $hasRelasi = $asset->hasForeignRelations();
                    $totalRelasi = $asset->totalForeignRelationsCount();
                    $brandParts = [];
                    if ($asset->merek && !in_array(strtoupper(trim($asset->merek)), ['RAKITAN', 'WORKSTATION', '-'])) {
                        $brandParts[] = e($asset->merek);
                    }
                    if ($asset->model && !in_array(strtoupper(trim($asset->model)), ['RAKITAN', 'WORKSTATION', '-'])) {
                        $brandParts[] = e($asset->model);
                    }
                    $brandSubtitle = implode(' &middot; ', $brandParts);
                @endphp
                <tr>
                    @if($canAssetDelete)
                        <td style="text-align:center">
                            <input type="checkbox" class="table-checkbox row-checkbox" value="{{ $asset->data_pc_id }}" data-kode="{{ $asset->kode_inventaris }}" data-relasi="{{ $totalRelasi }}" onclick="updateBulkState()">
                        </td>
                    @endif
                    <td class="nowrap" style="white-space:nowrap">
                        <span class="mono" style="font-weight:700;color:var(--brand-700);font-size:13px">{{ $asset->kode_inventaris }}</span>
                    </td>
                    <td>
                        <div class="cell">
                            <span class="cell-icon"><x-icon :name="strcasecmp((string) $asset->kategori, 'Laptop') === 0 ? 'laptop' : 'monitor'" :size="18" /></span>
                            <div class="cell-text">
                                <strong>{{ $namaBersih }}</strong>
                                @if(!empty($brandSubtitle))
                                    <small style="color:var(--muted)">{!! $brandSubtitle !!}</small>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>
                        <div style="font-weight:700;color:var(--ink-1);font-size:13.5px">
                            {{ $asset->karyawan?->nama_karyawan ?? ($asset->pic_pengguna ?: 'Belum ditentukan') }}
                        </div>
                        <div style="font-size:12px;color:var(--muted);margin-top:2px;display:flex;align-items:center;gap:4px;flex-wrap:wrap">
                            <span>{{ $asset->departemen ?: ($asset->karyawan?->departemen ?: '-') }}</span>
                            @php
                                $subDept = $asset->sub_departemen ?: $asset->karyawan?->sub_departemen;
                            @endphp
                            @if($subDept)
                                <span class="badge badge-neutral plain" style="font-size:10px;padding:1px 5px;font-weight:600">{{ $subDept }}</span>
                            @endif
                        </div>
                    </td>
                    <td class="nowrap" style="white-space:nowrap">
                        <div style="font-weight:600;color:var(--ink-1);font-size:13px">
                            {{ $asset->created_at ? $asset->created_at->translatedFormat('d M Y') : '-' }}
                        </div>
                        <div style="font-size:11px;color:var(--muted);margin-top:2px;display:flex;align-items:center;gap:4px">
                            <x-icon name="user-check" :size="11" />{{ $asset->dibuat_oleh ?: 'Admin IT' }}
                        </div>
                    </td>
                    <td>
                        <span class="badge {{ $kondisi['badge'] }}" style="display:inline-flex;align-items:center;gap:6px;font-size:11.5px;padding:3.5px 9px">
                            <x-icon :name="$kondisi['icon']" :size="13" />
                            <span>{{ $kondisi['label'] }}</span>
                        </span>
                    </td>
                    <td class="w-1">
                        <div class="row-actions">
                            <a class="icon-btn" href="{{ route('assets.show', $asset) }}" title="Detail &amp; QR"><x-icon name="eye" :size="16" /></a>
                            @if($canAssetManage)
                                <a class="icon-btn" href="{{ route('assets.edit', $asset) }}" title="Edit"><x-icon name="edit" :size="16" /></a>
                            @endif
                            @if($canAssetDelete)
                                <form method="post" action="{{ route('assets.destroy', $asset) }}">
                                    @csrf @method('DELETE')
                                    @php
                                        $confirmMsg = $totalRelasi > 0
                                            ? "Hapus komputer {$asset->kode_inventaris}? Komputer ini memiliki {$totalRelasi} data riwayat (jadwal/pemeriksaan). Menghapus komputer ini juga akan membersihkan riwayat terkait secara aman."
                                            : "Hapus data komputer {$asset->kode_inventaris}?";
                                    @endphp
                                    <button class="icon-btn danger" type="submit" title="Hapus Komputer" onclick="return simaitConfirmForm(event, '{{ $confirmMsg }}', 'Hapus Komputer', 'Ya, Hapus', 'danger')">
                                        <x-icon name="trash" :size="16" />
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $canAssetDelete ? 7 : 6 }}">
                        <div class="empty" style="padding:24px 0">
                            <div class="empty-ico"><x-icon :name="$unitIcon" :size="24" /></div>
                            <strong>Belum ada data {{ $unitLower }}</strong>
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="panel-foot">
        {{ $assets->links('pagination.simait') }}
    </div>
</div>

{{-- Modal Import Excel --}}
<div id="importModal" class="category-modal-backdrop" onclick="if(event.target === this) closeImportModal()">
    <div class="category-modal-box" style="max-width:520px;padding:24px 26px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
            <h3 style="margin:0;font-size:17px;font-weight:700;color:#111827">Import Data {{ $unitLabel }} (Excel)</h3>
            <button type="button" onclick="closeImportModal()" class="icon-btn" style="border:0"><x-icon name="x" :size="18" /></button>
        </div>
        <p style="font-size:13px;color:#6b7280;margin:0 0 16px;line-height:1.5">
            Unggah file spreadsheet Excel (.xlsx / .xls) data aset. <strong>Kode Inventaris dibuat otomatis oleh sistem</strong>. Kolom dengan warna <strong style="color:#047857">Hijau (* Wajib)</strong> harus diisi, sedangkan kolom <strong style="color:#475569">Abu-abu (Opsional)</strong> dapat dikosongkan.
        </p>

        <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:12px 14px;margin-bottom:18px;display:flex;align-items:center;justify-content:space-between;gap:12px">
            <span style="font-size:12.5px;color:#166534;font-weight:500">Format belum siap? Unduh template resmi:</span>
            <a href="{{ route('assets.template') }}" class="btn btn-sm btn-outline" style="border-color:#86efac;color:#15803d;background:#ffffff">
                <x-icon name="download" :size="13" />Template Excel
            </a>
        </div>

        <form method="post" action="{{ route('assets.import') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="current_kategori" value="{{ $activeKategori }}">
            <div class="field" style="margin-bottom:20px">
                <label style="font-weight:600">Pilih Berkas Excel (.xlsx / .xls) *</label>
                <input type="file" name="file_excel" accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" required style="border:1px dashed #cbd5e1;padding:10px;background:#f8fafc;border-radius:10px;width:100%">
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end">
                <button type="button" class="btn btn-outline" onclick="closeImportModal()">Batal</button>
                <button type="submit" class="btn"><x-icon name="upload" :size="15" />Mulai Import Excel</button>
            </div>
        </form>
    </div>
</div>

{{-- Hidden Form Submit Bulk Delete --}}
<form id="bulkDeleteForm" method="post" action="{{ route('assets.bulk') }}" style="display:none">
    @csrf
    <input type="hidden" name="bulk_action" value="delete">
    <input type="hidden" name="current_kategori" value="{{ $activeKategori }}">
    <div id="bulkIdsContainer"></div>
</form>

<script>
function openImportModal() {
    const modal = document.getElementById('importModal');
    if (modal) {
        modal.classList.add('open');
    }
}

function closeImportModal() {
    const modal = document.getElementById('importModal');
    if (modal) {
        modal.classList.remove('open');
    }
}

function toggleSelectAll(master) {
    const checkboxes = document.querySelectorAll('.row-checkbox');
    checkboxes.forEach(cb => cb.checked = master.checked);
    updateBulkState();
}

function updateBulkState() {
    const checked = document.querySelectorAll('.row-checkbox:checked');
    const deleteBtn = document.getElementById('bulkDeleteBtn');
    const countText = document.getElementById('bulkCount');
    const master = document.getElementById('selectAllCheckbox');
    const totalRows = document.querySelectorAll('.row-checkbox').length;

    if (countText) {
        countText.textContent = checked.length;
    }

    if (deleteBtn) {
        deleteBtn.disabled = checked.length === 0;
        deleteBtn.style.display = checked.length > 0 ? 'inline-flex' : 'none';
    }

    if (master) {
        master.disabled = totalRows === 0;
        master.checked = (checked.length === totalRows && totalRows > 0);
        master.indeterminate = (checked.length > 0 && checked.length < totalRows);
    }
}

document.addEventListener('DOMContentLoaded', updateBulkState);

function submitBulkDelete() {
    const checked = document.querySelectorAll('.row-checkbox:checked');
    if (checked.length === 0) return;

    let hasRelations = false;
    checked.forEach(cb => {
        if (parseInt(cb.getAttribute('data-relasi') || '0', 10) > 0) {
            hasRelations = true;
        }
    });

    const msg = hasRelations
        ? `Apakah Anda yakin ingin menghapus ${checked.length} data komputer yang dipilih? Seluruh riwayat jadwal dan pemeriksaan terkait akan dibersihkan dari sistem secara aman.`
        : `Apakah Anda yakin ingin menghapus ${checked.length} data komputer yang dipilih?`;

    simaitConfirm({
        title: 'Hapus Data Komputer',
        message: msg,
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
</script>
@endsection
