@extends('layouts.app')

@section('content')
<style>
.perm-switch {
    position: relative;
    display: inline-flex;
    align-items: center;
    cursor: pointer;
    user-select: none;
}
.perm-switch input {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
}
.perm-slider {
    width: 42px;
    height: 24px;
    background: #cbd5e1;
    border-radius: 999px;
    position: relative;
    transition: background .18s ease;
    display: inline-block;
}
.perm-slider::after {
    content: '';
    position: absolute;
    top: 3px;
    left: 3px;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: #ffffff;
    box-shadow: 0 1px 3px rgba(15, 23, 42, .22);
    transition: transform .18s ease;
}
.perm-switch input:checked + .perm-slider {
    background: var(--brand-600);
}
.perm-switch input:checked + .perm-slider::after {
    transform: translateX(18px);
}
.perm-switch input:disabled + .perm-slider {
    opacity: .55;
    cursor: not-allowed;
}
.perm-group-row td {
    background: #f8fafc;
    font-size: 11.5px;
    font-weight: 800;
    letter-spacing: .05em;
    text-transform: uppercase;
    color: #475569;
    padding: 9px 16px;
}
</style>

@php
    $currentUser = auth()->user();
    $isViewerAdmin = $currentUser?->isAdministrator() ?? false;
@endphp

<x-page-header title="Pengaturan Sistem" :crumbs="['Sistem', 'Pengaturan']" />

{{-- 1. MANAJEMEN AKUN PENGGUNA --}}
<div class="panel" style="margin-bottom:24px">
    <div class="panel-head">
        <div>
            <div class="panel-title"><span class="tico"><x-icon name="key" :size="16" /></span>Manajemen Akun Pengguna</div>
            <div class="panel-desc">Akun operasional terdiri dari Koor IT dan Teknisi IT. Akun Administrator dikunci permanen.</div>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
            <span class="badge badge-neutral plain" style="font-weight:700">{{ $akunList->count() }} Akun Terdaftar</span>
            <button type="button" class="btn btn-sm" onclick="openAkunModal()">
                <x-icon name="plus" :size="15" />Tambah Akun Baru
            </button>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Pengguna</th>
                    <th>Tipe Akun / Kepegawaian</th>
                    <th>Peran Sistem</th>
                    <th>Status</th>
                    <th>Terakhir Masuk</th>
                    <th class="t-right w-1">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @foreach($akunList as $a)
                @php
                    $isProtectedAdmin = $a->isProtectedAdmin();
                    $isSelf = auth()->check() && auth()->user()->username === $a->nama_pengguna;
                @endphp
                <tr>
                    <td>
                        <div class="cell">
                            <x-avatar :name="$a->nama_lengkap" :size="36" />
                            <div class="cell-text">
                                <strong style="font-size:13px">{{ $a->nama_lengkap }}</strong>
                                <small class="mono" style="color:var(--brand-700)">{{ '@' . $a->nama_pengguna }}</small>
                            </div>
                        </div>
                    </td>
                    <td>
                        @if($isProtectedAdmin)
                            <span class="badge badge-warning plain" style="font-weight:700;font-size:11.5px;display:inline-flex;align-items:center;gap:5px">
                                <x-icon name="lock" :size="12" />
                                Akun Sistem (Dilindungi Permanen)
                            </span>
                        @elseif($a->data_karyawan_id && $a->karyawan)
                            <div style="font-size:12.5px;color:#0f172a">
                                <span class="badge badge-neutral plain" style="font-weight:700">
                                    <x-icon name="user" :size="12" style="vertical-align:middle;margin-right:3px" />
                                    {{ $a->karyawan->nomor_induk_karyawan }}
                                </span>
                                <div style="font-size:11.5px;color:#64748b;margin-top:2px">{{ $a->karyawan->departemen }}</div>
                            </div>
                        @else
                            <span class="badge badge-neutral plain" style="font-weight:600;font-size:11.5px">Akun Operasional IT</span>
                        @endif
                    </td>
                    <td>
                        @if($isProtectedAdmin)
                            <span class="badge badge-danger plain" style="font-weight:700;display:inline-flex;align-items:center;gap:5px">
                                <x-icon name="shield" :size="12" />Administrator
                            </span>
                        @elseif(in_array($a->peran, ['ketua_it', 'koordinator', 'kepala_bagian_it'], true))
                            <span class="badge badge-primary plain" style="font-weight:700">Koor IT</span>
                        @else
                            <span class="badge badge-info plain" style="font-weight:700">Teknisi IT</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $a->status_akun === 'aktif' ? 'badge-success' : 'badge-danger' }}">
                            {{ $a->status_akun === 'aktif' ? '● Aktif' : '● Tidak aktif' }}
                        </span>
                    </td>
                    <td class="nowrap muted">
                        {{ $a->terakhir_masuk ? $a->terakhir_masuk->format('d/m/Y H:i') : 'Belum pernah masuk' }}
                    </td>
                    <td class="w-1">
                        <div class="row-actions">
                            {{-- 1. Tombol Edit Akun --}}
                            @if($isProtectedAdmin && ! $isViewerAdmin)
                                <button
                                    type="button"
                                    class="icon-btn"
                                    style="opacity:0.35;cursor:not-allowed"
                                    title="Hanya Administrator sendiri yang dapat mengubah profil Administrator"
                                    onclick="simaitAlert({title:'Akun Dilindungi',message:'Hanya Administrator (@admin) yang dapat mengubah profil atau password akun Administrator.',variant:'warning'})">
                                    <x-icon name="lock" :size="15" />
                                </button>
                            @else
                                <button
                                    type="button"
                                    class="icon-btn"
                                    title="{{ $isProtectedAdmin ? 'Edit Profil / Password Administrator' : 'Edit Akun Pengguna' }}"
                                    data-url="{{ route('settings.akun.update', $a) }}"
                                    data-username="{{ $a->nama_pengguna }}"
                                    data-nama="{{ $a->nama_lengkap }}"
                                    data-surel="{{ $a->surel }}"
                                    data-peran="{{ $a->peran }}"
                                    data-protected="{{ $isProtectedAdmin ? '1' : '0' }}"
                                    data-karyawan-id="{{ $a->data_karyawan_id ?? '' }}"
                                    data-status="{{ $a->status_akun }}"
                                    onclick="openEditAkunModal(this)">
                                    <x-icon name="edit" :size="16" />
                                </button>
                            @endif

                            {{-- 2. Tombol Nonaktifkan / Aktifkan Akun (Power) --}}
                            @if($isProtectedAdmin)
                                <button
                                    type="button"
                                    class="icon-btn warning"
                                    style="opacity:0.35;cursor:not-allowed"
                                    title="Akun Administrator dilindungi permanen (tidak dapat dinonaktifkan)"
                                    onclick="simaitAlert({title:'Akun Dilindungi',message:'Akun Administrator sistem (@{{ $a->nama_pengguna }}) dilindungi permanen dan harus selalu aktif.',variant:'warning'})">
                                    <x-icon name="power" :size="16" />
                                </button>
                            @elseif($isSelf)
                                <button
                                    type="button"
                                    class="icon-btn warning"
                                    style="opacity:0.35;cursor:not-allowed"
                                    title="Akun yang sedang aktif digunakan tidak dapat dinonaktifkan"
                                    onclick="simaitAlert({title:'Tidak Diizinkan',message:'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang digunakan.',variant:'warning'})">
                                    <x-icon name="power" :size="16" />
                                </button>
                            @else
                                <form method="post" action="{{ route('settings.akun.toggle', $a) }}" style="display:inline">
                                    @csrf
                                    <button
                                        class="icon-btn {{ $a->status_akun === 'aktif' ? 'warning' : 'ok' }}"
                                        type="submit"
                                        title="{{ $a->status_akun === 'aktif' ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}"
                                        onclick="return simaitConfirmForm(event, 'Ubah status aktif akun {{ $a->nama_lengkap }} (@{{ $a->nama_pengguna }}) menjadi {{ $a->status_akun === 'aktif' ? 'Tidak Aktif' : 'Aktif' }}?', 'Status Akun Pengguna', 'Ya, Ubah Status', 'warning')">
                                        <x-icon name="power" :size="16" />
                                    </button>
                                </form>
                            @endif

                            {{-- 3. Tombol Hapus Akun Permanen --}}
                            @if($isProtectedAdmin)
                                <button
                                    type="button"
                                    class="icon-btn danger"
                                    style="opacity:0.35;cursor:not-allowed"
                                    title="Terkunci permanen — akun Administrator tidak dapat dihapus"
                                    onclick="simaitAlert({title:'Dilindungi Permanen',message:'Akun Administrator sistem (@{{ $a->nama_pengguna }}) tidak dapat dihapus dari sistem.',variant:'danger'})">
                                    <x-icon name="lock" :size="15" />
                                </button>
                            @elseif($isSelf)
                                <button
                                    type="button"
                                    class="icon-btn danger"
                                    style="opacity:0.35;cursor:not-allowed"
                                    title="Akun Anda sedang aktif digunakan (tidak dapat dihapus)"
                                    onclick="simaitAlert({title:'Tidak Diizinkan',message:'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif digunakan.',variant:'warning'})">
                                    <x-icon name="trash-2" :size="16" />
                                </button>
                            @else
                                <form method="post" action="{{ route('settings.akun.destroy', $a) }}" style="display:inline">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        class="icon-btn danger"
                                        type="submit"
                                        title="Hapus Akun Pengguna Permanen"
                                        onclick="return simaitConfirmForm(event, 'Yakin ingin menghapus akun {{ $a->nama_lengkap }} (@{{ $a->nama_pengguna }}) secara permanen? Akun ini tidak akan dapat login lagi ke sistem SIMAIT.', 'Hapus Akun Pengguna', 'Ya, Hapus Akun', 'danger')">
                                        <x-icon name="trash-2" :size="16" />
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- 2. MATRIKS PENGATURAN HAK AKSES (KOOR IT & TEKNISI IT) --}}
<div class="panel" style="margin-bottom:24px">
    <form method="post" action="{{ route('settings.permissions.update') }}" id="permissionsMatrixForm">
        @csrf
        @method('PUT')

        <div class="panel-head">
            <div>
                <div class="panel-title"><span class="tico"><x-icon name="shield-check" :size="16" /></span>Pengaturan Hak Akses Peran</div>
                <div class="panel-desc">
                    Atur izin akses modul &amp; tindakan untuk 2 peran operasional (<strong>Koor IT</strong> &amp; <strong>Teknisi IT</strong>).
                    @if(! $canEditKoorItPerms)
                        Kolom Koor IT hanya dapat diubah oleh Administrator.
                    @endif
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <button
                    type="submit"
                    name="action"
                    value="reset"
                    class="btn btn-sm btn-outline"
                    onclick="return simaitConfirmFormSubmit(event, 'Kembalikan seluruh izin ke setelan standar bawaan?', 'Reset Hak Akses', 'Ya, Reset', 'warning', 'reset')">
                    <x-icon name="refresh-cw" :size="14" />Reset Standar
                </button>
                <button type="submit" name="action" value="save" class="btn btn-sm">
                    <x-icon name="save" :size="14" />Simpan Hak Akses
                </button>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Fitur &amp; Kewenangan Modul</th>
                        <th class="t-center" style="width:150px">Administrator</th>
                        <th class="t-center" style="width:160px">
                            <div>Koor IT</div>
                            @if($canEditKoorItPerms)
                                <button type="button" onclick="toggleColumnPerms('ketua_it')" style="background:none;border:none;color:var(--brand-700);font-size:11px;font-weight:700;cursor:pointer;padding:2px 0;text-transform:none;letter-spacing:0">Pilih / Bersihkan Semua</button>
                            @else
                                <small style="font-size:10.5px;color:#64748b;font-weight:500;text-transform:none;letter-spacing:0">Terkunci oleh Admin</small>
                            @endif
                        </th>
                        <th class="t-center" style="width:160px">
                            <div>Teknisi IT</div>
                            <button type="button" onclick="toggleColumnPerms('teknisi')" style="background:none;border:none;color:var(--brand-700);font-size:11px;font-weight:700;cursor:pointer;padding:2px 0;text-transform:none;letter-spacing:0">Pilih / Bersihkan Semua</button>
                        </th>
                    </tr>
                </thead>
                <tbody>
                @php $lastGroup = null; @endphp
                @foreach($roleDefinitions as $def)
                    @if($lastGroup !== $def['group'])
                        @php $lastGroup = $def['group']; @endphp
                        <tr class="perm-group-row">
                            <td colspan="4">{{ $lastGroup }}</td>
                        </tr>
                    @endif
                    @php
                        $code = $def['code'];
                        $koorChecked = (bool) ($roleMatrix['ketua_it'][$code] ?? false);
                        $tekChecked = (bool) ($roleMatrix['teknisi'][$code] ?? false);
                    @endphp
                    <tr>
                        <td>
                            <div style="font-weight:650;color:#0f172a;font-size:13px">{{ $def['label'] }}</div>
                            <div style="font-size:12px;color:#64748b;margin-top:2px">{{ $def['desc'] }}</div>
                        </td>
                        <td class="t-center">
                            <span class="badge badge-success plain" style="font-size:11px;font-weight:700;display:inline-flex;align-items:center;gap:4px">
                                <x-icon name="lock" :size="11" />Penuh
                            </span>
                        </td>
                        <td class="t-center">
                            <label class="perm-switch" title="{{ $canEditKoorItPerms ? 'Ubah izin Koor IT' : 'Hanya dapat diubah oleh Administrator' }}">
                                <input
                                    type="checkbox"
                                    class="perm-cb-ketua_it"
                                    name="permissions[ketua_it][{{ $code }}]"
                                    value="1"
                                    {{ $koorChecked ? 'checked' : '' }}
                                    {{ $canEditKoorItPerms ? '' : 'disabled' }}>
                                <span class="perm-slider"></span>
                            </label>
                        </td>
                        <td class="t-center">
                            <label class="perm-switch" title="Ubah izin Teknisi IT">
                                <input
                                    type="checkbox"
                                    class="perm-cb-teknisi"
                                    name="permissions[teknisi][{{ $code }}]"
                                    value="1"
                                    {{ $tekChecked ? 'checked' : '' }}>
                                <span class="perm-slider"></span>
                            </label>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </form>
</div>

{{-- MODAL POP-UP TAMBAH AKUN PENGGUNA (2 ROLE OPERASIONAL: KOOR IT & TEKNISI IT) --}}
<div id="akunModal" class="confirm-modal-backdrop" onclick="if(event.target === this) closeAkunModal()">
    <div style="background:#ffffff;border-radius:22px;width:100%;max-width:520px;padding:26px 28px 22px;box-shadow:0 25px 50px -12px rgba(15,23,42,0.25);text-align:left;animation:confirmPopIn 0.2s cubic-bezier(0.16, 1, 0.3, 1)">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
            <h3 style="margin:0;font-size:18px;font-weight:800;color:#0f172a;letter-spacing:-0.02em;display:flex;align-items:center;gap:10px">
                <x-icon name="key" :size="20" style="color:#0f172a" />
                <span>Tambah Akun Pengguna Baru</span>
            </h3>
            <button type="button" onclick="closeAkunModal()" style="width:36px;height:36px;border-radius:50%;background:#f1f5f9;border:none;display:inline-flex;align-items:center;justify-content:center;color:#334155;cursor:pointer">
                <x-icon name="x" :size="17" />
            </button>
        </div>

        <form method="post" action="{{ route('settings.akun.store') }}" onsubmit="return validateAkunForm(this)">
            @csrf

            <div style="margin-bottom:16px">
                <label style="display:block;font-size:13px;font-weight:700;color:#0f172a;margin-bottom:6px">
                    Peran Akun <span style="color:#ef4444">*</span>
                </label>
                <select name="peran" id="peranSelect" required style="width:100%;height:44px;padding:0 14px;border:1.5px solid #cbd5e1;border-radius:14px;font-size:13.5px;font-weight:600;color:#0f172a;background:#fff;outline:none">
                    <option value="teknisi" selected>Teknisi IT (Terkoneksi ke Data Karyawan)</option>
                    <option value="ketua_it">Koor IT (Terkoneksi ke Data Karyawan)</option>
                </select>
            </div>

            {{-- DROPDOWN KARYAWAN (SEARCHABLE COMBOBOX) --}}
            <div style="margin-bottom:16px" id="karyawanSelectWrap">
                <label style="display:flex;align-items:center;justify-content:space-between;font-size:13px;font-weight:700;color:#0f172a;margin-bottom:6px">
                    <span>Pilih Karyawan <span style="color:#ef4444">*</span></span>
                    <span class="badge badge-info plain" style="font-size:10.5px">Konek Master Karyawan</span>
                </label>

                <div class="searchable-combobox" id="comboKaryawanAkun" data-placeholder="-- Cari atau Pilih Karyawan --">
                    <button type="button" class="combo-trigger" onclick="toggleCombobox('comboKaryawanAkun')" style="border-radius:14px;border:1.5px solid #cbd5e1;height:44px;background:#ffffff">
                        <span class="combo-selected-text">
                            <span class="combo-placeholder" style="color:#64748b;font-weight:500">-- Cari atau Pilih Karyawan --</span>
                        </span>
                        <x-icon name="chevron-down" :size="16" class="combo-chev" />
                    </button>

                    <select name="data_karyawan_id" id="karyawanSelect" onchange="onKaryawanChange(this)" style="position:absolute;bottom:0;left:10px;width:1px;height:1px;opacity:0;pointer-events:none">
                        <option value="">-- Pilih Karyawan dari Data Karyawan --</option>
                        @foreach($karyawanList as $k)
                            <option value="{{ $k->data_karyawan_id }}"
                                    data-nama="{{ $k->nama_karyawan }}"
                                    data-surel="{{ $k->surel }}"
                                    data-nik="{{ $k->nomor_induk_karyawan }}"
                                    data-dept="{{ $k->departemen }}"
                                    data-title="{{ $k->nama_karyawan }}"
                                    data-subtitle="{{ $k->nomor_induk_karyawan }} — {{ $k->departemen }} &middot; {{ $k->jabatan ?: 'Staf' }}">
                                {{ $k->nama_karyawan }} ({{ $k->nomor_induk_karyawan }}) — {{ $k->departemen }}
                            </option>
                        @endforeach
                    </select>

                    <div class="combo-dropdown" style="z-index:250;border-radius:14px;box-shadow:0 16px 36px -4px rgba(15, 23, 42, 0.22)">
                        <div class="combo-search-wrap">
                            <x-icon name="search" :size="15" class="combo-search-ico" />
                            <input type="text" class="combo-search-input" placeholder="Cari nama, NIK (230501...), atau dept..." oninput="filterCombobox('comboKaryawanAkun', this.value)" autocomplete="off">
                        </div>
                        <div class="combo-list" style="max-height:220px">
                            @forelse($karyawanList as $k)
                                <div class="combo-item"
                                     data-value="{{ $k->data_karyawan_id }}"
                                     data-title="{{ $k->nama_karyawan }}"
                                     data-subtitle="{{ $k->nomor_induk_karyawan }} {{ $k->departemen }} {{ $k->jabatan ?: 'Staf' }}"
                                     onclick="selectComboboxKaryawan('comboKaryawanAkun', '{{ $k->data_karyawan_id }}')">
                                    <div class="combo-item-text">
                                        <strong class="combo-item-title">{{ $k->nama_karyawan }} <span class="mono" style="font-weight:700;font-size:12px;color:var(--brand-700)">({{ $k->nomor_induk_karyawan }})</span></strong>
                                        <small class="combo-item-sub">{{ $k->departemen }} &middot; {{ $k->jabatan ?: 'Staf' }}</small>
                                    </div>
                                    <span class="combo-item-check"><x-icon name="check" :size="14" /></span>
                                </div>
                            @empty
                                <div class="combo-empty">Belum ada data karyawan terdaftar</div>
                            @endforelse
                            <div class="combo-empty combo-not-found" style="display:none;padding:18px 12px;color:#64748b;font-size:12.5px;text-align:center">
                                Karyawan tidak ditemukan untuk pencarian tersebut
                            </div>
                        </div>
                    </div>
                </div>

                <div id="karyawanHint" style="font-size:12px;color:#64748b;margin-top:6px">
                    Akun akan terhubung langsung dengan profil dan NIK karyawan terpilih.
                </div>
            </div>

            {{-- USERNAME & PASSWORD --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px">
                <div>
                    <label style="display:block;font-size:13px;font-weight:700;color:#0f172a;margin-bottom:6px">
                        Username Login <span style="color:#ef4444">*</span>
                    </label>
                    <input type="text" name="nama_pengguna" id="usernameInput" placeholder="Contoh: hendra.it" required style="width:100%;height:44px;padding:0 14px;border:1.5px solid #cbd5e1;border-radius:14px;font-size:13.5px;font-family:'JetBrains Mono',monospace;color:#0f172a;background:#fff;outline:none">
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:700;color:#0f172a;margin-bottom:6px">
                        Password Akun <span style="color:#ef4444">*</span>
                    </label>
                    <input type="password" name="kata_sandi" placeholder="Minimal 5 karakter" required style="width:100%;height:44px;padding:0 14px;border:1.5px solid #cbd5e1;border-radius:14px;font-size:13.5px;color:#0f172a;background:#fff;outline:none">
                </div>
            </div>

            <div style="margin-bottom:22px">
                <label style="display:block;font-size:13px;font-weight:700;color:#0f172a;margin-bottom:6px">
                    Status Akun <span style="color:#ef4444">*</span>
                </label>
                <select name="status_akun" required style="width:100%;height:44px;padding:0 14px;border:1.5px solid #cbd5e1;border-radius:14px;font-size:13.5px;color:#0f172a;background:#fff;outline:none">
                    <option value="aktif" selected>Aktif (Dapat Login)</option>
                    <option value="tidak_aktif">Tidak Aktif (Dinonaktifkan)</option>
                </select>
            </div>

            <div style="border-top:1px solid #f1f5f9;padding-top:16px;display:flex;align-items:center;justify-content:flex-end;gap:10px">
                <button type="button" onclick="closeAkunModal()" style="background:#ffffff;color:#0f172a;border:1.5px solid #cbd5e1;border-radius:12px;height:42px;padding:0 20px;font-size:13.5px;font-weight:700;cursor:pointer">
                    Batal
                </button>
                <button type="submit" style="background:var(--brand-600);color:#ffffff;border:none;border-radius:12px;height:42px;padding:0 22px;font-size:13.5px;font-weight:700;display:inline-flex;align-items:center;gap:8px;cursor:pointer;box-shadow:0 4px 12px rgba(79,70,229,0.24)">
                    <x-icon name="plus" :size="15" />
                    <span>Buat Akun</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL POP-UP EDIT AKUN PENGGUNA --}}
<div id="editAkunModal" class="confirm-modal-backdrop" onclick="if(event.target === this) closeEditAkunModal()">
    <div style="background:#ffffff;border-radius:22px;width:100%;max-width:520px;padding:26px 28px 22px;box-shadow:0 25px 50px -12px rgba(15,23,42,0.25);text-align:left;animation:confirmPopIn 0.2s cubic-bezier(0.16, 1, 0.3, 1)">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
            <h3 style="margin:0;font-size:18px;font-weight:800;color:#0f172a;letter-spacing:-0.02em;display:flex;align-items:center;gap:10px">
                <x-icon name="edit" :size="20" style="color:#0f172a" />
                <span>Edit Akun Pengguna</span>
            </h3>
            <button type="button" onclick="closeEditAkunModal()" style="width:36px;height:36px;border-radius:50%;background:#f1f5f9;border:none;display:inline-flex;align-items:center;justify-content:center;color:#334155;cursor:pointer">
                <x-icon name="x" :size="17" />
            </button>
        </div>

        <form id="editAkunForm" method="post" action="" onsubmit="return validateEditAkunForm(this)">
            @csrf
            @method('PUT')
            <input type="hidden" id="editIsProtectedFlag" value="0">

            {{-- USERNAME READONLY --}}
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:12px 14px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between">
                <div>
                    <div style="font-size:11.5px;color:#64748b;font-weight:600;text-transform:uppercase">Username Login</div>
                    <div id="editUsernameDisplay" class="mono" style="font-size:14px;font-weight:700;color:#0f172a;margin-top:2px">@admin</div>
                </div>
                <span class="badge badge-neutral plain" style="font-size:11px">Username Tetap</span>
            </div>

            {{-- INFO LOCK KHUSUS ADMINISTRATOR --}}
            <div id="editProtectedBanner" style="display:none;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;border-radius:12px;padding:10px 14px;font-size:12.5px;margin-bottom:16px;font-weight:600">
                Akun Administrator sistem dilindungi permanen. Peran dan status aktif tidak dapat diubah.
            </div>

            {{-- PERAN (HANYA 2 ROLE OPERASIONAL UNTUK AKUN BIASA) --}}
            <div style="margin-bottom:16px" id="editPeranWrap">
                <label style="display:block;font-size:13px;font-weight:700;color:#0f172a;margin-bottom:6px">
                    Peran Akun <span style="color:#ef4444">*</span>
                </label>
                <select name="peran" id="editPeranSelect" required style="width:100%;height:44px;padding:0 14px;border:1.5px solid #cbd5e1;border-radius:14px;font-size:13.5px;font-weight:600;color:#0f172a;background:#fff;outline:none">
                    <option value="teknisi">Teknisi IT (Terkoneksi ke Data Karyawan)</option>
                    <option value="ketua_it">Koor IT (Terkoneksi ke Data Karyawan)</option>
                </select>
            </div>

            {{-- DROPDOWN KARYAWAN (SEARCHABLE COMBOBOX EDIT) --}}
            <div style="margin-bottom:16px" id="editKaryawanSelectWrap">
                <label style="display:flex;align-items:center;justify-content:space-between;font-size:13px;font-weight:700;color:#0f172a;margin-bottom:6px">
                    <span>Pilih Karyawan <span style="color:#ef4444">*</span></span>
                    <span class="badge badge-info plain" style="font-size:10.5px">Konek Master Karyawan</span>
                </label>

                <div class="searchable-combobox" id="comboEditKaryawanAkun" data-placeholder="-- Cari atau Pilih Karyawan --">
                    <button type="button" class="combo-trigger" onclick="toggleCombobox('comboEditKaryawanAkun')" style="border-radius:14px;border:1.5px solid #cbd5e1;height:44px;background:#ffffff">
                        <span class="combo-selected-text">
                            <span class="combo-placeholder" style="color:#64748b;font-weight:500">-- Cari atau Pilih Karyawan --</span>
                        </span>
                        <x-icon name="chevron-down" :size="16" class="combo-chev" />
                    </button>

                    <select name="data_karyawan_id" id="editKaryawanSelect" style="position:absolute;bottom:0;left:10px;width:1px;height:1px;opacity:0;pointer-events:none">
                        <option value="">-- Pilih Karyawan dari Data Karyawan --</option>
                        @foreach($karyawanList as $k)
                            <option value="{{ $k->data_karyawan_id }}"
                                    data-nama="{{ $k->nama_karyawan }}"
                                    data-surel="{{ $k->surel }}"
                                    data-nik="{{ $k->nomor_induk_karyawan }}"
                                    data-dept="{{ $k->departemen }}"
                                    data-title="{{ $k->nama_karyawan }}"
                                    data-subtitle="{{ $k->nomor_induk_karyawan }} — {{ $k->departemen }} &middot; {{ $k->jabatan ?: 'Staf' }}">
                                {{ $k->nama_karyawan }} ({{ $k->nomor_induk_karyawan }}) — {{ $k->departemen }}
                            </option>
                        @endforeach
                    </select>

                    <div class="combo-dropdown" style="z-index:250;border-radius:14px;box-shadow:0 16px 36px -4px rgba(15, 23, 42, 0.22)">
                        <div class="combo-search-wrap">
                            <x-icon name="search" :size="15" class="combo-search-ico" />
                            <input type="text" class="combo-search-input" placeholder="Cari nama, NIK (230501...), atau dept..." oninput="filterCombobox('comboEditKaryawanAkun', this.value)" autocomplete="off">
                        </div>
                        <div class="combo-list" style="max-height:220px">
                            @forelse($karyawanList as $k)
                                <div class="combo-item"
                                     data-value="{{ $k->data_karyawan_id }}"
                                     data-title="{{ $k->nama_karyawan }}"
                                     data-subtitle="{{ $k->nomor_induk_karyawan }} {{ $k->departemen }} {{ $k->jabatan ?: 'Staf' }}"
                                     onclick="selectComboboxKaryawan('comboEditKaryawanAkun', '{{ $k->data_karyawan_id }}')">
                                    <div class="combo-item-text">
                                        <strong class="combo-item-title">{{ $k->nama_karyawan }} <span class="mono" style="font-weight:700;font-size:12px;color:var(--brand-700)">({{ $k->nomor_induk_karyawan }})</span></strong>
                                        <small class="combo-item-sub">{{ $k->departemen }} &middot; {{ $k->jabatan ?: 'Staf' }}</small>
                                    </div>
                                    <span class="combo-item-check"><x-icon name="check" :size="14" /></span>
                                </div>
                            @empty
                                <div class="combo-empty">Belum ada data karyawan terdaftar</div>
                            @endforelse
                            <div class="combo-empty combo-not-found" style="display:none;padding:18px 12px;color:#64748b;font-size:12.5px;text-align:center">
                                Karyawan tidak ditemukan untuk pencarian tersebut
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- NAMA LENGKAP & SUREL (KHUSUS EDIT PROFIL ADMINISTRATOR) --}}
            <div style="margin-bottom:16px;display:none" id="editAdminNamaWrap">
                <label style="display:flex;align-items:center;justify-content:space-between;font-size:13px;font-weight:700;color:#0f172a;margin-bottom:6px">
                    <span>Nama Lengkap Administrator <span style="color:#ef4444">*</span></span>
                    <span class="badge badge-warning plain" style="font-size:10.5px;font-weight:700">Akun Sistem</span>
                </label>
                <input type="text" name="nama_lengkap" id="editAdminNamaInput" placeholder="Nama Administrator" style="width:100%;height:44px;padding:0 14px;border:1.5px solid #cbd5e1;border-radius:14px;font-size:13.5px;color:#0f172a;background:#fff;outline:none;margin-bottom:12px">
                <label style="display:block;font-size:13px;font-weight:700;color:#0f172a;margin-bottom:6px">
                    Email Administrator
                </label>
                <input type="email" name="surel" id="editAdminSurelInput" placeholder="admin@simait.local" style="width:100%;height:44px;padding:0 14px;border:1.5px solid #cbd5e1;border-radius:14px;font-size:13.5px;color:#0f172a;background:#fff;outline:none">
            </div>

            {{-- PASSWORD BARU (OPSIONAL) --}}
            <div style="margin-bottom:16px">
                <label style="display:flex;align-items:center;justify-content:space-between;font-size:13px;font-weight:700;color:#0f172a;margin-bottom:6px">
                    <span>Password Baru (Opsional)</span>
                    <span style="font-size:11px;color:#64748b;font-weight:500">Kosongkan jika tidak ingin mengubah</span>
                </label>
                <input type="password" name="kata_sandi" id="editPasswordInput" placeholder="Isi minimal 5 karakter jika ingin ganti password" style="width:100%;height:44px;padding:0 14px;border:1.5px solid #cbd5e1;border-radius:14px;font-size:13.5px;color:#0f172a;background:#fff;outline:none">
            </div>

            {{-- STATUS --}}
            <div style="margin-bottom:22px" id="editStatusWrap">
                <label style="display:block;font-size:13px;font-weight:700;color:#0f172a;margin-bottom:6px">
                    Status Akun <span style="color:#ef4444">*</span>
                </label>
                <select name="status_akun" id="editStatusSelect" required style="width:100%;height:44px;padding:0 14px;border:1.5px solid #cbd5e1;border-radius:14px;font-size:13.5px;color:#0f172a;background:#fff;outline:none">
                    <option value="aktif">Aktif (Dapat Login)</option>
                    <option value="tidak_aktif">Tidak Aktif (Dinonaktifkan)</option>
                </select>
            </div>

            <div style="border-top:1px solid #f1f5f9;padding-top:16px;display:flex;align-items:center;justify-content:flex-end;gap:10px">
                <button type="button" onclick="closeEditAkunModal()" style="background:#ffffff;color:#0f172a;border:1.5px solid #cbd5e1;border-radius:12px;height:42px;padding:0 20px;font-size:13.5px;font-weight:700;cursor:pointer">
                    Batal
                </button>
                <button type="submit" style="background:var(--brand-600);color:#ffffff;border:none;border-radius:12px;height:42px;padding:0 22px;font-size:13.5px;font-weight:700;display:inline-flex;align-items:center;gap:8px;cursor:pointer;box-shadow:0 4px 12px rgba(79,70,229,0.24)">
                    <x-icon name="check" :size="15" />
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleColumnPerms(roleKey) {
    const boxes = Array.from(document.querySelectorAll('.perm-cb-' + roleKey)).filter(el => !el.disabled);
    if (!boxes.length) return;
    const allChecked = boxes.every(el => el.checked);
    boxes.forEach(el => el.checked = !allChecked);
}

function simaitConfirmFormSubmit(event, message, title, confirmText, variant, actionValue) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    const form = document.getElementById('permissionsMatrixForm');
    if (!form) return false;
    simaitConfirm({
        title,
        message,
        confirmText,
        variant,
        onConfirm: () => {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'action';
            hidden.value = actionValue;
            form.appendChild(hidden);
            form.submit();
        }
    });
    return false;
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
            filterCombobox(comboId, '');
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

function filterCombobox(comboId, query) {
    const wrap = document.getElementById(comboId);
    if (!wrap) return;
    const q = (query || '').toLowerCase().trim();
    const items = wrap.querySelectorAll('.combo-item');
    let visibleCount = 0;
    items.forEach(item => {
        const title = (item.getAttribute('data-title') || '').toLowerCase();
        const sub = (item.getAttribute('data-subtitle') || '').toLowerCase();
        if (!q || title.includes(q) || sub.includes(q)) {
            item.style.display = 'flex';
            visibleCount++;
        } else {
            item.style.display = 'none';
        }
    });
    const notFound = wrap.querySelector('.combo-not-found');
    if (notFound) {
        notFound.style.display = visibleCount === 0 ? 'block' : 'none';
    }
}

function selectComboboxKaryawan(comboId, val) {
    const wrap = document.getElementById(comboId);
    if (!wrap) return;
    const select = wrap.querySelector('select');
    if (select) {
        select.value = val;
        if (comboId === 'comboKaryawanAkun') {
            onKaryawanChange(select);
        }
    }

    setComboboxDisplayFromValue(comboId, val);
    wrap.classList.remove('open');
}

function setComboboxDisplayFromValue(comboId, val) {
    const wrap = document.getElementById(comboId);
    if (!wrap) return;
    const textContainer = wrap.querySelector('.combo-selected-text');
    if (!textContainer) return;

    if (!val) {
        const placeholder = wrap.getAttribute('data-placeholder') || '-- Cari atau Pilih Karyawan --';
        textContainer.innerHTML = `<span class="combo-placeholder" style="color:#64748b;font-weight:500">${placeholder}</span>`;
        wrap.querySelectorAll('.combo-item').forEach(el => el.classList.remove('selected'));
        return;
    }

    let foundItem = null;
    wrap.querySelectorAll('.combo-item').forEach(el => {
        if (String(el.getAttribute('data-value')) === String(val)) {
            el.classList.add('selected');
            foundItem = el;
        } else {
            el.classList.remove('selected');
        }
    });

    if (foundItem) {
        const title = foundItem.getAttribute('data-title');
        const select = wrap.querySelector('select');
        const opt = select ? select.querySelector(`option[value="${val}"]`) : null;
        const nik = opt ? opt.getAttribute('data-nik') : '';
        const dept = opt ? opt.getAttribute('data-dept') : '';
        textContainer.innerHTML = `
            <strong style="color:#0f172a;font-size:13.5px">${title}</strong>
            <span class="mono" style="font-size:12px;color:var(--brand-700);font-weight:700;margin-left:6px">(${nik})</span>
            <span class="badge badge-neutral plain" style="font-size:10.5px;margin-left:6px">${dept}</span>
        `;
    }
}

function validateAkunForm(form) {
    const karyawanSelect = document.getElementById('karyawanSelect');
    if (!karyawanSelect || !karyawanSelect.value) {
        toggleCombobox('comboKaryawanAkun');
        const hint = document.getElementById('karyawanHint');
        if (hint) {
            hint.innerHTML = '<span style="color:#dc2626;font-weight:700">⚠️ Silakan cari dan pilih karyawan terlebih dahulu!</span>';
        }
        return false;
    }
    return true;
}

function validateEditAkunForm(form) {
    const isProtected = document.getElementById('editIsProtectedFlag')?.value === '1';
    if (!isProtected) {
        const karyawanSelect = document.getElementById('editKaryawanSelect');
        if (!karyawanSelect || !karyawanSelect.value) {
            toggleCombobox('comboEditKaryawanAkun');
            simaitAlert({ title: 'Data Belum Lengkap', message: 'Silakan cari dan pilih karyawan terlebih dahulu!', variant: 'warning' });
            return false;
        }
    }
    return true;
}

function openAkunModal() {
    closeAllComboboxes();
    setComboboxDisplayFromValue('comboKaryawanAkun', '');
    const karyawanSelect = document.getElementById('karyawanSelect');
    if (karyawanSelect) karyawanSelect.value = '';
    const usernameInput = document.getElementById('usernameInput');
    if (usernameInput) usernameInput.value = '';
    const hint = document.getElementById('karyawanHint');
    if (hint) hint.innerHTML = 'Akun akan terhubung langsung dengan profil dan NIK karyawan terpilih.';
    document.getElementById('akunModal').classList.add('open');
}

function closeAkunModal() {
    closeAllComboboxes();
    document.getElementById('akunModal')?.classList.remove('open');
}

function openEditAkunModal(btn) {
    closeAllComboboxes();
    const url = btn.getAttribute('data-url');
    const username = btn.getAttribute('data-username');
    const nama = btn.getAttribute('data-nama');
    const surel = btn.getAttribute('data-surel') || '';
    const peran = btn.getAttribute('data-peran');
    const isProtected = btn.getAttribute('data-protected') === '1';
    const karyawanId = btn.getAttribute('data-karyawan-id');
    const status = btn.getAttribute('data-status');

    document.getElementById('editAkunForm').action = url;
    document.getElementById('editUsernameDisplay').innerText = '@' + username;
    document.getElementById('editIsProtectedFlag').value = isProtected ? '1' : '0';
    document.getElementById('editPasswordInput').value = '';

    const peranWrap = document.getElementById('editPeranWrap');
    const peranSelect = document.getElementById('editPeranSelect');
    const karyawanWrap = document.getElementById('editKaryawanSelectWrap');
    const adminWrap = document.getElementById('editAdminNamaWrap');
    const adminInput = document.getElementById('editAdminNamaInput');
    const adminSurelInput = document.getElementById('editAdminSurelInput');
    const protectedBanner = document.getElementById('editProtectedBanner');
    const statusWrap = document.getElementById('editStatusWrap');

    if (isProtected) {
        protectedBanner.style.display = 'block';
        peranWrap.style.display = 'none';
        peranSelect.disabled = true;
        karyawanWrap.style.display = 'none';
        adminWrap.style.display = 'block';
        adminInput.setAttribute('required', 'required');
        adminInput.value = nama;
        adminSurelInput.value = surel;
        statusWrap.style.display = 'none';
    } else {
        protectedBanner.style.display = 'none';
        peranWrap.style.display = 'block';
        peranSelect.disabled = false;
        peranSelect.value = ['ketua_it', 'kepala_bagian_it', 'koordinator'].includes(peran) ? 'ketua_it' : 'teknisi';
        karyawanWrap.style.display = 'block';
        adminWrap.style.display = 'none';
        adminInput.removeAttribute('required');
        statusWrap.style.display = 'block';

        const editSelect = document.getElementById('editKaryawanSelect');
        if (editSelect) editSelect.value = karyawanId || '';
        setComboboxDisplayFromValue('comboEditKaryawanAkun', karyawanId || '');
        document.getElementById('editStatusSelect').value = status;
    }

    document.getElementById('editAkunModal').classList.add('open');
}

function closeEditAkunModal() {
    closeAllComboboxes();
    document.getElementById('editAkunModal')?.classList.remove('open');
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const openCombo = document.querySelector('.searchable-combobox.open');
        if (openCombo) {
            closeAllComboboxes();
            return;
        }
        closeAkunModal();
        closeEditAkunModal();
    }
});

@if($errors->any() && old('_method') !== 'PUT' && $errors->hasAny(['data_karyawan_id', 'nama_pengguna', 'kata_sandi', 'peran', 'status_akun']))
document.addEventListener('DOMContentLoaded', function() {
    openAkunModal();
});
@endif

function onKaryawanChange(select) {
    const selectedOption = select.options[select.selectedIndex];
    const usernameInput = document.getElementById('usernameInput');
    const hintText = document.getElementById('karyawanHint');

    if (!selectedOption || !selectedOption.value) {
        hintText.innerHTML = 'Pilih karyawan yang akan diberikan akses login sistem.';
        return;
    }

    const nama = selectedOption.getAttribute('data-nama');
    const nik = selectedOption.getAttribute('data-nik');
    const dept = selectedOption.getAttribute('data-dept');

    hintText.innerHTML = `Terpilih: <strong>${nama}</strong> (${nik} — ${dept})`;

    if (usernameInput && (!usernameInput.value || usernameInput.value.trim() === '')) {
        const cleanName = nama.toLowerCase().replace(/[^a-z0-9]/g, '');
        usernameInput.value = cleanName.substring(0, 10);
    }
}
</script>

{{-- 3. CHECKSHEET --}}
<div class="panel">
    <div class="panel-head">
        <div>
            <div class="panel-title"><span class="tico"><x-icon name="clipboard-check" :size="16" /></span>Kriteria Checksheet</div>
            <div class="panel-desc">Butir standar pemeriksaan perangkat keras dan lunak</div>
        </div>
        <span class="badge badge-neutral plain">{{ $checksheets->count() }} butir</span>
    </div>
    <form method="post" action="{{ route('settings.checksheet.store') }}">
        @csrf
        <div class="panel-body" style="border-bottom:1px solid var(--line-2);background:var(--surface-2)">
            <div style="display:grid;grid-template-columns:200px 1fr 1fr auto;gap:12px;align-items:end">
                <div class="field mb-0"><label>Kategori *</label><select name="kategori" required><option value="perangkat_keras">Hardware</option><option value="perangkat_lunak">Software</option></select></div>
                <div class="field mb-0"><label>Kriteria pengecekan *</label><input type="text" name="kriteria_pengecekan" placeholder="Cek kondisi UPS / baterai" required></div>
                <div class="field mb-0"><label>Standar kelayakan *</label><input type="text" name="standar" placeholder="Backup daya normal > 10 menit" required></div>
                <button class="btn" type="submit"><x-icon name="plus" :size="15" />Tambah</button>
            </div>
        </div>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th class="t-center" style="width:70px">No</th><th style="width:130px">Kategori</th><th>Kriteria pengecekan</th><th>Standar</th><th class="t-center">Wajib</th><th>Status</th></tr></thead>
            <tbody>
            @foreach($checksheets as $item)
                <tr>
                    <td class="t-center"><strong>{{ $item->urutan }}</strong></td>
                    <td><span class="badge {{ $item->kategori === 'perangkat_keras' ? 'badge-info' : 'badge-neutral' }} plain">{{ $item->kategori === 'perangkat_keras' ? 'Hardware' : 'Software' }}</span></td>
                    <td><strong style="font-weight:600">{{ $item->kriteria_pengecekan }}</strong></td>
                    <td class="muted">{{ $item->standar }}</td>
                    <td class="t-center">{{ $item->wajib_diisi ? 'Ya' : 'Opsional' }}</td>
                    <td><span class="badge {{ $item->status_aktif ? 'badge-success' : 'badge-danger' }}">{{ $item->status_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
