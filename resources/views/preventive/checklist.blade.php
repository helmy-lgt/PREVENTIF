@extends('layouts.app')

@section('content')
<x-page-header title="Checklist Pemeriksaan" :crumbs="['Pemeliharaan Preventif', 'Checklist Pemeriksaan']">
    <x-slot:actions>
        @if(auth()->user()?->canAccess('preventive.jadwal'))
            <a class="btn btn-outline" href="{{ route('preventive.excel.template') }}">
                <x-icon name="download" :size="15" />
                <span>Unduh Template</span>
            </a>
            <button type="button" class="btn btn-navy" onclick="openImportPreventifModal()" style="font-weight:600">
                <x-icon name="upload" :size="15" />
                <span>Import Riwayat Excel</span>
            </button>
        @endif
    </x-slot:actions>
</x-page-header>

<div class="panel">
    <div class="panel-head">
        <div class="panel-title"><span class="tico"><x-icon name="clipboard-check" :size="16" /></span>Antrean Siap Diperiksa</div>
        <span class="badge badge-info plain">{{ $schedulesReady->count() }} antrean</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th style="width:150px">Kode Aset</th><th>PIC</th><th style="width:120px">Template</th><th style="width:110px">Rencana</th><th style="width:140px">Status</th><th class="t-right w-1">Aksi</th></tr></thead>
            <tbody>
            @forelse($schedulesReady as $s)
                <tr>
                    <td class="nowrap">
                        <strong class="mono" style="font-weight:700;color:#0f172a;font-size:13px">{{ $s->dataPc->kode_inventaris ?? '-' }}</strong>
                        <div><span class="badge {{ ($s->dataPc->kategori ?? 'PC') === 'Laptop' ? 'badge-info' : 'badge-primary' }} plain" style="font-size:10px;padding:1px 6px;margin-top:3px">{{ $s->dataPc->kategori ?? 'PC' }}</span></div>
                    </td>
                    <td>
                        <div class="cell"><x-avatar :name="$s->dataPc?->karyawan?->nama_karyawan ?? 'N A'" :size="30" />
                            <div class="cell-text"><strong style="font-weight:600">{{ $s->dataPc?->karyawan?->nama_karyawan ?? 'Belum ada PIC' }}</strong><small>{{ $s->dataPc->departemen ?? '-' }}</small></div>
                        </div>
                    </td>
                    <td class="nowrap">
                        <span style="font-size:12px;font-weight:600">{{ $s->templatePm->nama_template ?? ('PM ' . ($s->dataPc->kategori ?? 'PC')) }}</span>
                    </td>
                    <td class="nowrap"><strong style="font-weight:650">{{ $s->tanggal_rencana->translatedFormat('d M Y') }}</strong></td>
                    <td><span class="badge {{ \App\Models\JadwalPreventif::badgeClass($s->status_jadwal) }}">{{ \App\Models\JadwalPreventif::labelStatus($s->status_jadwal) }}</span></td>
                    <td class="w-1">
                        @php $isRevisi = $s->status_jadwal === 'ditolak' || $s->formulir?->status_formulir === 'perlu_pemeriksaan_ulang'; @endphp
                        <div class="row-actions">
                            <a class="btn btn-sm {{ $isRevisi ? 'btn-warning' : '' }}" href="{{ route('preventive.checklist.edit', $s) }}">
                                <x-icon :name="$isRevisi ? 'refresh-cw' : 'edit'" :size="14" />
                                {{ $isRevisi ? 'Revisi / Periksa Ulang' : 'Isi Checksheet' }}
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty" style="padding:20px 0"><div class="empty-ico"><x-icon name="check-circle" :size="24" /></div><strong>Antrean kosong</strong></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <div class="panel-title"><span class="tico"><x-icon name="file-text" :size="16" /></span>Dokumen Formulir Preventif</div>
    </div>
    <div class="panel-toolbar">
        <form class="filters" method="get" action="{{ route('preventive.page', ['page' => 'checklist']) }}">
            <div class="field-inline"><x-icon name="search" :size="16" /><input type="text" name="q" value="{{ request('q') }}" placeholder="Cari no. dokumen, kode aset, karyawan…"></div>
            <select name="status_formulir">
                <option value="">Semua status</option>
                @foreach(['draf','menunggu_validasi_karyawan','menunggu_validasi_ketua_it','selesai','perlu_pemeriksaan_ulang'] as $st)
                    <option value="{{ $st }}" {{ request('status_formulir') === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
            <button class="btn" type="submit"><x-icon name="filter" :size="15" />Terapkan</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Dokumen</th><th>Kode Aset</th><th>Tgl periksa</th><th>Kondisi akhir</th><th style="width:170px">Validasi Kepala Bagian</th><th class="t-right w-1">Aksi</th></tr></thead>
            <tbody>
            @forelse($formulirs as $f)
                @php
                    $vc = fn ($v) => $v ? ($v->status_validasi === 'disetujui' ? 'badge-success' : ($v->status_validasi === 'ditolak' ? 'badge-danger' : 'badge-warning')) : null;
                @endphp
                <tr>
                    <td><span class="code-pill">{{ $f->nomor_dokumen }}</span></td>
                    <td class="nowrap"><strong class="mono" style="font-weight:700;color:#0f172a">{{ $f->dataPc->kode_inventaris ?? '-' }}</strong></td>
                    <td class="nowrap">{{ $f->tanggal_preventif->translatedFormat('d M Y') }}</td>
                    <td><span class="badge {{ $f->kondisi_setelah_preventif === 'berfungsi_normal' ? 'badge-success' : 'badge-danger' }}">{{ $f->kondisi_setelah_preventif === 'berfungsi_normal' ? 'Berfungsi normal' : 'Ada masalah' }}</span></td>
                    <td>
                        @if($f->status_formulir === 'menunggu_validasi_karyawan')
                            <span class="badge badge-info plain">Menunggu Karyawan</span>
                        @elseif($f->validasiKetuaIt)
                            <span class="badge {{ $vc($f->validasiKetuaIt) }}">
                                {{ $f->validasiKetuaIt->status_validasi === 'disetujui' ? 'Tervalidasi' : ($f->validasiKetuaIt->status_validasi === 'ditolak' ? 'Perlu Revisi' : 'Menunggu Validasi') }}
                            </span>
                        @elseif($f->status_formulir === 'menunggu_validasi_ketua_it')
                            <span class="badge badge-warning">Menunggu Validasi</span>
                        @else
                            <span class="badge badge-neutral plain">Draf</span>
                        @endif
                    </td>
                    <td class="w-1">
                        <div class="row-actions">
                            @if($f->jadwal)<a class="icon-btn" href="{{ route('preventive.checklist.edit', $f->jadwal) }}" title="Detail / edit"><x-icon name="edit" :size="16" /></a>@endif
                            <a class="icon-btn" href="{{ route('preventive.formulir.cetak', $f) }}" target="_blank" title="Cetak formulir"><x-icon name="printer" :size="16" /></a>
                            @if($f->kondisi_setelah_preventif === 'ada_masalah' && auth()->user()?->canAccess('kerusakan.view'))
                                <a class="icon-btn danger" href="{{ route('kerusakan.index', ['q' => $f->dataPc?->kode_inventaris]) }}" title="Lihat Tiket Kerusakan Terkait"><x-icon name="alert-triangle" :size="15" /></a>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty"><div class="empty-ico"><x-icon name="file-text" :size="26" /></div><strong>Belum ada dokumen</strong>Formulir dibuat saat checksheet dibuka.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="panel-foot">{{ $formulirs->links() }}</div>
</div>

@include('preventive.partials.modal-import-excel')
@endsection
