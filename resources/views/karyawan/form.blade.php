@extends('layouts.app')

@section('content')
<x-page-header 
    :title="$karyawan->exists ? 'Edit Data Karyawan' : 'Tambah Karyawan Baru'" 
    subtitle="Masukkan identitas, departemen, jabatan, dan kontak karyawan PT. Mada Wiki Tunggal." 
    :crumbs="[['Master', route('karyawan.index')], ['Karyawan', route('karyawan.index')], $karyawan->exists ? 'Edit' : 'Tambah']">
    <x-slot:actions>
        <a class="btn btn-outline" href="{{ route('karyawan.index') }}"><x-icon name="arrow-left" :size="15" />Kembali</a>
    </x-slot:actions>
</x-page-header>

<form method="post" action="{{ $karyawan->exists ? route('karyawan.update', $karyawan) : route('karyawan.store') }}">
    @csrf
    @if($karyawan->exists) @method('PUT') @endif

    <div class="detail-grid even" style="align-items:stretch">
        {{-- PANEL 1: IDENTITAS & KEPEGAWAIAN --}}
        <div class="panel mb-0" style="display:flex;flex-direction:column">
            <div class="panel-body" style="flex:1">
                <div class="section-title"><span class="num">1</span>Identitas &amp; Kepegawaian</div>
                <input type="hidden" name="nomor_induk_karyawan" id="nikInput" value="{{ old('nomor_induk_karyawan', $karyawan->nomor_induk_karyawan ?: ($defaultNik ?? '')) }}">
                <input type="hidden" name="data_departemen_id" id="dataDepartemenIdInput" value="{{ old('data_departemen_id', $karyawan->data_departemen_id) }}">

                <div class="field">
                    <label>Nama Lengkap *</label>
                    <input type="text" name="nama_karyawan" id="namaKaryawanInput" value="{{ old('nama_karyawan', $karyawan->nama_karyawan) }}" placeholder="Contoh: Budi Hartono" oninput="updateSmartNik()" required>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label>Tanggal Masuk Karyawan *</label>
                        <input type="date" name="tanggal_masuk" id="tanggalMasukInput" value="{{ old('tanggal_masuk', $karyawan->tanggal_masuk ? $karyawan->tanggal_masuk->format('Y-m-d') : now()->toDateString()) }}" onchange="updateSmartNik()" required>
                    </div>
                    <div class="field">
                        <label>Jabatan *</label>
                        @php
                            $jabatanList = [
                                'Direktur',
                                'General Manager',
                                'Manager',
                                'Kepala Bagian',
                                'Koordinator',
                                'Foreman',
                                'Leader',
                                'Setter',
                                'Staff',
                                'Magang',
                            ];
                            $currentJabatan = old('jabatan', $karyawan->jabatan);
                        @endphp
                        <select name="jabatan" required>
                            <option value="">-- Pilih Jabatan --</option>
                            @foreach($jabatanList as $jbt)
                                <option value="{{ $jbt }}" {{ $currentJabatan === $jbt ? 'selected' : '' }}>{{ $jbt }}</option>
                            @endforeach
                            @if($currentJabatan && !in_array($currentJabatan, $jabatanList, true))
                                <option value="{{ $currentJabatan }}" selected>{{ $currentJabatan }}</option>
                            @endif
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field span-2" id="departemenField">
                        <label>Departemen *</label>
                        <select name="departemen" id="departemenSelect" required onchange="onDepartemenChange(this)">
                            <option value="" data-id="" data-kode="" data-subs="" data-seq="01">-- Pilih Departemen --</option>
                            @foreach($departemenOptions as $opt)
                                @php
                                    $isSelected = (old('data_departemen_id', $karyawan->data_departemen_id) == $opt->data_departemen_id)
                                        || (old('departemen', $karyawan->departemen) === $opt->kode_departemen)
                                        || (old('departemen', $karyawan->departemen) === $opt->nama_departemen);
                                @endphp
                                <option
                                    value="{{ $opt->kode_departemen }}"
                                    data-id="{{ $opt->data_departemen_id }}"
                                    data-loc="{{ $opt->lokasi_gedung }}"
                                    data-kode="{{ $opt->kode_departemen }}"
                                    data-subs="{{ $opt->keterangan }}"
                                    data-seq="{{ str_pad((string) ($opt->next_seq ?? 1), 2, '0', STR_PAD_LEFT) }}"
                                    {{ $isSelected ? 'selected' : '' }}>
                                    {{ $opt->kode_departemen }} — {{ $opt->nama_departemen }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field" id="subDepartemenField" style="display:none">
                        <label>Sub Departemen <small class="muted" style="font-weight:400;font-size:11px">(Khusus bagian operasional)</small></label>
                        <select name="sub_departemen" id="subDepartemenSelect">
                            <option value="">-- Pilih Sub Departemen --</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- PANEL 2: LOKASI, KONTAK & STATUS --}}
        <div class="panel mb-0" style="display:flex;flex-direction:column">
            <div class="panel-body" style="flex:1">
                <div class="section-title"><span class="num">2</span>Lokasi, Kontak &amp; Status</div>

                <div class="field">
                    <label>Lokasi Kerja / Gedung</label>
                    <input type="text" name="lokasi_kerja" id="lokasiKerjaInput" value="{{ old('lokasi_kerja', $karyawan->lokasi_kerja) }}" placeholder="Contoh: Gedung Utama Lt. 2 / Plant 1">
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label>Telepon / WhatsApp</label>
                        <input type="text" name="nomor_telepon" value="{{ old('nomor_telepon', $karyawan->nomor_telepon) }}" placeholder="Contoh: 081290001122">
                    </div>
                    <div class="field">
                        <label>Email Perusahaan</label>
                        <input type="email" name="surel" value="{{ old('surel', $karyawan->surel) }}" placeholder="Contoh: nama@mwt.co.id">
                    </div>
                </div>

                <div class="field">
                    <label>Status Karyawan *</label>
                    <select name="status_karyawan" required>
                        <option value="aktif" {{ old('status_karyawan', $karyawan->status_karyawan) === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="tidak_aktif" {{ old('status_karyawan', $karyawan->status_karyawan) === 'tidak_aktif' ? 'selected' : '' }}>Tidak aktif</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="panel" style="margin-top:22px">
        <div class="form-actions" style="border-top:0">
            <button class="btn" type="submit"><x-icon name="save" :size="16" />Simpan Data Karyawan</button>
            <a class="btn btn-outline" href="{{ route('karyawan.index') }}">Batal</a>
        </div>
    </div>
</form>

<script>
const isEditMode = {{ $karyawan->exists ? 'true' : 'false' }};

function extractTwoFrontNameCode(name) {
    const cleaned = (name || '').replace(/[^A-Za-z\s]/g, '').trim();
    if (!cleaned) return { code: '00', letters: '-' };

    const words = cleaned.split(/\s+/).filter(Boolean);
    let char1 = 'A';
    let char2 = 'A';

    if (words.length >= 2) {
        // Ambil huruf depan dari 2 suku kata pertama
        char1 = words[0][0].toUpperCase();
        char2 = words[1][0].toUpperCase();
    } else if (words.length === 1) {
        char1 = words[0][0].toUpperCase();
        char2 = words[0].length >= 2 ? words[0][1].toUpperCase() : char1;
    }

    const d1 = (char1.charCodeAt(0) - 64) % 10;
    const d2 = (char2.charCodeAt(0) - 64) % 10;

    return {
        code: `${d1}${d2}`,
        letters: `${char1},${char2}`
    };
}

function getDateCode(dateStr) {
    if (!dateStr || !/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) {
        return "{{ now()->format('ymd') }}";
    }
    const parts = dateStr.split('-');
    return parts[0].slice(2) + parts[1] + parts[2]; // YYMMDD
}

function updateSmartNik() {
    if (isEditMode) return;
    const select = document.getElementById('departemenSelect');
    const nameInput = document.getElementById('namaKaryawanInput');
    const dateInput = document.getElementById('tanggalMasukInput');
    const nikInput = document.getElementById('nikInput');
    if (!select || !nikInput) return;

    const selectedOption = select.options[select.selectedIndex];
    const kode = selectedOption ? (selectedOption.getAttribute('data-kode') || '') : '';
    const seq = selectedOption ? (selectedOption.getAttribute('data-seq') || '01') : '01';
    const dateCode = getDateCode(dateInput ? dateInput.value : '');
    const nameInfo = extractTwoFrontNameCode(nameInput ? nameInput.value : '');

    if (!kode) {
        nikInput.value = '';
        return;
    }

    const finalNik = `${dateCode}.${nameInfo.code}${seq}.${kode}`;
    nikInput.value = finalNik;
}

function updateSubDepartemen(initialVal) {
    const deptSelect = document.getElementById('departemenSelect');
    const subSelect = document.getElementById('subDepartemenSelect');
    const subField = document.getElementById('subDepartemenField');
    const deptField = document.getElementById('departemenField');
    if (!deptSelect || !subSelect || !subField || !deptField) return;

    const selectedOption = deptSelect.options[deptSelect.selectedIndex];
    const rawSubs = selectedOption ? (selectedOption.getAttribute('data-subs') || '') : '';
    const currentVal = (initialVal !== undefined ? initialVal : subSelect.value || '').trim().toUpperCase();

    const items = rawSubs ? rawSubs.split(',').map(s => s.trim().toUpperCase()).filter(Boolean) : [];

    if (items.length === 0) {
        // Departemen ini tidak memiliki sub bagian: sembunyikan kolom sub departemen & lebarkan kolom Departemen
        subField.style.display = 'none';
        deptField.classList.add('span-2');
        subSelect.innerHTML = '<option value="">-- Tanpa Sub Departemen --</option>';
        subSelect.value = '';
        return;
    }

    // Departemen memiliki sub bagian (misal: Produksi): tampilkan kolom sub departemen otomatis
    deptField.classList.remove('span-2');
    subField.style.display = 'block';

    subSelect.innerHTML = '';
    const defaultOpt = document.createElement('option');
    defaultOpt.value = '';
    defaultOpt.textContent = '-- Pilih Sub Departemen --';
    subSelect.appendChild(defaultOpt);

    let hasSelected = false;
    items.forEach(item => {
        const opt = document.createElement('option');
        opt.value = item;
        opt.textContent = item;
        if (currentVal && currentVal === item) {
            opt.selected = true;
            hasSelected = true;
        }
        subSelect.appendChild(opt);
    });

    if (!hasSelected) {
        defaultOpt.selected = true;
    }
}

function onDepartemenChange(select) {
    const locInput = document.getElementById('lokasiKerjaInput');
    const deptIdInput = document.getElementById('dataDepartemenIdInput');
    const selectedOption = select.options[select.selectedIndex];
    if (selectedOption) {
        const loc = selectedOption.getAttribute('data-loc');
        const deptId = selectedOption.getAttribute('data-id');
        if (loc && locInput && (!locInput.value || locInput.value.trim() === '')) {
            locInput.value = loc;
        }
        if (deptIdInput) {
            deptIdInput.value = deptId || '';
        }
    }
    updateSubDepartemen();
    updateSmartNik();
}

document.addEventListener('DOMContentLoaded', function() {
    updateSubDepartemen("{{ old('sub_departemen', $karyawan->sub_departemen ?? '') }}");
    updateSmartNik();
});
</script>
@endsection
