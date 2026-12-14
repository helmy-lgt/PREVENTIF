@extends('layouts.app')

@section('content')
<x-page-header :title="'Checksheet ' . $formulir->nomor_dokumen" :subtitle="'Perangkat: ' . $jadwal->dataPc->kode_inventaris . ' — ' . $jadwal->dataPc->nama_pc . ' (' . trim($jadwal->dataPc->merek . ' ' . $jadwal->dataPc->model) . ')'" :crumbs="[['Checklist Pemeriksaan', route('preventive.page', ['page' => 'checklist'])], $formulir->nomor_dokumen]">
    <x-slot:actions>
        <a class="btn btn-outline" href="{{ route('preventive.page', ['page' => 'checklist']) }}"><x-icon name="arrow-left" :size="15" />Kembali</a>
        <a class="btn btn-outline" href="{{ route('preventive.formulir.cetak', $formulir) }}" target="_blank"><x-icon name="printer" :size="15" />Cetak Berita Acara</a>
    </x-slot:actions>
</x-page-header>

@php
    $isSelesai = in_array($formulir->status_formulir, ['selesai', 'menunggu_validasi_ketua_it']) || $jadwal->status_jadwal === 'selesai';
    $opsiKondisi = [
        'baik' => 'Baik',
        'perlu_perhatian' => 'Perlu perhatian',
        'tidak_normal' => 'Tidak normal / rusak',
        'tidak_dapat_diperiksa' => 'Tidak dapat diperiksa',
        'tidak_berlaku' => 'N/A',
    ];
@endphp

@if($isSelesai)
    <div class="alert" style="background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;margin-bottom:18px;display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:12px">
        <x-icon name="shield-check" :size="22" />
        <div>
            <strong style="display:block;font-size:13.5px">Arsip Pemeriksaan Tuntas &amp; Disahkan:</strong>
            <span style="font-size:12.5px">Dokumen checksheet ini telah resmi disetujui dan divalidasi oleh Koor IT. Anda sedang melihat arsip detail riwayat pemeriksaan.</span>
        </div>
    </div>
@elseif($formulir->status_formulir === 'perlu_pemeriksaan_ulang')
    @php
        $tolakNote = $formulir->validasiKetuaIt?->status_validasi === 'ditolak'
            ? ('Ditolak Koor IT: ' . ($formulir->validasiKetuaIt->catatan ?: 'Perlu pemeriksaan ulang oleh teknisi.'))
            : ('Ditolak Karyawan (PIC): ' . ($formulir->validasiKaryawan?->catatan ?: 'Perlu pemeriksaan ulang oleh teknisi.'));
    @endphp
    <div class="alert" style="background:#fffbeb;color:#92400e;border:1px solid #fde68a;margin-bottom:18px;display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:12px">
        <x-icon name="alert-triangle" :size="22" />
        <div>
            <strong style="display:block;font-size:13.5px">Checksheet Perlu Revisi / Pemeriksaan Ulang</strong>
            <span style="font-size:12.5px">{{ $tolakNote }}</span>
        </div>
    </div>
@endif

@if(! empty($linkedKerusakan))
    <div class="alert" style="background:#fef2f2;color:#991b1b;border:1px solid #fecaca;margin-bottom:18px;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;border-radius:12px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:10px">
            <x-icon name="alert-circle" :size="20" />
            <div style="font-size:12.5px">
                <strong>Tiket Data Kerusakan Terkait ({{ $linkedKerusakan->nomor_laporan }}):</strong>
                Status saat ini <strong>{{ $linkedKerusakan->status_label }}</strong>.
            </div>
        </div>
        @if(auth()->user()?->canAccess('kerusakan.view'))
            <a class="btn btn-sm btn-outline" href="{{ route('kerusakan.show', $linkedKerusakan) }}" style="border-color:#fca5a5;color:#991b1b;background:#fff">
                Buka Tiket Kerusakan &rarr;
            </a>
        @endif
    </div>
@endif

<form method="post" action="{{ route('preventive.checklist.store', $jadwal) }}" enctype="multipart/form-data">
    @csrf

    <fieldset {{ $isSelesai ? 'disabled' : '' }} style="border:none;padding:0;margin:0">
    <div class="panel">
        <div class="panel-head"><div class="panel-title"><span class="tico" style="font-weight:800;font-size:12px">I</span>Data Umum &amp; Cakupan Tindakan</div></div>
        <div class="panel-body">
            <div class="form-grid cols-3">
                <div class="field">
                    <label>Tanggal pelaksanaan *</label>
                    <input type="date" name="tanggal_preventif" value="{{ old('tanggal_preventif', $formulir->tanggal_preventif ? $formulir->tanggal_preventif->format('Y-m-d') : date('Y-m-d')) }}" required>
                </div>
                <div class="field">
                    <label>Nama karyawan (PIC) *</label>
                    <input type="text" name="nama_karyawan" value="{{ old('nama_karyawan', $formulir->nama_karyawan) }}" required placeholder="Nama PIC Pengguna PC">
                </div>
                <div class="field">
                    <label>Departemen</label>
                    <input type="text" name="departemen" value="{{ old('departemen', $formulir->departemen) }}" placeholder="Departemen PIC">
                </div>
            </div>
            <div class="form-grid" style="gap:0 28px">
                <div class="field">
                    <label>Kategori perangkat diperiksa</label>
                    <div class="check-row">
                        <label class="check-pill"><input type="checkbox" name="jenis_pc_laptop" value="1" {{ $formulir->jenis_pc_laptop ? 'checked' : '' }}>PC / Laptop</label>
                        <label class="check-pill"><input type="checkbox" name="jenis_printer_scanner" value="1" {{ $formulir->jenis_printer_scanner ? 'checked' : '' }}>Printer / Scanner</label>
                        <label class="check-pill"><input type="checkbox" name="jenis_cctv_nvr_dvr" value="1" {{ $formulir->jenis_cctv_nvr_dvr ? 'checked' : '' }}>CCTV / NVR</label>
                        <label class="check-pill"><input type="checkbox" name="jenis_software" value="1" {{ $formulir->jenis_software ? 'checked' : '' }}>Software &amp; OS</label>
                    </div>
                </div>
                <div class="field">
                    <label>Ringkasan tindakan pemeliharaan</label>
                    <div class="check-row">
                        <label class="check-pill"><input type="checkbox" name="tindakan_pembersihan_perangkat" value="1" {{ $formulir->tindakan_pembersihan_perangkat ? 'checked' : '' }}>Pembersihan fisik</label>
                        <label class="check-pill"><input type="checkbox" name="tindakan_pemeriksaan_jaringan" value="1" {{ $formulir->tindakan_pemeriksaan_jaringan ? 'checked' : '' }}>Cek jaringan</label>
                        <label class="check-pill"><input type="checkbox" name="tindakan_pembaruan_sistem" value="1" {{ $formulir->tindakan_pembaruan_sistem ? 'checked' : '' }}>Update sistem / AV</label>
                        <label class="check-pill"><input type="checkbox" name="tindakan_peningkatan_perangkat" value="1" {{ $formulir->tindakan_peningkatan_perangkat ? 'checked' : '' }}>Upgrade komponen</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @foreach(['perangkat_keras' => ['II', 'Pemeriksaan Perangkat Keras (Hardware)', 'cpu'], 'perangkat_lunak' => ['III', 'Pemeriksaan Perangkat Lunak (Software)', 'layers']] as $katKey => [$romawi, $katJudul, $katIco])
        <div class="panel">
            <div class="panel-head">
                <div>
                    <div class="panel-title"><span class="tico"><x-icon :name="$katIco" :size="16" /></span>{{ $romawi }}. {{ $katJudul }}</div>
                    <div class="panel-desc">{{ $items->where('kategori', $katKey)->count() }} butir pemeriksaan</div>
                </div>
                @if(!$isSelesai)
                    <button type="button" class="btn btn-sm btn-outline" onclick="setAllGood('{{ $katKey }}')"><x-icon name="check-circle" :size="14" />Set semua &ldquo;Baik&rdquo;</button>
                @endif
            </div>
            <div class="table-wrap">
                <table class="cs-table">
                    <thead>
                        <tr>
                            <th class="t-center" style="width:52px">No</th>
                            <th style="min-width:250px">Kriteria pengecekan</th>
                            <th style="min-width:160px">Standar</th>
                            <th style="min-width:170px">Sebelum</th>
                            <th style="min-width:170px">Sesudah</th>
                            <th style="min-width:170px">Catatan</th>
                            <th style="min-width:200px">Foto bukti</th>
                        </tr>
                    </thead>
                    <tbody data-category="{{ $katKey }}">
                    @foreach($items->where('kategori', $katKey) as $item)
                        @php
                            $h = $existingHasil->get($item->daftar_checksheet_id);
                            $sebelum = $h?->kondisi_sebelum ?? 'baik';
                            $sesudah = $h?->kondisi_sesudah ?? 'baik';
                        @endphp
                        <tr>
                            <td class="t-center"><strong>{{ $item->urutan }}</strong></td>
                            <td><strong style="font-weight:600">{{ $item->kriteria_pengecekan }}</strong>@if($item->wajib_diisi)<span style="color:#e11d48"> *</span>@endif</td>
                            <td><span class="badge badge-neutral plain" style="white-space:normal">{{ $item->standar }}</span></td>
                            <td>
                                <select name="hasil[{{ $item->daftar_checksheet_id }}][kondisi_sebelum]" class="sel-kondisi">
                                    @foreach($opsiKondisi as $val => $lbl)<option value="{{ $val }}" {{ $sebelum === $val ? 'selected' : '' }}>{{ $lbl }}</option>@endforeach
                                </select>
                            </td>
                            <td>
                                <select name="hasil[{{ $item->daftar_checksheet_id }}][kondisi_sesudah]" class="sel-kondisi">
                                    @foreach($opsiKondisi as $val => $lbl)<option value="{{ $val }}" {{ $sesudah === $val ? 'selected' : '' }}>{{ $lbl }}</option>@endforeach
                                </select>
                            </td>
                            <td><input type="text" name="hasil[{{ $item->daftar_checksheet_id }}][catatan]" value="{{ $h?->catatan }}" placeholder="Catatan…"></td>
                            <td>
                                <div class="photo-slot">
                                    <div><small>Sebelum</small><input type="file" name="foto[{{ $item->daftar_checksheet_id }}][sebelum]" accept="image/*"></div>
                                    <div><small>Sesudah</small><input type="file" name="foto[{{ $item->daftar_checksheet_id }}][sesudah]" accept="image/*"></div>
                                    @if($h && $h->foto->count())<span class="badge badge-success plain">{{ $h->foto->count() }} foto tersimpan</span>@endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach

    <div class="panel">
        <div class="panel-head"><div class="panel-title"><span class="tico" style="font-weight:800;font-size:12px">IV</span>Kesimpulan &amp; Pengajuan Validasi Kepala Bagian</div></div>
        <div class="panel-body">
            <div class="form-grid">
                <div class="field">
                    <label>Kondisi setelah preventif *</label>
                    <select name="kondisi_setelah_preventif" required>
                        <option value="berfungsi_normal" {{ $formulir->kondisi_setelah_preventif === 'berfungsi_normal' ? 'selected' : '' }}>Berfungsi normal — siap digunakan</option>
                        <option value="ada_masalah" {{ $formulir->kondisi_setelah_preventif === 'ada_masalah' ? 'selected' : '' }}>Ada masalah — perlu tindak lanjut</option>
                    </select>
                </div>
                <div class="field"><label>Rincian masalah / temuan</label><input type="text" name="rincian_masalah" value="{{ old('rincian_masalah', $formulir->rincian_masalah) }}" placeholder="Kosongkan jika tidak ada kendala"></div>
            </div>
            <div class="field"><label>Kesimpulan &amp; rekomendasi teknisi</label><textarea name="kesimpulan" placeholder="Contoh: Seluruh komponen telah dibersihkan, suhu prosesor normal, antivirus dan OS terbarui.">{{ old('kesimpulan', $formulir->kesimpulan ?: 'Perangkat dalam kondisi bersih, stabil, dan layak operasional.') }}</textarea></div>
        </div>
    </fieldset>

        @if($isSelesai)
            <div class="form-actions" style="justify-content:space-between;align-items:center">
                <a class="btn btn-outline" href="{{ route('preventive.page', ['page' => 'jadwal']) }}">
                    <x-icon name="arrow-left" :size="15" />
                    <span>Kembali ke Jadwal</span>
                </a>
                <a class="btn btn-navy" href="{{ route('preventive.formulir.cetak', $formulir) }}" target="_blank">
                    <x-icon name="printer" :size="15" />
                    <span>Cetak Lembar Berita Acara (Form-IT-06)</span>
                </a>
            </div>
        @else
            <div class="form-actions">
                <button class="btn btn-outline" type="submit" name="aksi" value="simpan_draf"><x-icon name="save" :size="15" />Simpan sebagai draf</button>
                <button class="btn" type="submit" name="aksi" value="ajukan_validasi"><x-icon name="check-circle" :size="15" />Ajukan Checksheet untuk Validasi</button>
            </div>
        @endif
    </div>
</form>

<script>
function setAllGood(category) {
    document.querySelectorAll(`tbody[data-category="${category}"] select.sel-kondisi`).forEach(s => s.value = 'baik');
}
</script>
@endsection
