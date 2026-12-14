@extends('layouts.app')

@section('content')
@php
    $currentKat = old('kategori', $asset->kategori ?: 'PC');
    $backRoute = in_array($currentKat, ['PC', 'Laptop'], true) ? route('assets.index', ['kategori' => $currentKat]) : route('assets.index');
@endphp
<x-page-header
    :title="($asset->exists ? 'Edit Aset ' : 'Tambah Aset ') . $currentKat"
    :crumbs="[['Data Aset', route('assets.index')], [$currentKat, $backRoute], $asset->exists ? 'Edit' : 'Tambah']">
    <x-slot:actions>
        <a class="btn btn-outline" href="{{ $backRoute }}"><x-icon name="arrow-left" :size="15" />Kembali</a>
    </x-slot:actions>
</x-page-header>

<form method="post" action="{{ $asset->exists ? route('assets.update', $asset) : route('assets.store') }}" enctype="multipart/form-data">
    @csrf
    @if($asset->exists)
        @method('PUT')
        <input type="hidden" name="kode_inventaris" value="{{ $asset->kode_inventaris }}">
    @endif

    <div class="asset-form-card">
        <!-- Top bar: Kategori terpilih & Ganti kategori -->
        <div class="asset-category-bar">
            <div class="cat-info">
                Kategori terpilih: <strong id="kategoriLabel">{{ old('kategori', $asset->kategori ?: 'PC') }}</strong>
            </div>
            <button type="button" class="cat-change" onclick="openCategoryModal()">Ganti kategori</button>
            <input type="hidden" name="kategori" id="kategoriInput" value="{{ old('kategori', $asset->kategori ?: 'PC') }}">
        </div>

        <!-- Row 1: Merek, Model, Nomor Seri -->
        <div class="asset-grid-3">
            <div class="asset-control">
                <label>Merek <span class="req">*</span></label>
                <input type="text" name="merek" value="{{ old('merek', $asset->merek) }}" placeholder="Masukkan brand aset" required>
            </div>
            <div class="asset-control">
                <label>Model <span class="req">*</span></label>
                <input type="text" name="model" value="{{ old('model', $asset->model) }}" placeholder="Masukkan model aset" required>
            </div>
            <div class="asset-control">
                <label>Nomor Seri (Opsional)</label>
                <input type="text" name="nomor_seri" value="{{ old('nomor_seri', $asset->nomor_seri) }}">
            </div>
        </div>

        <!-- Row 2: Alias, Departemen Pemilik, Status Penggunaan -->
        <div class="asset-grid-3">
            <div class="asset-control">
                <label>Alias (Opsional)</label>
                <input type="text" name="alias" value="{{ old('alias', $asset->alias) }}" placeholder="Masukkan alias atau nama panggilan aset">
            </div>
            <div class="asset-control">
                <label>Departemen Pemilik <span class="req">*</span></label>
                <select name="departemen_pemilik" required>
                    <option value="">--Pilih--</option>
                    @foreach($departemenList as $dept)
                        <option value="{{ $dept }}" {{ old('departemen_pemilik', $asset->departemen_pemilik ?: $asset->departemen) === $dept ? 'selected' : '' }}>{{ $dept }}</option>
                    @endforeach
                </select>
            </div>
            <div class="asset-control">
                <label>Status Penggunaan <span class="req">*</span></label>
                <select name="status_penggunaan" required>
                    <option value="">--Pilih--</option>
                    @foreach($statusPenggunaanList as $sp)
                        <option value="{{ $sp }}" {{ old('status_penggunaan', $asset->status_penggunaan ?: 'Digunakan') === $sp ? 'selected' : '' }}>{{ $sp }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Row 3: Kondisi, Peremajaan, PIC/Pengguna -->
        <div class="asset-grid-3">
            <div class="asset-control">
                <label>Kondisi <span class="req">*</span></label>
                <select name="kondisi" required>
                    <option value="">--Pilih--</option>
                    @foreach($kondisiList as $knd)
                        <option value="{{ $knd }}" {{ old('kondisi', $asset->kondisi ?: 'Baik') === $knd ? 'selected' : '' }}>{{ $knd }}</option>
                    @endforeach
                </select>
            </div>
            <div class="asset-control toggle-field-wrap">
                <label>Peremajaan</label>
                <div class="toggle-action-row">
                    <label class="ui-switch" for="perluPeremajaanToggle">
                        <input type="checkbox" id="perluPeremajaanToggle" name="perlu_peremajaan" value="1" {{ old('perlu_peremajaan', $asset->perlu_peremajaan) ? 'checked' : '' }}>
                        <span class="ui-switch-slider"></span>
                    </label>
                    <span onclick="document.getElementById('perluPeremajaanToggle').click()">Perlu Peremajaan</span>
                </div>
                <div class="asset-helper-text">Tandai jika perangkat ini membutuhkan peremajaan/penggantian.</div>
            </div>
            <div class="asset-control">
                <label>PIC/Pengguna <span class="req">*</span></label>
                <input 
                    type="text" 
                    id="picPenggunaInput" 
                    name="pic_pengguna" 
                    list="karyawanDataList" 
                    value="{{ old('pic_pengguna', $asset->karyawan ? ($asset->karyawan->nama_karyawan . ' (' . $asset->karyawan->nomor_induk_karyawan . ')') : '') }}" 
                    placeholder="Masukkan PIC atau pengguna" 
                    autocomplete="off" 
                    required>
                <input type="hidden" name="karyawan_penanggung_jawab_id" id="karyawanIdHidden" value="{{ old('karyawan_penanggung_jawab_id', $asset->karyawan_penanggung_jawab_id) }}">
                <datalist id="karyawanDataList">
                    @foreach($karyawanList as $k)
                        <option value="{{ $k->nama_karyawan }} ({{ $k->nomor_induk_karyawan }})" 
                                data-id="{{ $k->data_karyawan_id }}" 
                                data-dept="{{ $k->departemen }}" 
                                data-sub="{{ $k->sub_departemen }}" 
                                data-loc="{{ $k->lokasi_kerja }}">
                            {{ $k->nama_karyawan }} · {{ $k->nomor_induk_karyawan }} · {{ $k->departemen }} @if($k->sub_departemen) ({{ $k->sub_departemen }}) @endif
                        </option>
                    @endforeach
                </datalist>
            </div>
        </div>

        <!-- Row 4: Departemen Pengguna, (Sub Departemen Otomatis), Lokasi Aset, Area Aset -->
        <div class="asset-grid-3" id="rowDepartemenPengguna">
            <div class="asset-control" id="departemenPenggunaField">
                <label>Departemen Pengguna <span class="req">*</span></label>
                <select name="departemen_pengguna" id="departemenPenggunaSelect" required onchange="onDepartemenPenggunaChange(this)">
                    <option value="" data-subs="" data-kode="">--Pilih--</option>
                    @if(isset($departemenOptions) && count($departemenOptions) > 0)
                        @foreach($departemenOptions as $dept)
                            @php
                                $curDept = old('departemen_pengguna', $asset->departemen_pengguna ?: $asset->departemen);
                                $isSel = ($curDept === $dept->nama_departemen) || ($curDept === $dept->kode_departemen);
                            @endphp
                            <option value="{{ $dept->nama_departemen }}" 
                                    data-kode="{{ $dept->kode_departemen }}" 
                                    data-subs="{{ $dept->keterangan }}" 
                                    data-loc="{{ $dept->lokasi_gedung }}" 
                                    {{ $isSel ? 'selected' : '' }}>
                                {{ $dept->nama_departemen }}
                            </option>
                        @endforeach
                    @else
                        @foreach($departemenList as $dept)
                            <option value="{{ $dept }}" {{ old('departemen_pengguna', $asset->departemen_pengguna ?: $asset->departemen) === $dept ? 'selected' : '' }}>{{ $dept }}</option>
                        @endforeach
                    @endif
                </select>
            </div>
            <div class="asset-control" id="subDepartemenPenggunaField" style="display:none">
                <label>Sub Departemen <span class="req">*</span></label>
                <select name="sub_departemen" id="subDepartemenPenggunaSelect">
                    <option value="">--Pilih Sub Departemen--</option>
                </select>
                <div class="asset-helper-text">Bagian operasional departemen terkait.</div>
            </div>
            <div class="asset-control">
                <label>Lokasi Aset (Opsional)</label>
                <select name="lokasi_aset" id="lokasiAsetSelect">
                    <option value="">--Pilih--</option>
                    @foreach($lokasiList as $lok)
                        <option value="{{ $lok }}" {{ old('lokasi_aset', $asset->lokasi_perangkat) === $lok ? 'selected' : '' }}>{{ $lok }}</option>
                    @endforeach
                </select>
            </div>
            <div class="asset-control">
                <label>Area Aset (Opsional)</label>
                <select name="area_aset">
                    <option value="">--Pilih--</option>
                    @foreach($areaList as $area)
                        <option value="{{ $area }}" {{ old('area_aset', $asset->area_aset) === $area ? 'selected' : '' }}>{{ $area }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Row 5: Tanggal Beli, Negara Asal, Kepemilikan Aset -->
        <div class="asset-grid-3">
            <div class="asset-control">
                <label>Tanggal Beli <span class="req">*</span></label>
                <input type="date" name="tanggal_beli" value="{{ old('tanggal_beli', optional($asset->tanggal_beli ?: $asset->tanggal_perolehan)->format('Y-m-d') ?: now()->format('Y-m-d')) }}" required>
            </div>
            <div class="asset-control">
                <label>Negara Asal / Pembuat (Opsional)</label>
                <input type="text" name="negara_asal" value="{{ old('negara_asal', $asset->negara_asal) }}" placeholder="Masukkan negara asal">
            </div>
            <div class="asset-control">
                <label>Kepemilikan Aset <span class="req">*</span></label>
                <select name="kepemilikan_aset" required>
                    <option value="">--Pilih--</option>
                    @foreach($kepemilikanList as $kp)
                        <option value="{{ $kp }}" {{ old('kepemilikan_aset', $asset->kepemilikan_aset ?: 'Milik Perusahaan') === $kp ? 'selected' : '' }}>{{ $kp }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Row 6: Nilai Perolehan & Gambar Aset -->
        <div class="asset-grid-2">
            <div class="asset-control">
                <label>Nilai Perolehan <span class="req">*</span></label>
                <div class="currency-input-group">
                    <div class="currency-tag">Rp</div>
                    <input 
                        type="text" 
                        name="nilai_perolehan" 
                        id="nilaiPerolehanInput" 
                        value="{{ old('nilai_perolehan', $asset->nilai_perolehan ? number_format((float)$asset->nilai_perolehan, 0, ',', '.') : '') }}" 
                        placeholder="Masukkan nilai aset" 
                        required>
                </div>
                <div class="asset-helper-text">Harga beli saat aset diperoleh. Dasar perhitungan penyusutan &amp; nilai pertanggungan.</div>
            </div>
            <div class="asset-control">
                <label>Gambar Aset (opsional)</label>
                <div class="asset-file-box" onclick="document.getElementById('gambarAsetInput').click()">
                    <div class="file-btn">Pilih File</div>
                    <div class="file-name-label" id="fileNameLabel">{{ $asset->gambar_aset ? basename($asset->gambar_aset) : 'Tidak ada file yang dipilih' }}</div>
                    <input type="file" id="gambarAsetInput" name="gambar_aset" accept="image/*" onchange="updateFileName(this)">
                </div>
            </div>
        </div>

        <!-- Row 7: Detail / Spek (opsional) -->
        <div class="asset-grid-full">
            <div class="asset-control">
                <label>Detail / Spek (opsional)</label>
                <textarea name="detail_spek" placeholder="Masukkan deskripsi berupa spesifikasi atau detail lainnya yang berkaitan dengan aset tersebut">{{ old('detail_spek', $asset->detail_spek ?: $asset->keterangan) }}</textarea>
            </div>
        </div>

        <!-- Section: Spesifikasi Komputer & Laptop -->
        <div class="asset-subheading">
            <h3>Spesifikasi Komputer &amp; Laptop</h3>
            <p>Data opsional pelengkap aset — boleh dikosongkan.</p>
        </div>

        <!-- Spec Row 1: Processor, RAM, SSD -->
        <div class="asset-grid-3">
            <div class="asset-control">
                <label>Processor</label>
                <input type="text" name="prosesor" value="{{ old('prosesor', $asset->prosesor) }}" placeholder="Intel Core i5-10400 @ 2.9GHz">
                <div class="asset-helper-text">Salin apa adanya dari dxdiag / Task Manager.</div>
            </div>
            <div class="asset-control">
                <label>RAM</label>
                <input type="text" name="ram" value="{{ old('ram', $asset->ram) }}" placeholder="8 GB">
                <div class="asset-helper-text">Tulis angka + satuan.</div>
            </div>
            <div class="asset-control">
                <label>SSD (GB)</label>
                <input type="text" name="ssd_gb" value="{{ old('ssd_gb', $asset->ssd_gb) }}" placeholder="512">
                <div class="asset-helper-text">Angka saja dalam GB. 1 TB ditulis 1024.</div>
            </div>
        </div>

        <!-- Spec Row 2: HDD, VGA, Sistem Operasi -->
        <div class="asset-grid-3">
            <div class="asset-control">
                <label>HDD (GB)</label>
                <input type="text" name="hdd_gb" value="{{ old('hdd_gb', $asset->hdd_gb) }}" placeholder="1024">
                <div class="asset-helper-text">Angka saja dalam GB. Kosongkan bila tidak ada.</div>
            </div>
            <div class="asset-control">
                <label>VGA</label>
                <input type="text" name="vga" value="{{ old('vga', $asset->vga) }}" placeholder="Intel UHD Graphics 620">
                <div class="asset-helper-text">Kalau ada dua kartu, tulis keduanya.</div>
            </div>
            <div class="asset-control">
                <label>Sistem Operasi</label>
                <input type="text" name="sistem_operasi" value="{{ old('sistem_operasi', $asset->sistem_operasi ?: 'Windows 11 Pro 64-bit') }}" placeholder="Windows 11 Pro 64-bit">
                <div class="asset-helper-text">Termasuk edisi &amp; arsitekturnya.</div>
            </div>
        </div>

        <!-- Spec Row 3: MAC Address -->
        <div class="asset-grid-3">
            <div class="asset-control">
                <label>MAC Address</label>
                <input type="text" name="mac_address" value="{{ old('mac_address', $asset->mac_address) }}" placeholder="A4:C3:F0:11:22:33">
                <div class="asset-helper-text">Ambil dari 'ipconfig /all' (Physical Address). Medan mengikuti kategori aset. Isian ini yang nanti mengisi formulir Serah Terima secara otomatis.</div>
            </div>
            <div></div>
            <div></div>
        </div>

        <!-- Section: Data Lainnya (opsional) -->
        <div class="asset-subheading">
            <h3>Data Lainnya (opsional)</h3>
        </div>

        <div id="customDataContainer">
            @php
                $existingData = old('data_lainnya_kunci') 
                    ? array_map(fn($k, $v) => ['kunci' => $k, 'nilai' => $v], old('data_lainnya_kunci'), old('data_lainnya_nilai', []))
                    : ($asset->data_lainnya ?: [['kunci' => '', 'nilai' => '']]);
            @endphp

            @foreach($existingData as $item)
                <div class="custom-data-row">
                    <div class="custom-key">
                        <input type="text" name="data_lainnya_kunci[]" value="{{ $item['kunci'] ?? '' }}" placeholder="Nama data (mis. Plat Nomor)">
                    </div>
                    <div class="custom-val">
                        <input type="text" name="data_lainnya_nilai[]" value="{{ $item['nilai'] ?? '' }}" placeholder="Nilai data">
                    </div>
                    <button type="button" class="btn-row-delete" onclick="removeDataRow(this)">Hapus</button>
                </div>
            @endforeach
        </div>

        <button type="button" class="btn-add-other" onclick="appendDataRow()">+ Tambah data lainnya</button>

        <!-- Bottom Actions -->
        <div class="asset-form-bottom-actions">
            <button type="submit" name="action" value="save" class="btn-asset-primary">Simpan</button>
            <button type="submit" name="action" value="draft" class="btn-asset-draft">Simpan Draft</button>
            <span class="asset-draft-helper-note">Isian disimpan otomatis sebagai draft. Foto tidak ikut tersimpan.</span>
        </div>
    </div>
</form>

<!-- Modal Ganti Kategori -->
<div id="categoryModal" class="category-modal-backdrop" onclick="if(event.target === this) closeCategoryModal()">
    <div class="category-modal-box">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
            <h3 style="margin:0;font-size:17px;font-weight:700;color:#111827">Pilih Kategori Aset</h3>
            <button type="button" onclick="closeCategoryModal()" class="icon-btn" style="border:0"><x-icon name="x" :size="18" /></button>
        </div>
        <p style="font-size:13px;color:#6b7280;margin:0 0 16px">Pilih tipe kategori perangkat IT yang didaftarkan:</p>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            @foreach(['PC', 'Laptop', 'Server', 'Printer / Scanner', 'Jaringan / Switch', 'Periferal Lainnya'] as $cat)
                <button type="button" onclick="selectCategory('{{ $cat }}')" class="btn btn-outline" style="justify-content:flex-start;padding:12px 14px;height:auto;font-size:13px;font-weight:600">
                    <x-icon name="check-circle" :size="15" /> {{ $cat }}
                </button>
            @endforeach
        </div>
    </div>
</div>

<script>
function openCategoryModal() {
    document.getElementById('categoryModal').classList.add('open');
}
function closeCategoryModal() {
    document.getElementById('categoryModal').classList.remove('open');
}
function selectCategory(cat) {
    document.getElementById('kategoriInput').value = cat;
    document.getElementById('kategoriLabel').textContent = cat;
    closeCategoryModal();
}

function updateFileName(input) {
    const label = document.getElementById('fileNameLabel');
    if (input.files && input.files.length > 0) {
        label.textContent = input.files[0].name;
    } else {
        label.textContent = 'Tidak ada file yang dipilih';
    }
}

function appendDataRow() {
    const container = document.getElementById('customDataContainer');
    const row = document.createElement('div');
    row.className = 'custom-data-row';
    row.innerHTML = `
        <div class="custom-key">
            <input type="text" name="data_lainnya_kunci[]" placeholder="Nama data (mis. Plat Nomor)">
        </div>
        <div class="custom-val">
            <input type="text" name="data_lainnya_nilai[]" placeholder="Nilai data">
        </div>
        <button type="button" class="btn-row-delete" onclick="removeDataRow(this)">Hapus</button>
    `;
    container.appendChild(row);
}

function removeDataRow(btn) {
    const row = btn.closest('.custom-data-row');
    const container = document.getElementById('customDataContainer');
    if (container.querySelectorAll('.custom-data-row').length > 1) {
        row.remove();
    } else {
        row.querySelectorAll('input').forEach(i => i.value = '');
    }
}

// Sub Departemen Pengguna Dynamic Handler
function updateSubDepartemenPengguna(initialVal) {
    const deptSelect = document.getElementById('departemenPenggunaSelect');
    const subSelect = document.getElementById('subDepartemenPenggunaSelect');
    const subField = document.getElementById('subDepartemenPenggunaField');
    const row = document.getElementById('rowDepartemenPengguna');
    if (!deptSelect || !subSelect || !subField || !row) return;

    const selectedOption = deptSelect.options[deptSelect.selectedIndex];
    const rawSubs = selectedOption ? (selectedOption.getAttribute('data-subs') || '') : '';
    const items = rawSubs.split(',')
        .map(s => s.trim())
        .filter(s => s.length > 0);

    if (items.length === 0) {
        subField.style.display = 'none';
        subSelect.required = false;
        subSelect.innerHTML = '<option value="">-- Tanpa Sub Departemen --</option>';
        subSelect.value = '';
        row.classList.remove('asset-grid-4');
        row.classList.add('asset-grid-3');
        return;
    }

    subField.style.display = 'flex';
    subSelect.required = true;
    subSelect.innerHTML = '';
    row.classList.remove('asset-grid-3');
    row.classList.add('asset-grid-4');

    const defaultOpt = document.createElement('option');
    defaultOpt.value = '';
    defaultOpt.textContent = '--Pilih Sub Departemen--';
    subSelect.appendChild(defaultOpt);

    let hasSelected = false;
    items.forEach(item => {
        const opt = document.createElement('option');
        opt.value = item;
        opt.textContent = item;
        if (initialVal && initialVal.toString().trim().toUpperCase() === item.toUpperCase()) {
            opt.selected = true;
            hasSelected = true;
        }
        subSelect.appendChild(opt);
    });

    if (initialVal && !hasSelected) {
        const opt = document.createElement('option');
        opt.value = initialVal;
        opt.textContent = initialVal;
        opt.selected = true;
        subSelect.appendChild(opt);
    }
}

function onDepartemenPenggunaChange(select) {
    updateSubDepartemenPengguna();
}

// Auto-fill from Karyawan datalist
const picInput = document.getElementById('picPenggunaInput');
const karyawanIdHidden = document.getElementById('karyawanIdHidden');
const deptSelect = document.getElementById('departemenPenggunaSelect');
const locSelect = document.getElementById('lokasiAsetSelect');

picInput?.addEventListener('input', function() {
    const val = this.value;
    const options = document.querySelectorAll('#karyawanDataList option');
    let matched = null;
    options.forEach(opt => {
        if (opt.value === val) {
            matched = opt;
        }
    });

    if (matched) {
        karyawanIdHidden.value = matched.getAttribute('data-id') || '';
        const dept = matched.getAttribute('data-dept');
        const sub = matched.getAttribute('data-sub');
        const loc = matched.getAttribute('data-loc');

        if (dept && deptSelect) {
            for (let i = 0; i < deptSelect.options.length; i++) {
                const optVal = deptSelect.options[i].value;
                const optKode = deptSelect.options[i].getAttribute('data-kode');
                if (optVal === dept || (optKode && optKode === dept)) {
                    deptSelect.selectedIndex = i;
                    break;
                }
            }
        }
        if (loc && locSelect) {
            for (let i = 0; i < locSelect.options.length; i++) {
                if (locSelect.options[i].value === loc) {
                    locSelect.selectedIndex = i;
                    break;
                }
            }
        }
        updateSubDepartemenPengguna(sub);
    }
});

// Format Nilai Perolehan input with thousands separators
const nilaiInput = document.getElementById('nilaiPerolehanInput');
nilaiInput?.addEventListener('input', function(e) {
    let raw = this.value.replace(/[^0-9]/g, '');
    if (raw) {
        this.value = new Intl.NumberFormat('id-ID').format(raw);
    }
});

document.addEventListener('DOMContentLoaded', function() {
    updateSubDepartemenPengguna("{{ old('sub_departemen', $asset->sub_departemen ?? '') }}");
});
</script>
@endsection
