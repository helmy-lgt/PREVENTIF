@extends('layouts.app')

@section('content')
<x-page-header title="Data Karyawan" :crumbs="['Master', 'Karyawan']">
    <x-slot:actions>
        <button type="button" class="btn btn-outline" onclick="openImportModal()"><x-icon name="upload" :size="15" />Import Excel</button>
        <a class="btn btn-outline" href="{{ route('karyawan.export', request()->query()) }}"><x-icon name="download" :size="15" />Export Excel</a>
        <a class="btn" href="{{ route('karyawan.create') }}"><x-icon name="plus" :size="16" />Tambah Karyawan</a>
    </x-slot:actions>
</x-page-header>

<div class="kpi-grid">
    <div class="kpi"><span class="kpi-ico teal"><x-icon name="users" :size="24" /></span><div><div class="kpi-label">Total Karyawan</div><div class="kpi-value">{{ $stats['total'] }}</div><div class="kpi-note">Terdaftar di SIMAIT</div></div></div>
    <div class="kpi"><span class="kpi-ico green"><x-icon name="user-check" :size="24" /></span><div><div class="kpi-label">Karyawan Aktif</div><div class="kpi-value">{{ $stats['aktif'] }}</div><div class="kpi-note up">Status aktif bekerja</div></div></div>
    <div class="kpi"><span class="kpi-ico blue"><x-icon name="monitor" :size="24" /></span><div><div class="kpi-label">Pemegang Aset PC</div><div class="kpi-value">{{ $stats['pemegang_pc'] }}</div><div class="kpi-note">Memiliki perangkat</div></div></div>
    <div class="kpi"><span class="kpi-ico amber"><x-icon name="building" :size="24" /></span><div><div class="kpi-label">Unit Departemen</div><div class="kpi-value">{{ $stats['departemen'] }}</div><div class="kpi-note">Departemen terdaftar</div></div></div>
</div>

<div class="panel">
    <div class="panel-toolbar">
        <form class="filters" method="get" action="{{ route('karyawan.index') }}">
            <div class="field-inline">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari NIK, nama, jabatan, lokasi, telepon…">
            </div>
            <select name="departemen" style="min-width:140px;max-width:165px">
                <option value="">Semua departemen</option>
                @foreach($departemenList as $dep)
                    @php
                        $val = is_array($dep) ? $dep['kode'] : $dep;
                        $nama = is_array($dep) ? ($dep['nama'] ?? '') : '';
                        $selected = (request('departemen') == $val) || (request('departemen') && request('departemen') == $nama);
                    @endphp
                    <option value="{{ $val }}" title="{{ $nama ? $val . ' — ' . $nama : $val }}" {{ $selected ? 'selected' : '' }}>{{ $val }}</option>
                @endforeach
            </select>
            <select name="status_karyawan">
                <option value="">Semua status</option>
                <option value="aktif" {{ request('status_karyawan') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="tidak_aktif" {{ request('status_karyawan') === 'tidak_aktif' ? 'selected' : '' }}>Tidak aktif</option>
            </select>
            <button class="btn" type="submit"><x-icon name="filter" :size="15" />Terapkan</button>
            <button type="button" id="bulkDeleteBtn" class="btn btn-danger" disabled onclick="submitBulkDelete()">
                <x-icon name="trash" :size="15" />Hapus (<span id="bulkCount">0</span>)
            </button>
            @if(request('q') || request('departemen') || request('status_karyawan') || request('per_page'))
                <a class="btn btn-outline" href="{{ route('karyawan.index') }}">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:40px;text-align:center">
                        <input type="checkbox" id="selectAllCheckbox" class="table-checkbox" onclick="toggleSelectAll(this)" title="Pilih Semua">
                    </th>
                    <th>Karyawan</th>
                    <th>NIK</th>
                    <th>Departemen &amp; Lokasi</th>
                    <th>Sub Dept</th>
                    <th class="t-center">PC</th>
                    <th>Status</th>
                    <th class="t-right w-1">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($karyawans as $k)
                <tr>
                    <td style="text-align:center">
                        <input type="checkbox" class="table-checkbox row-checkbox" value="{{ $k->data_karyawan_id }}" onclick="updateBulkState()">
                    </td>
                    <td>
                        <div class="cell">
                            <x-avatar :name="$k->nama_karyawan" :size="38" />
                            <div class="cell-text"><strong>{{ $k->nama_karyawan }}</strong><small>{{ $k->jabatan ?: 'Staf' }}</small></div>
                        </div>
                    </td>
                    <td><a href="{{ route('karyawan.show', $k) }}" class="code-pill">{{ $k->nomor_induk_karyawan }}</a></td>
                    <td>
                        <div class="cell-text">
                            <strong style="font-weight:600">{{ $k->departemenRelasi?->kode_departemen ?: ($k->departemen ?: '-') }}</strong>
                            <small>{{ $k->lokasi_kerja ?: ($k->departemenRelasi?->nama_departemen ?: '-') }}</small>
                        </div>
                    </td>
                    <td>
                        @if(!empty($k->sub_departemen))
                            <span class="badge badge-neutral plain" style="font-weight:600;font-size:12px;background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:3px 9px;border-radius:6px">{{ $k->sub_departemen }}</span>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td class="t-center">
                        @if($k->data_pc_count > 0)<span class="badge badge-info plain">{{ $k->data_pc_count }} unit</span>@else<span class="muted">—</span>@endif
                    </td>
                    <td><span class="badge {{ $k->status_karyawan === 'aktif' ? 'badge-success' : 'badge-danger' }}">{{ $k->status_karyawan === 'aktif' ? 'Aktif' : 'Tidak aktif' }}</span></td>
                    <td class="w-1">
                        <div class="row-actions">
                            <a class="icon-btn" href="{{ route('karyawan.show', $k) }}" title="Detail"><x-icon name="eye" :size="16" /></a>
                            <a class="icon-btn" href="{{ route('karyawan.edit', $k) }}" title="Edit"><x-icon name="edit" :size="16" /></a>
                            <form method="post" action="{{ route('karyawan.destroy', $k) }}">
                                @csrf @method('DELETE')
                                <button class="icon-btn {{ $k->status_karyawan === 'aktif' ? 'danger' : 'ok' }}" type="submit" title="{{ $k->status_karyawan === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}" onclick="return simaitConfirmForm(event, 'Ubah status aktif karyawan ini?', 'Ubah Status Karyawan', 'Ya, Ubah', 'warning')"><x-icon name="power" :size="16" /></button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty"><div class="empty-ico"><x-icon name="users" :size="26" /></div><strong>Tidak ada karyawan ditemukan</strong>Ubah kata kunci atau tambahkan karyawan baru.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="panel-foot">
        {{ $karyawans->links('pagination.simait') }}
    </div>
</div>

{{-- Modal Import Excel Karyawan --}}
<div id="importModal" class="category-modal-backdrop" onclick="if(event.target === this) closeImportModal()">
    <div class="category-modal-box" style="max-width:520px;padding:24px 26px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
            <h3 style="margin:0;font-size:17px;font-weight:700;color:#111827">Import Data Karyawan (Excel)</h3>
            <button type="button" onclick="closeImportModal()" class="icon-btn" style="border:0"><x-icon name="x" :size="18" /></button>
        </div>
        <p style="font-size:13px;color:#6b7280;margin:0 0 16px;line-height:1.5">
            Unggah file spreadsheet Excel (.xlsx / .xls) data karyawan. <strong>NIK dibuat otomatis oleh sistem</strong>. Kolom wajib pada template: <strong>Nama Karyawan</strong>, <strong>Departemen</strong>, dan <strong>Tanggal Masuk</strong>.
        </p>

        <div style="background:var(--brand-soft);border:1px solid var(--brand-200);border-radius:10px;padding:12px 14px;margin-bottom:18px;display:flex;align-items:center;justify-content:space-between;gap:12px">
            <span style="font-size:12.5px;color:var(--brand-700);font-weight:600">Format belum siap? Unduh template resmi:</span>
            <a href="{{ route('karyawan.template') }}" class="btn btn-sm btn-outline" style="border-color:var(--brand-200);color:var(--brand);background:#ffffff">
                <x-icon name="download" :size="13" />Template Excel
            </a>
        </div>

        <form method="post" action="{{ route('karyawan.import') }}" enctype="multipart/form-data">
            @csrf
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
<form id="bulkDeleteForm" method="post" action="{{ route('karyawan.bulk') }}" style="display:none">
    @csrf
    <input type="hidden" name="bulk_action" value="delete">
    <div id="bulkIdsContainer"></div>
</form>

<script>
function openImportModal() { document.getElementById('importModal').classList.add('open'); }
function closeImportModal() { document.getElementById('importModal').classList.remove('open'); }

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
        title: 'Hapus Data Karyawan',
        message: `Apakah Anda yakin ingin menghapus ${checked.length} data karyawan yang dipilih?`,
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
