@extends('layouts.app')

@section('content')
<x-page-header 
    :title="$kerusakan->exists ? 'Edit Laporan Kerusakan: ' . $kerusakan->nomor_laporan : 'Lapor Kerusakan / Trouble PC'" 
    subtitle="Catat insiden gangguan perangkat komputer dan gejala kendala yang dialami pengguna. Tindakan perbaikan akan ditangani secara terpisah oleh teknisi IT." 
    :crumbs="[['Operasional', route('kerusakan.index')], ['Data Kerusakan', route('kerusakan.index')], $kerusakan->exists ? 'Edit Laporan' : 'Lapor Baru']">
    <x-slot:actions>
        <a class="btn btn-outline" href="{{ route('kerusakan.index') }}"><x-icon name="arrow-left" :size="15" />Kembali</a>
        @if($kerusakan->exists)
            <a class="btn" href="{{ route('kerusakan.tindakan', $kerusakan) }}"><x-icon name="tool" :size="15" />Buka Form Tindakan Teknisi</a>
        @endif
    </x-slot:actions>
</x-page-header>

@if($kerusakan->exists)
    <div class="cs-note" style="justify-content:space-between;flex-wrap:wrap;gap:14px">
        <div style="display:flex;align-items:center;gap:12px">
            <x-icon name="tool" :size="20" />
            <div>
                <strong style="display:block;font-size:13.5px">Form ini untuk mengubah data keluhan / laporan awal pengguna.</strong>
                <span style="font-size:12.5px;font-weight:500">Untuk mencatat diagnosa teknisi, solusi perbaikan, atau menyelesaikan tiket ini, gunakan halaman Penanganan Trouble.</span>
            </div>
        </div>
        <a href="{{ route('kerusakan.tindakan', $kerusakan) }}" class="btn btn-sm">
            <x-icon name="tool" :size="14" />Buka Form Tindakan
        </a>
    </div>
@endif

<form method="post" action="{{ $kerusakan->exists ? route('kerusakan.update', $kerusakan) : route('kerusakan.store') }}" enctype="multipart/form-data">
    @csrf
    @if($kerusakan->exists)
        @method('PUT')
    @endif

    <div class="panel" style="margin-bottom:20px">
        <div class="panel-head">
            <div>
                <div class="panel-title"><span class="tico"><x-icon name="alert-circle" /></span>Informasi Laporan &amp; Perangkat</div>
                <div class="panel-desc">Identitas perangkat komputer dan gejala kendala yang dialami pengguna</div>
            </div>
        </div>
        <div class="panel-body">
            <div class="asset-grid-2">
                {{-- 1. PILIH PERANGKAT PC (SEARCHABLE) --}}
                <div class="asset-control">
                    <label>Pilih Perangkat Komputer (PC/Laptop) <span class="req">*</span></label>
                    <div class="searchable-combobox" id="comboPc" data-placeholder="-- Cari atau Pilih Perangkat PC --">
                        <button type="button" class="combo-trigger" onclick="toggleCombobox('comboPc')">
                            <span class="combo-selected-text">
                                <span class="combo-placeholder">-- Cari atau Pilih Perangkat PC --</span>
                            </span>
                            <x-icon name="chevron-right" :size="15" class="combo-chev" />
                        </button>

                        <select name="data_pc_id" id="selectPc" required style="position:absolute;opacity:0;pointer-events:none;width:0;height:0">
                            <option value="">-- Pilih Perangkat --</option>
                            @foreach($assets as $asset)
                                <option value="{{ $asset->data_pc_id }}" 
                                        data-title="{{ $asset->nama_pc }} ({{ $asset->kode_inventaris }})"
                                        data-subtitle="PIC: {{ $asset->karyawan?->nama_karyawan ?? 'Tanpa PIC' }} — {{ $asset->departemen ?: ($asset->karyawan?->departemen ?? 'Umum') }}"
                                        data-pic-id="{{ $asset->karyawan_penanggung_jawab_id }}"
                                        {{ old('data_pc_id', $kerusakan->data_pc_id) == $asset->data_pc_id ? 'selected' : '' }}>
                                    {{ $asset->nama_pc }} ({{ $asset->kode_inventaris }}) · PIC: {{ $asset->karyawan?->nama_karyawan ?? 'Tanpa PIC' }}
                                </option>
                            @endforeach
                        </select>

                        <div class="combo-dropdown">
                            <div class="combo-search-wrap">
                                <x-icon name="search" :size="15" class="combo-search-ico" />
                                <input type="text" class="combo-search-input" placeholder="Cari nama PC, kode inventaris, atau PIC..." oninput="filterCombobox('comboPc', this.value)" autocomplete="off">
                            </div>
                            <div class="combo-list">
                                @forelse($assets as $asset)
                                    <div class="combo-item {{ old('data_pc_id', $kerusakan->data_pc_id) == $asset->data_pc_id ? 'selected' : '' }}" 
                                         data-value="{{ $asset->data_pc_id }}"
                                         data-title="{{ $asset->nama_pc }} ({{ $asset->kode_inventaris }})"
                                         data-subtitle="PIC: {{ $asset->karyawan?->nama_karyawan ?? 'Tanpa PIC' }} — {{ $asset->departemen ?: ($asset->karyawan?->departemen ?? 'Umum') }}"
                                         data-pic-id="{{ $asset->karyawan_penanggung_jawab_id }}"
                                         onclick="selectComboboxItem('comboPc', '{{ $asset->data_pc_id }}')">
                                        <div class="combo-item-text">
                                            <strong class="combo-item-title">{{ $asset->nama_pc }} <span class="mono" style="font-weight:600;font-size:12px;color:var(--brand-700)">({{ $asset->kode_inventaris }})</span></strong>
                                            <small class="combo-item-sub">PIC: {{ $asset->karyawan?->nama_karyawan ?? 'Tanpa PIC' }} &middot; {{ $asset->departemen ?: ($asset->karyawan?->departemen ?? 'Umum') }}</small>
                                        </div>
                                        <span class="combo-item-check"><x-icon name="check" :size="14" /></span>
                                    </div>
                                @empty
                                    <div class="combo-empty">Belum ada perangkat komputer terdaftar</div>
                                @endforelse
                                <div class="combo-empty combo-not-found" style="display:none">Tidak ada perangkat yang cocok</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. KARYAWAN PELAPOR (SEARCHABLE) --}}
                <div class="asset-control">
                    <label>Karyawan Pelapor <span class="req">*</span></label>
                    <div class="searchable-combobox" id="comboKaryawan" data-placeholder="-- Cari atau Pilih Karyawan Pelapor --">
                        <button type="button" class="combo-trigger" onclick="toggleCombobox('comboKaryawan')">
                            <span class="combo-selected-text">
                                <span class="combo-placeholder">-- Cari atau Pilih Karyawan Pelapor --</span>
                            </span>
                            <x-icon name="chevron-right" :size="15" class="combo-chev" />
                        </button>

                        <select name="pelapor_karyawan_id" id="selectKaryawan" required style="position:absolute;opacity:0;pointer-events:none;width:0;height:0">
                            <option value="">-- Pilih Karyawan --</option>
                            @foreach($karyawans as $k)
                                <option value="{{ $k->data_karyawan_id }}"
                                        data-title="{{ $k->nama_karyawan }} ({{ $k->nomor_induk_karyawan }})"
                                        data-subtitle="{{ $k->departemen }} — {{ $k->jabatan ?: 'Staf' }}"
                                        {{ old('pelapor_karyawan_id', $kerusakan->pelapor_karyawan_id) == $k->data_karyawan_id ? 'selected' : '' }}>
                                    {{ $k->nama_karyawan }} ({{ $k->nomor_induk_karyawan }}) - {{ $k->departemen }}
                                </option>
                            @endforeach
                        </select>

                        <div class="combo-dropdown">
                            <div class="combo-search-wrap">
                                <x-icon name="search" :size="15" class="combo-search-ico" />
                                <input type="text" class="combo-search-input" placeholder="Cari nama karyawan, NIK, atau departemen..." oninput="filterCombobox('comboKaryawan', this.value)" autocomplete="off">
                            </div>
                            <div class="combo-list">
                                @forelse($karyawans as $k)
                                    <div class="combo-item {{ old('pelapor_karyawan_id', $kerusakan->pelapor_karyawan_id) == $k->data_karyawan_id ? 'selected' : '' }}"
                                         data-value="{{ $k->data_karyawan_id }}"
                                         data-title="{{ $k->nama_karyawan }} ({{ $k->nomor_induk_karyawan }})"
                                         data-subtitle="{{ $k->departemen }} — {{ $k->jabatan ?: 'Staf' }}"
                                         onclick="selectComboboxItem('comboKaryawan', '{{ $k->data_karyawan_id }}')">
                                        <div class="combo-item-text">
                                            <strong class="combo-item-title">{{ $k->nama_karyawan }} <span class="mono" style="font-weight:600;font-size:12px;color:var(--brand-700)">({{ $k->nomor_induk_karyawan }})</span></strong>
                                            <small class="combo-item-sub">{{ $k->departemen }} &middot; {{ $k->jabatan ?: 'Staf' }}</small>
                                        </div>
                                        <span class="combo-item-check"><x-icon name="check" :size="14" /></span>
                                    </div>
                                @empty
                                    <div class="combo-empty">Belum ada data karyawan terdaftar</div>
                                @endforelse
                                <div class="combo-empty combo-not-found" style="display:none">Tidak ada karyawan yang cocok</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="asset-grid-3" style="margin-top:16px">
                <div class="asset-control">
                    <label>Tanggal Lapor <span class="req">*</span></label>
                    <input type="date" name="tanggal_lapor" value="{{ old('tanggal_lapor', $kerusakan->tanggal_lapor ? $kerusakan->tanggal_lapor->format('Y-m-d') : date('Y-m-d')) }}" required>
                </div>
                <div class="asset-control">
                    <label>Kategori Masalah <span class="req">*</span></label>
                    <select name="kategori_kerusakan" required>
                        @foreach(['hardware' => 'Hardware (Perangkat Keras)', 'software' => 'Software (Aplikasi / OS)', 'jaringan' => 'Jaringan & Internet', 'operasional' => 'Operasional / Human Error', 'lainnya' => 'Lainnya'] as $val => $lbl)
                            <option value="{{ $val }}" {{ old('kategori_kerusakan', $kerusakan->kategori_kerusakan) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="asset-control">
                    <label>Tingkat Urgensi <span class="req">*</span></label>
                    <select name="tingkat_urgensi" required>
                        <option value="rendah" {{ old('tingkat_urgensi', $kerusakan->tingkat_urgensi) === 'rendah' ? 'selected' : '' }}>Rendah (Pekerjaan tidak terganggu)</option>
                        <option value="sedang" {{ old('tingkat_urgensi', $kerusakan->tingkat_urgensi ?: 'sedang') === 'sedang' ? 'selected' : '' }}>Sedang (Bisa bekerja sebagian)</option>
                        <option value="tinggi" {{ old('tingkat_urgensi', $kerusakan->tingkat_urgensi) === 'tinggi' ? 'selected' : '' }}>Tinggi (Operasional terhambat)</option>
                        <option value="kritis" {{ old('tingkat_urgensi', $kerusakan->tingkat_urgensi) === 'kritis' ? 'selected' : '' }}>Kritis (PC mati total / Emergency)</option>
                    </select>
                </div>
            </div>

            <div class="asset-control" style="margin-top:16px">
                <label>Ringkasan Kendala / Judul Kerusakan <span class="req">*</span></label>
                <input type="text" name="judul_kerusakan" value="{{ old('judul_kerusakan', $kerusakan->judul_kerusakan) }}" placeholder="Contoh: PC sering mati mendadak saat membuka aplikasi produksi" required maxlength="150">
            </div>

            <div class="asset-control" style="margin-top:16px">
                <label>Deskripsi Detail Gejala Kerusakan <span class="req">*</span></label>
                <textarea name="deskripsi_kerusakan" rows="3" placeholder="Jelaskan secara rinci kronologi kendala, pesan error yang muncul, atau kondisi fisik unit..." required style="width:100%;padding:10px;border:1px solid var(--line);border-radius:10px">{{ old('deskripsi_kerusakan', $kerusakan->deskripsi_kerusakan) }}</textarea>
            </div>

            <div class="asset-control" style="margin-top:16px">
                <label>Foto Kerusakan (Opsional)</label>
                <input type="file" name="foto_kerusakan" accept="image/*" style="border:1px dashed #cbd5e1;padding:8px;border-radius:10px;width:100%;background:#f8fafc">
                @if($kerusakan->foto_kerusakan)
                    <div style="margin-top:8px;font-size:12px;color:var(--muted)">Foto saat ini: <a href="{{ asset('storage/' . $kerusakan->foto_kerusakan) }}" target="_blank" class="code-pill">Lihat Foto</a></div>
                @endif
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:24px;padding-top:16px;border-top:1px solid #f1f5f9">
                <a class="btn btn-outline" href="{{ route('kerusakan.index') }}">Batal</a>
                <button class="btn" type="submit">
                    <x-icon name="send" :size="15" />{{ $kerusakan->exists ? 'Simpan Perubahan Laporan' : 'Kirim Laporan Trouble' }}
                </button>
            </div>
        </div>
    </div>
</form>

<script>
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

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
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
    const emptyEl = wrap.querySelector('.combo-not-found');
    if (emptyEl) {
        emptyEl.style.display = visibleCount === 0 ? 'block' : 'none';
    }
}

function selectComboboxItem(comboId, val) {
    const wrap = document.getElementById(comboId);
    if (!wrap) return;
    const select = wrap.querySelector('select');
    if (select) {
        select.value = val;
        select.dispatchEvent(new Event('change'));
    }

    let foundItem = null;
    wrap.querySelectorAll('.combo-item').forEach(el => {
        if (String(el.getAttribute('data-value')) === String(val)) {
            el.classList.add('selected');
            foundItem = el;
            setComboDisplay(comboId, el.getAttribute('data-title'), el.getAttribute('data-subtitle'));
        } else {
            el.classList.remove('selected');
        }
    });

    // Otomatis sarankan / pilih PIC saat memilih PC
    if (comboId === 'comboPc' && foundItem) {
        const picId = foundItem.getAttribute('data-pic-id');
        const karyawanSelect = document.getElementById('selectKaryawan');
        if (picId && karyawanSelect && (!karyawanSelect.value || karyawanSelect.value === '')) {
            selectComboboxItem('comboKaryawan', picId);
        }
    }

    wrap.classList.remove('open');
}

function setComboDisplay(comboId, title, subtitle) {
    const wrap = document.getElementById(comboId);
    if (!wrap) return;
    const textContainer = wrap.querySelector('.combo-selected-text');
    if (!textContainer) return;
    if (title) {
        textContainer.innerHTML = `<span class="combo-selected-title">${title}</span> <span class="combo-selected-sub">${subtitle ? '· ' + subtitle : ''}</span>`;
    } else {
        const placeholder = wrap.getAttribute('data-placeholder') || '-- Pilih --';
        textContainer.innerHTML = `<span class="combo-placeholder">${placeholder}</span>`;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    ['comboPc', 'comboKaryawan'].forEach(id => {
        const wrap = document.getElementById(id);
        if (!wrap) return;
        const select = wrap.querySelector('select');
        if (select && select.value) {
            const selectedOpt = select.options[select.selectedIndex];
            if (selectedOpt && selectedOpt.value) {
                setComboDisplay(id, selectedOpt.getAttribute('data-title'), selectedOpt.getAttribute('data-subtitle'));
            }
        }
    });

    const selectPcInit = document.getElementById('selectPc');
    const selectKaryawanInit = document.getElementById('selectKaryawan');
    if (selectPcInit && selectPcInit.value && selectKaryawanInit && !selectKaryawanInit.value) {
        const opt = selectPcInit.options[selectPcInit.selectedIndex];
        const picId = opt ? opt.getAttribute('data-pic-id') : '';
        if (picId) {
            selectComboboxItem('comboKaryawan', picId);
        }
    }

    const form = document.querySelector('form[action*="kerusakan"]');
    if (form) {
        form.addEventListener('submit', function(e) {
            const selectPc = document.getElementById('selectPc');
            const selectKaryawan = document.getElementById('selectKaryawan');
            if (selectPc && !selectPc.value) {
                e.preventDefault();
                alert('Silakan pilih perangkat komputer terlebih dahulu.');
                toggleCombobox('comboPc');
                return false;
            }
            if (selectKaryawan && !selectKaryawan.value) {
                e.preventDefault();
                alert('Silakan pilih karyawan pelapor terlebih dahulu.');
                toggleCombobox('comboKaryawan');
                return false;
            }
        });
    }
});
</script>
@endsection
