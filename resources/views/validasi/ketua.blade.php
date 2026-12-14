@extends('layouts.app')

@section('content')
<x-page-header title="Pengesahan Kepala Bagian IT" :crumbs="['Validasi Preventif', 'Validasi Kepala Bagian IT']" />

<div class="panel">
    <div class="panel-toolbar">
        <form class="filters" method="get" action="{{ route('validation.page', ['page' => 'validasi-ketua']) }}">
            <div class="field-inline"><x-icon name="search" :size="16" /><input type="text" name="q" value="{{ request('q') }}" placeholder="Cari token QR, no. dokumen, kode PC…"></div>
            <select name="status_validasi">
                <option value="">Semua status</option>
                @foreach(['menunggu' => 'Menunggu pengesahan', 'disetujui' => 'Disahkan (selesai)', 'ditolak' => 'Ditolak (revisi)'] as $k => $v)<option value="{{ $k }}" {{ request('status_validasi') === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
            </select>
            <button class="btn" type="submit"><x-icon name="filter" :size="15" />Terapkan</button>
            <a class="btn btn-outline" href="{{ route('validation.page', ['page' => 'validasi-ketua']) }}">Reset</a>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead><tr><th>QR</th><th>Dokumen &amp; Perangkat</th><th>Teknisi</th><th>Validasi Karyawan</th><th>Status Kepala Bagian IT</th><th class="t-right" style="min-width:280px">Keputusan</th></tr></thead>
            <tbody>
            @forelse($validations as $v)
                @php
                    $valKry = $v->formulir?->validasiKaryawan;
                    $b = match($v->status_validasi) { 'disetujui' => 'badge-success', 'ditolak' => 'badge-danger', default => 'badge-warning' };
                @endphp
                <tr>
                    <td class="w-1"><a href="{{ route('qr.verifikasi', $v->token_qr) }}" style="display:block" title="{{ $v->token_qr }}">{!! \App\Support\QrSvgGenerator::render(route('qr.verifikasi', $v->token_qr), 58) !!}</a></td>
                    <td><div class="cell-text"><strong>{{ $v->formulir?->dataPc?->nama_pc ?? '-' }}</strong><small class="mono">{{ $v->formulir->nomor_dokumen ?? '-' }}</small><small>PIC: {{ $v->formulir->nama_karyawan ?? '-' }}</small></div></td>
                    <td>
                        <div class="cell"><x-avatar :name="$v->formulir?->teknisi?->nama_lengkap ?? 'N A'" :size="32" />
                            <div class="cell-text"><strong style="font-weight:600">{{ $v->formulir?->teknisi?->nama_lengkap ?? '-' }}</strong><small>{{ $v->formulir?->tanggal_preventif?->translatedFormat('d M Y') ?? '-' }}</small></div>
                        </div>
                    </td>
                    <td>
                        @if($valKry)
                            <span class="badge {{ $valKry->status_validasi === 'disetujui' ? 'badge-success' : ($valKry->status_validasi === 'ditolak' ? 'badge-danger' : 'badge-warning') }}">{{ ucfirst($valKry->status_validasi) }}</span>
                            <div class="muted" style="font-size:11.5px;margin-top:4px">{{ $valKry->nama_validator }}</div>
                        @else <span class="muted">—</span> @endif
                    </td>
                    <td>
                        <span class="badge {{ $b }}">{{ ucfirst($v->status_validasi) }}</span>
                        @if($v->divalidasi_pada)<div class="muted" style="font-size:11.5px;margin-top:4px">{{ $v->divalidasi_pada->format('d/m/Y H:i') }}</div>@endif
                    </td>
                    <td>
                        @php $kryDisetujui = $valKry && $valKry->status_validasi === 'disetujui'; @endphp
                        @if($v->status_validasi === 'disetujui')
                            <div class="row-actions">
                                <span class="badge badge-success">Disahkan</span>
                                @if($v->formulir)<a class="btn btn-sm btn-outline" href="{{ route('preventive.formulir.cetak', $v->formulir) }}" target="_blank"><x-icon name="printer" :size="14" />Cetak</a>@endif
                            </div>
                        @elseif(! $kryDisetujui)
                            <div style="background:#fffbeb;padding:10px 12px;border-radius:10px;border:1px solid #fde68a;font-size:12px;color:#92400e;display:flex;align-items:center;justify-content:space-between;gap:8px">
                                <span>Menunggu validasi <strong>Karyawan (PIC)</strong> terlebih dahulu.</span>
                                @if($v->formulir)<a class="icon-btn" href="{{ route('preventive.formulir.cetak', $v->formulir) }}" target="_blank" title="Lihat formulir"><x-icon name="file-text" :size="15" /></a>@endif
                            </div>
                        @else
                            <form method="post" action="{{ route('validasi.ketua.proses', $v) }}" style="background:var(--surface-2);padding:12px;border-radius:12px;border:1px solid var(--line)">
                                @csrf
                                <input type="text" name="catatan" value="{{ $v->catatan }}" placeholder="Catatan tinjauan Koor IT" style="height:36px;font-size:12.5px;margin-bottom:10px">
                                <div class="row-actions" style="justify-content:flex-start">
                                    <button class="btn btn-sm" type="submit" name="status_validasi" value="disetujui"><x-icon name="check-circle" :size="14" />Sahkan</button>
                                    <button class="btn btn-sm btn-danger" type="submit" name="status_validasi" value="ditolak"><x-icon name="x" :size="14" />Revisi</button>
                                    @if($v->formulir)<a class="icon-btn" href="{{ route('preventive.formulir.cetak', $v->formulir) }}" target="_blank" title="Lihat formulir"><x-icon name="file-text" :size="16" /></a>@endif
                                </div>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty"><div class="empty-ico"><x-icon name="shield-check" :size="26" /></div><strong>Belum ada dokumen</strong>Belum ada yang menunggu pengesahan Kepala Bagian IT.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="panel-foot">{{ $validations->links() }}</div>
</div>
@endsection
