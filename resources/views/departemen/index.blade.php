@extends('layouts.app')

@section('content')
<x-page-header title="Data Departemen" :crumbs="['Master', 'Departemen']">
    <x-slot:actions>
        <button type="button" class="btn" onclick="openCreateDeptModal()"><x-icon name="plus" :size="16" />Tambah Departemen</button>
    </x-slot:actions>
</x-page-header>

<div class="panel">
    <div class="panel-toolbar">
        <form class="filters" method="get" action="{{ route('departemen.index') }}">
            <div class="field-inline">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode, nama departemen, sub departemen…">
            </div>
            <select name="status">
                <option value="">Semua status</option>
                <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="tidak_aktif" {{ request('status') === 'tidak_aktif' ? 'selected' : '' }}>Tidak aktif</option>
            </select>
            <button class="btn" type="submit"><x-icon name="filter" :size="15" />Terapkan</button>
            <button type="button" id="bulkDeleteBtn" class="btn btn-danger" disabled onclick="submitBulkDelete()">
                <x-icon name="trash" :size="15" />Hapus (<span id="bulkCount">0</span>)
            </button>
            @if(request('q') || request('status') || request('per_page'))
                <a class="btn btn-outline" href="{{ route('departemen.index') }}">Reset</a>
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
                    <th style="width:120px">Kode</th>
                    <th>Nama Departemen</th>
                    <th>Sub Departemen</th>
                    <th class="t-center" style="width:140px">Jumlah Karyawan</th>
                    <th>Status</th>
                    <th class="t-right w-1">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($departemens as $dept)
                <tr>
                    <td style="text-align:center">
                        <input type="checkbox" class="table-checkbox row-checkbox" value="{{ $dept->data_departemen_id }}" onclick="updateBulkState()">
                    </td>
                    <td>
                        <span class="code-pill" style="font-weight:700;color:var(--brand-700);background:var(--brand-soft);border-color:var(--brand-200)">
                            {{ $dept->kode_departemen }}
                        </span>
                    </td>
                    <td>
                        <div class="cell">
                            <span class="cell-icon"><x-icon name="building" :size="18" /></span>
                            <div class="cell-text">
                                <strong style="font-weight:650">{{ $dept->nama_departemen }}</strong>
                            </div>
                        </div>
                    </td>
                    <td>
                        @php
                            $subDepts = array_filter(array_map('trim', explode(',', (string) $dept->keterangan)));
                        @endphp
                        @if(count($subDepts) > 0)
                            <div style="display:flex;flex-wrap:wrap;gap:5px">
                                @foreach($subDepts as $sub)
                                    <span class="badge badge-neutral plain" style="font-size:11.5px;font-weight:600">{{ $sub }}</span>
                                @endforeach
                            </div>
                        @else
                            <span style="font-size:13px;color:var(--muted)">—</span>
                        @endif
                    </td>
                    <td class="t-center">
                        <span class="badge badge-neutral plain" style="font-weight:600">
                            {{ $dept->karyawan_count }} Karyawan
                        </span>
                    </td>
                    <td>
                        <span class="badge {{ $dept->statusBadgeClass() }}">
                            {{ $dept->statusLabel() }}
                        </span>
                    </td>
                    <td class="w-1">
                        <div class="row-actions">
                            <button
                                type="button"
                                class="icon-btn"
                                title="Edit Departemen"
                                data-update-url="{{ route('departemen.update', $dept) }}"
                                data-nama="{{ $dept->nama_departemen }}"
                                data-kode="{{ $dept->kode_departemen }}"
                                data-sub="{{ $dept->keterangan }}"
                                onclick="openEditDeptModal(this)">
                                <x-icon name="edit" :size="16" />
                            </button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <div class="empty">
                            <div class="empty-ico"><x-icon name="building" :size="26" /></div>
                            <strong>Belum ada data departemen</strong>
                            Tambahkan divisi atau departemen baru untuk mengelola struktur perusahaan.
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="panel-foot">
        {{ $departemens->links('pagination.simait') }}
    </div>
</div>

{{-- Modal Pop-up Tambah / Edit Departemen --}}
<div id="deptFormModal" class="confirm-modal-backdrop" onclick="if(event.target === this) closeDeptModal()">
    <div style="background:#ffffff;border-radius:22px;width:100%;max-width:540px;padding:28px 30px 24px;box-shadow:0 25px 50px -12px rgba(15,23,42,0.25);text-align:left;animation:confirmPopIn 0.2s cubic-bezier(0.16, 1, 0.3, 1)">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px">
            <h3 style="margin:0;font-size:20px;font-weight:800;color:#0f172a;letter-spacing:-0.02em;display:flex;align-items:center;gap:10px">
                <x-icon name="building" :size="22" style="color:#0f172a" />
                <span id="deptModalTitle">Tambah Departemen Baru</span>
            </h3>
            <button type="button" onclick="closeDeptModal()" style="width:38px;height:38px;border-radius:50%;background:#f1f5f9;border:none;display:inline-flex;align-items:center;justify-content:center;color:#334155;cursor:pointer">
                <x-icon name="x" :size="18" />
            </button>
        </div>

        <form id="deptModalForm" method="post" action="{{ route('departemen.store') }}">
            @csrf
            <input type="hidden" name="_method" id="deptModalMethod" value="POST">

            <div style="margin-bottom:20px">
                <label style="display:block;font-size:13.5px;font-weight:700;color:#0f172a;margin-bottom:8px">
                    Nama Departemen <span style="color:#ef4444">*</span>
                </label>
                <input
                    type="text"
                    name="nama_departemen"
                    id="deptNamaInput"
                    placeholder="Contoh: INFORMATION TECHNOLOGY, PRODUKSI, HRD"
                    style="width:100%;height:48px;padding:0 18px;border:1.5px solid #cbd5e1;border-radius:16px;font-size:14px;color:#0f172a;background:#fff;outline:none"
                    required>
            </div>

            <div style="margin-bottom:20px">
                <label style="display:block;font-size:13.5px;font-weight:700;color:#0f172a;margin-bottom:8px">
                    Kode Singkatan (2-5 Karakter) <span style="color:#ef4444">*</span>
                </label>
                <input
                    type="text"
                    name="kode_departemen"
                    id="deptKodeInput"
                    maxlength="10"
                    placeholder="CONTOH: IT, PROD, HRD"
                    style="width:100%;height:48px;padding:0 18px;border:1.5px solid #cbd5e1;border-radius:16px;font-size:14px;font-family:'JetBrains Mono',monospace;letter-spacing:0.06em;text-transform:uppercase;color:#0f172a;background:#fff;outline:none"
                    required>
                <div style="font-size:12.5px;color:#64748b;margin-top:7px">
                    Kode singkatan digunakan sebagai pengenal unik pada sistem dan kode aset.
                </div>
            </div>

            <div style="margin-bottom:26px">
                <label style="display:block;font-size:13.5px;font-weight:700;color:#0f172a;margin-bottom:8px">
                    Sub Departemen Awal <span style="font-weight:400;color:#64748b">(Opsional, pisahkan koma)</span>
                </label>
                <input
                    type="text"
                    name="sub_departemen"
                    id="deptSubInput"
                    placeholder="Contoh: STAMPING, WELDING, MACHINING"
                    style="width:100%;height:48px;padding:0 18px;border:1.5px solid #cbd5e1;border-radius:16px;font-size:14px;color:#0f172a;background:#fff;outline:none">
                <div style="font-size:12.5px;color:#64748b;margin-top:7px">
                    Jika departemen memiliki beberapa bagian cabang operasional.
                </div>
            </div>

            <div style="border-top:1px solid #f1f5f9;padding-top:18px;display:flex;align-items:center;justify-content:flex-end;gap:12px">
                <button
                    type="button"
                    onclick="closeDeptModal()"
                    style="background:#ffffff;color:#0f172a;border:1.5px solid #cbd5e1;border-radius:14px;height:46px;padding:0 24px;font-size:14px;font-weight:700;cursor:pointer">
                    Batal
                </button>
                <button
                    type="submit"
                    style="background:var(--brand-600);color:#ffffff;border:none;border-radius:14px;height:46px;padding:0 24px;font-size:14px;font-weight:700;display:inline-flex;align-items:center;gap:10px;cursor:pointer;box-shadow:0 4px 12px rgba(79,70,229,0.24)">
                    <x-icon name="save" :size="17" />
                    <span>Simpan Departemen</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Hidden Form Submit Bulk Delete --}}
<form id="bulkDeleteForm" method="post" action="{{ route('departemen.bulk') }}" style="display:none">
    @csrf
    <input type="hidden" name="bulk_action" value="delete">
    <div id="bulkIdsContainer"></div>
</form>

<script>
function openCreateDeptModal() {
    document.getElementById('deptModalTitle').textContent = 'Tambah Departemen Baru';
    document.getElementById('deptModalForm').action = "{{ route('departemen.store') }}";
    document.getElementById('deptModalMethod').value = 'POST';
    document.getElementById('deptNamaInput').value = '';
    document.getElementById('deptKodeInput').value = '';
    document.getElementById('deptSubInput').value = '';
    document.getElementById('deptFormModal').classList.add('open');
    setTimeout(() => document.getElementById('deptNamaInput')?.focus(), 50);
}

function openEditDeptModal(btn) {
    document.getElementById('deptModalTitle').textContent = 'Edit Data Departemen';
    document.getElementById('deptModalForm').action = btn.dataset.updateUrl;
    document.getElementById('deptModalMethod').value = 'PUT';
    document.getElementById('deptNamaInput').value = btn.dataset.nama || '';
    document.getElementById('deptKodeInput').value = btn.dataset.kode || '';
    document.getElementById('deptSubInput').value = btn.dataset.sub || '';
    document.getElementById('deptFormModal').classList.add('open');
    setTimeout(() => document.getElementById('deptNamaInput')?.focus(), 50);
}

function closeDeptModal() {
    document.getElementById('deptFormModal')?.classList.remove('open');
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
        title: 'Hapus Data Departemen',
        message: `Apakah Anda yakin ingin menghapus ${checked.length} data departemen yang dipilih?`,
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
