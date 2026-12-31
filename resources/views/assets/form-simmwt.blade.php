@extends('layouts.app')

{{-- Isian mengikuti formulir aset IT (PC & Laptop) di sim-mwt: resources/views/livewire/asset/form-buat.blade.php --}}
@section('content')
@php
    $v = fn (string $isian, $bawaan = null) => old($isian, $aset?->{$isian} ?? $bawaan);
    $tgl = fn (string $isian) => substr((string) $v($isian), 0, 10);
    $extra = json_decode($aset?->extra_data ?? '', true) ?: [];
    $spek = old('spesifikasi', $extra['spesifikasi'] ?? []);
    $baris = old('extra_nama')
        ? array_map(fn ($n, $i) => ['nama' => $n, 'nilai' => old('extra_nilai')[$i] ?? ''], old('extra_nama'), array_keys(old('extra_nama')))
        : (($extra['tambahan'] ?? []) ?: [['nama' => '', 'nilai' => '']]);

    // Departemen tersimpan bisa berupa sub: pecah jadi induk + sub.
    $pecah = function ($id) use ($departemen) {
        $d = $departemen->firstWhere('id', $id);
        return $d && $d->id_departemen_induk ? [$d->id_departemen_induk, $d->id] : [$d?->id, null];
    };
    [$pemilik, $pemilikSub] = $pecah($aset?->department_id);
    [$pengguna, $penggunaSub] = $pecah($aset?->user_department_id);

    $kategoriAwal = old('asset_category_id', $aset?->asset_category_id ?? array_search($asset->kategori, $kategori, true));
    $bukanKaryawan = old('pic_bukan_karyawan', $aset && $aset->asset_pic && ! $aset->asset_pic_nik);
    $picKaryawan = old('pic_karyawan', $aset?->asset_pic_nik ? "{$aset->asset_pic} ({$aset->asset_pic_nik})" : '');
    $kondisiList = array_unique(array_filter([...\App\Services\SimMwtAset::KONDISI, $aset?->asset_condition]));
    $kepemilikanList = array_unique(array_filter([...\App\Services\SimMwtAset::KEPEMILIKAN, $aset?->asset_ownership]));
    $backRoute = route('assets.index', ['kategori' => $asset->kategori ?: 'PC']);
@endphp

<x-page-header
    :title="$aset ? 'Edit Aset ' . $aset->asset_number : 'Tambah Aset'"
    :crumbs="[['Data Aset', route('assets.index')], $aset ? 'Edit' : 'Tambah']">
    <x-slot:actions>
        <a class="btn btn-outline" href="{{ $backRoute }}"><x-icon name="arrow-left" :size="15" />Kembali</a>
    </x-slot:actions>
</x-page-header>

{{-- Error pertama sudah ditampilkan layout; di sini hanya bila ada lebih dari satu. --}}
@if($errors->count() > 1)
    <div class="alert alert-error"><x-icon name="alert-circle" /><span>{{ implode(' ', array_slice($errors->all(), 1)) }}</span></div>
@endif

<form method="post" action="{{ $aset ? route('assets.update', $asset) : route('assets.store') }}" enctype="multipart/form-data">
    @csrf
    @if($aset) @method('PUT') @endif

    <div class="asset-form-card">
        <div class="asset-grid-3">
            <div class="asset-control">
                <label>Kategori <span class="req">*</span></label>
                <select name="asset_category_id" id="kategori" required>
                    @foreach($kategori as $id => $nama)
                        <option value="{{ $id }}" data-kode="{{ strtoupper($nama) }}" @selected($kategoriAwal == $id)>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="asset-control">
                <label>Klasifikasi / Profil Standar</label>
                <select name="standar_perangkat_id" id="standar">
                    <option value="">-- Belum diklasifikasikan --</option>
                    @foreach($standar as $s)
                        <option value="{{ $s->id }}" data-kode="{{ strtoupper($s->kategori_aset) }}" @selected($v('standar_perangkat_id') == $s->id)>{{ $s->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div></div>
        </div>

        <div class="asset-grid-3">
            <div class="asset-control">
                <label>Merek <span class="req">*</span></label>
                <input type="text" name="asset_brand" value="{{ $v('asset_brand') }}" required>
            </div>
            <div class="asset-control">
                <label>Model <span class="req">*</span></label>
                <input type="text" name="asset_model" value="{{ $v('asset_model') }}" required>
            </div>
            <div class="asset-control">
                <label>Nomor Seri</label>
                <input type="text" name="asset_serial_number" value="{{ $v('asset_serial_number') }}" placeholder="Masukkan nomor seri">
            </div>
        </div>

        <div class="asset-grid-3">
            <div class="asset-control">
                <label>Alias (Opsional)</label>
                <input type="text" name="alias" value="{{ $v('alias') }}" placeholder="Masukkan alias atau nama panggilan aset">
            </div>
            <div class="asset-control">
                <label>Penggunaan Aset <span class="req">*</span></label>
                <select name="asset_use" id="penggunaan" required>
                    <option value="">--Pilih--</option>
                    @foreach(\App\Services\SimMwtAset::PENGGUNAAN as $o)
                        <option @selected($v('asset_use') === $o)>{{ $o }}</option>
                    @endforeach
                </select>
            </div>
            <div class="asset-control">
                <label>Kondisi <span class="req">*</span></label>
                <select name="asset_condition" required>
                    <option value="">--Pilih--</option>
                    @foreach($kondisiList as $o)
                        <option @selected($v('asset_condition') === $o)>{{ $o }}</option>
                    @endforeach
                </select>
                <label style="margin-top:8px"><input type="checkbox" name="perlu_peremajaan" value="1" @checked($v('perlu_peremajaan'))> Perlu peremajaan</label>
            </div>
        </div>

        <div class="asset-grid-3">
            <div class="asset-control">
                <label>Departemen Pemilik <span class="req">*</span></label>
                <select name="department_id" class="dept" data-sub="subPemilik" required>
                    <option value="">--Pilih--</option>
                    @foreach($departemen->whereNull('id_departemen_induk') as $d)
                        <option value="{{ $d->id }}" @selected(old('department_id', $pemilik) == $d->id)>{{ $d->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="asset-control">
                <label>Sub Departemen Pemilik</label>
                <select name="sub_department_id" id="subPemilik" data-awal="{{ old('sub_department_id', $pemilikSub) }}"></select>
            </div>
            <div class="asset-control">
                <label>PIC <span class="req" id="picWajib">*</span></label>
                <input type="text" name="pic_karyawan" id="picKaryawan" list="daftarKaryawan" value="{{ $picKaryawan }}" placeholder="Ketik nama atau NIK" autocomplete="off">
                <input type="text" name="asset_pic" id="picBebas" value="{{ $bukanKaryawan ? $v('asset_pic') : '' }}" placeholder="Nama line, area, atau pihak luar">
                <label><input type="checkbox" name="pic_bukan_karyawan" id="picBukan" value="1" @checked($bukanKaryawan)> PIC bukan karyawan</label>
                <datalist id="daftarKaryawan">
                    @foreach($karyawan as $k)
                        <option value="{{ $k->nama_lengkap }} ({{ $k->nik }})"></option>
                    @endforeach
                </datalist>
            </div>
        </div>

        <div class="asset-grid-3">
            <div class="asset-control">
                <label>Departemen Pengguna <span class="req">*</span></label>
                <select name="user_department_id" class="dept" data-sub="subPengguna" required>
                    <option value="">--Pilih--</option>
                    @foreach($departemen->whereNull('id_departemen_induk') as $d)
                        <option value="{{ $d->id }}" @selected(old('user_department_id', $pengguna) == $d->id)>{{ $d->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="asset-control">
                <label>Sub Departemen Pengguna</label>
                <select name="sub_user_department_id" id="subPengguna" data-awal="{{ old('sub_user_department_id', $penggunaSub) }}"></select>
            </div>
            <div class="asset-control">
                <label>Lokasi Aset (Plant) <span class="req">*</span></label>
                <select name="plant_id" id="plant" required>
                    <option value="">--Pilih--</option>
                    @foreach($plants as $p)
                        <option value="{{ $p->id }}" @selected($v('plant_id') == $p->id)>{{ $p->nama }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="asset-grid-3">
            <div class="asset-control">
                <label>Area Aset (Opsional)</label>
                <select name="id_departemen_area" id="area" data-awal="{{ $v('id_departemen_area') }}"></select>
            </div>
            <div class="asset-control">
                <label>Kepemilikan Aset <span class="req">*</span></label>
                <select name="asset_ownership" id="kepemilikan" required>
                    <option value="">--Pilih--</option>
                    @foreach($kepemilikanList as $o)
                        <option @selected($v('asset_ownership') === $o)>{{ $o }}</option>
                    @endforeach
                </select>
            </div>
            <div class="asset-control" id="pinjamanField">
                <label>Dipinjam dari mana? <span class="req">*</span></label>
                <input type="text" name="asset_borrow_from" value="{{ $v('asset_borrow_from') }}">
            </div>
        </div>

        <div class="asset-grid-3">
            <div class="asset-control">
                <label>Tanggal Beli <span class="req">*</span></label>
                <input type="date" name="asset_purchase_date" value="{{ $tgl('asset_purchase_date') }}" required>
            </div>
            <div class="asset-control">
                <label>Tanggal Berakhir Garansi (Opsional)</label>
                <input type="date" name="garansi_berakhir_at" value="{{ $tgl('garansi_berakhir_at') }}">
            </div>
            <div class="asset-control">
                <label>Tanggal Pengoperasian (Opsional)</label>
                <input type="date" name="tanggal_pengoperasian" value="{{ $tgl('tanggal_pengoperasian') }}">
            </div>
        </div>

        <div class="asset-grid-3">
            <div class="asset-control">
                <label>Negara Asal / Pembuat (Opsional)</label>
                <input type="text" name="asset_country" value="{{ $v('asset_country') }}">
            </div>
            <div class="asset-control">
                <label>Nilai Perolehan (Rp) <span class="req">*</span></label>
                <input type="text" name="asset_value" inputmode="numeric" value="{{ $v('asset_value') }}" required>
            </div>
            <div class="asset-control">
                <label>Gambar Aset (opsional, maks. 3, 2 MB)</label>
                <input type="file" name="foto[]" accept="image/jpeg,image/png" multiple>
                @if($aset)<div class="asset-helper-text">Unggahan baru mengganti semua foto lama.</div>@endif
            </div>
        </div>

        <div class="asset-subheading"><h3>Spesifikasi Komputer &amp; Laptop</h3></div>
        <div class="asset-grid-3">
            @foreach(\App\Services\SimMwtAset::SPESIFIKASI as $k => [$label, $contoh])
                <div class="asset-control">
                    <label>{{ $label }}</label>
                    <input name="spesifikasi[{{ $k }}]" value="{{ $spek[$k] ?? '' }}" placeholder="{{ $contoh }}"
                        @if(in_array($k, \App\Services\SimMwtAset::SPESIFIKASI_ANGKA, true)) type="number" min="0" step="any" @else type="text" @endif
                        @if($k === 'vga') list="daftarVga" @elseif($k === 'os_version') list="daftarOs" @endif>
                </div>
            @endforeach
        </div>
        <datalist id="daftarVga">@foreach($daftarVga as $o)<option value="{{ $o }}"></option>@endforeach</datalist>
        <datalist id="daftarOs">@foreach($daftarOs as $o)<option value="{{ $o }}"></option>@endforeach</datalist>

        <div class="asset-grid-full">
            <div class="asset-control">
                <label>Detail / Spek (opsional)</label>
                <textarea name="asset_description" rows="4">{{ $v('asset_description') }}</textarea>
            </div>
        </div>

        <div class="asset-subheading"><h3>Data Lainnya (opsional)</h3></div>
        <div id="dataLainnya">
            @foreach($baris as $item)
                <div class="custom-data-row">
                    <div class="custom-key"><input type="text" name="extra_nama[]" value="{{ $item['nama'] }}" placeholder="Nama data"></div>
                    <div class="custom-val"><input type="text" name="extra_nilai[]" value="{{ $item['nilai'] }}" placeholder="Nilai data"></div>
                    <button type="button" class="btn-row-delete">Hapus</button>
                </div>
            @endforeach
        </div>
        <button type="button" class="btn-add-other" id="tambahBaris">+ Tambah data lainnya</button>

        @if($aset)
            <div class="asset-grid-full">
                <div class="asset-control">
                    <label>Keterangan Perubahan <span class="req">*</span></label>
                    <textarea name="komentar" rows="2" required>{{ old('komentar') }}</textarea>
                </div>
            </div>
        @endif

        <div class="asset-form-bottom-actions">
            <button type="submit" class="btn-asset-primary">Simpan</button>
            <span class="asset-draft-helper-note">Disimpan ke data aset sim-mwt.</span>
        </div>
    </div>
</form>

<script>
(() => {
    const departemen = @json($departemen->values());
    const areas = @json($areas);
    const el = id => document.getElementById(id);
    const isi = (select, daftar, awal) => {
        select.replaceChildren(new Option('--Pilih--', ''), ...daftar.map(([id, nama]) => new Option(nama, id, false, String(id) === String(awal))));
    };

    function sub(induk) {
        const target = el(induk.dataset.sub);
        const anak = departemen.filter(d => String(d.id_departemen_induk) === induk.value);
        isi(target, anak.map(d => [d.id, d.nama]), target.dataset.awal);
        target.required = anak.length > 0;
        target.disabled = anak.length === 0;
    }

    function area() {
        const pemilik = document.querySelector('[name=department_id]');
        const dept = el('subPemilik').value || pemilik.value;
        const plant = el('plant').value;
        const cocok = areas.filter(a => (!dept || String(a.departemen_id) === dept) && (!plant || !a.plant_id || String(a.plant_id) === plant));
        isi(el('area'), cocok.map(a => [a.id, `${a.area} - ${a.line ?? ''}`]), el('area').value || el('area').dataset.awal);
    }

    function tampilan() {
        const bukan = el('picBukan').checked;
        el('picKaryawan').hidden = bukan;
        el('picBebas').hidden = !bukan;
        el('picWajib').hidden = el('penggunaan').value === 'Spare';

        const pinjam = el('kepemilikan').value === 'Aset pinjaman';
        el('pinjamanField').style.display = pinjam ? '' : 'none';

        const kode = el('kategori').selectedOptions[0]?.dataset.kode;
        for (const o of el('standar').options) {
            if (!o.value) continue;
            o.hidden = o.disabled = o.dataset.kode !== kode;
            if (o.disabled && o.selected) el('standar').value = '';
        }
    }

    document.querySelectorAll('select.dept').forEach(s => {
        s.addEventListener('change', () => { el(s.dataset.sub).dataset.awal = ''; sub(s); area(); });
        sub(s);
    });
    el('subPemilik').addEventListener('change', area);
    el('plant').addEventListener('change', area);
    ['picBukan', 'penggunaan', 'kepemilikan', 'kategori'].forEach(id => el(id).addEventListener('change', tampilan));

    el('tambahBaris').addEventListener('click', () => {
        const baru = el('dataLainnya').lastElementChild.cloneNode(true);
        baru.querySelectorAll('input').forEach(i => i.value = '');
        el('dataLainnya').append(baru);
    });
    el('dataLainnya').addEventListener('click', e => {
        if (!e.target.classList.contains('btn-row-delete')) return;
        const row = e.target.closest('.custom-data-row');
        el('dataLainnya').children.length > 1 ? row.remove() : row.querySelectorAll('input').forEach(i => i.value = '');
    });

    area();
    tampilan();
})();
</script>
@endsection
