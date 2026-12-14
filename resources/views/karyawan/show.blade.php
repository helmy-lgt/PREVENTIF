@extends('layouts.app')

@section('content')
<x-page-header :title="$karyawan->nama_karyawan" subtitle="Profil karyawan serta perangkat PC yang menjadi tanggung jawabnya." :crumbs="[['Master', route('karyawan.index')], ['Karyawan', route('karyawan.index')], $karyawan->nomor_induk_karyawan]">
    <x-slot:actions>
        <a class="btn btn-outline" href="{{ route('karyawan.index') }}"><x-icon name="arrow-left" :size="15" />Kembali</a>
        <a class="btn" href="{{ route('karyawan.edit', $karyawan) }}"><x-icon name="edit" :size="15" />Edit Karyawan</a>
    </x-slot:actions>
</x-page-header>

<div class="detail-grid profile">
    <div class="panel">
        <div class="profile-hero" style="flex-direction:column;text-align:center;padding:30px 24px 22px">
            <x-avatar :name="$karyawan->nama_karyawan" :size="76" />
            <div>
                <h2>{{ $karyawan->nama_karyawan }}</h2>
                <p class="muted" style="margin-top:3px">{{ $karyawan->jabatan ?: 'Staf' }} · {{ $karyawan->departemen ?: '-' }}{{ $karyawan->sub_departemen ? ' (' . $karyawan->sub_departemen . ')' : '' }}</p>
                <div style="margin-top:10px;display:flex;gap:8px;justify-content:center;flex-wrap:wrap">
                    <span class="code-pill">{{ $karyawan->nomor_induk_karyawan }}</span>
                    <span class="badge {{ $karyawan->status_karyawan === 'aktif' ? 'badge-success' : 'badge-danger' }}">{{ $karyawan->status_karyawan === 'aktif' ? 'Aktif' : 'Tidak aktif' }}</span>
                </div>
            </div>
        </div>
        <div class="panel-body">
            <table class="kv">
                <tbody>
                    <tr><th style="width:120px">Lokasi kerja</th><td>{{ $karyawan->lokasi_kerja ?: '-' }}</td></tr>
                    <tr><th>Telepon</th><td>{{ $karyawan->nomor_telepon ?: '-' }}</td></tr>
                    <tr><th>Email</th><td style="word-break:break-all">{{ $karyawan->surel ?: '-' }}</td></tr>
                    <tr><th>Departemen</th><td>{{ $karyawan->departemenRelasi?->kode_departemen ?: ($karyawan->departemen ?: '-') }}{{ $karyawan->departemenRelasi?->nama_departemen ? ' (' . $karyawan->departemenRelasi->nama_departemen . ')' : '' }}</td></tr>
                    @if($karyawan->sub_departemen)
                    <tr><th>Sub Departemen</th><td><span class="badge badge-neutral plain" style="font-weight:600">{{ $karyawan->sub_departemen }}</span></td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <div class="panel-title"><span class="tico"><x-icon name="monitor" :size="16" /></span>Perangkat PC yang Dipegang <span class="badge badge-neutral plain">{{ $karyawan->dataPc->count() }}</span></div>
                <div class="panel-desc">Aset yang menjadi tanggung jawab karyawan ini</div>
            </div>
            <a class="btn btn-sm btn-outline" href="{{ route('assets.create') }}"><x-icon name="plus" :size="14" />Tambah PC</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Perangkat</th><th>Spesifikasi</th><th>Status</th><th class="t-right w-1">Aksi</th></tr></thead>
                <tbody>
                @forelse($karyawan->dataPc as $pc)
                    <tr>
                        <td>
                            <div class="cell"><span class="cell-icon"><x-icon name="monitor" :size="18" /></span>
                                <div class="cell-text"><strong>{{ $pc->nama_pc }}</strong><small class="mono">{{ $pc->kode_inventaris }}</small></div>
                            </div>
                        </td>
                        <td><small class="muted">{{ $pc->prosesor ?: '-' }} · {{ $pc->ram ?: '-' }}</small></td>
                        <td><span class="badge {{ $pc->status_pc === 'aktif' ? 'badge-success' : 'badge-warning' }}">{{ ucfirst(str_replace('_', ' ', $pc->status_pc)) }}</span></td>
                        <td class="w-1"><div class="row-actions"><a class="icon-btn" href="{{ route('assets.show', $pc) }}" title="Detail"><x-icon name="eye" :size="16" /></a></div></td>
                    </tr>
                @empty
                    <tr><td colspan="4"><div class="empty"><div class="empty-ico"><x-icon name="monitor" :size="26" /></div><strong>Belum ada perangkat</strong>Belum ada PC yang ditautkan ke karyawan ini.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
