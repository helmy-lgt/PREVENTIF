@extends('layouts.app')

@section('content')
<x-page-header title="Konfirmasi Ketersediaan Karyawan" :crumbs="['Pemeliharaan Preventif', 'Konfirmasi Karyawan']" />

<div class="panel">
    <div class="panel-toolbar">
        <form class="filters" method="get" action="{{ route('preventive.page', ['page' => 'konfirmasi']) }}">
            <div class="field-inline"><x-icon name="search" :size="16" /><input type="text" name="q" value="{{ request('q') }}" placeholder="Cari token QR, nama karyawan, NIK, kode PC…"></div>
            <select name="status_konfirmasi">
                <option value="">Semua status</option>
                @foreach(['menunggu' => 'Menunggu konfirmasi', 'tersedia' => 'PC tersedia', 'tidak_tersedia' => 'Tidak tersedia', 'menyetujui_tanggal_baru' => 'Menyetujui tanggal baru'] as $k => $v)
                    <option value="{{ $k }}" {{ request('status_konfirmasi') === $k ? 'selected' : '' }}>{{ $v }}</option>
                @endforeach
            </select>
            <button class="btn" type="submit"><x-icon name="filter" :size="15" />Terapkan</button>
            <a class="btn btn-outline" href="{{ route('preventive.page', ['page' => 'konfirmasi']) }}">Reset</a>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>QR</th><th>Perangkat</th><th>Karyawan PIC</th><th>Jadwal</th><th>Status</th><th>Usulan</th><th class="t-right" style="min-width:230px">Tindakan</th></tr>
            </thead>
            <tbody>
            @forelse($confirmations as $c)
                @php $bc = match($c->status_konfirmasi) { 'tersedia', 'menyetujui_tanggal_baru' => 'badge-success', 'tidak_tersedia' => 'badge-danger', default => 'badge-warning' }; @endphp
                <tr>
                    <td class="w-1">
                        <a href="{{ route('qr.verifikasi', $c->token_qr) }}" title="{{ $c->token_qr }}" style="display:block">{!! \App\Support\QrSvgGenerator::render(route('qr.verifikasi', $c->token_qr), 58) !!}</a>
                    </td>
                    <td>
                        <div class="cell-text"><strong>{{ $c->jadwal?->dataPc?->nama_pc ?? '-' }}</strong><small class="mono">{{ $c->jadwal?->dataPc?->kode_inventaris ?? '-' }}</small></div>
                    </td>
                    <td>
                        <div class="cell"><x-avatar :name="$c->karyawan->nama_karyawan ?? ($c->nama_pic ?: 'N A')" :size="32" />
                            <div class="cell-text"><strong style="font-weight:600">{{ $c->karyawan->nama_karyawan ?? ($c->nama_pic ?: '-') }}</strong><small>{{ $c->karyawan->departemen ?? ($c->jadwal?->dataPc?->departemen ?? '-') }}</small></div>
                        </div>
                    </td>
                    <td class="nowrap">
                        <div class="cell-text"><strong style="font-weight:650">{{ $c->jadwal?->tanggal_rencana?->translatedFormat('d M Y') ?? '-' }}</strong><small>{{ $c->jadwal?->teknisi?->nama_lengkap ?? '-' }}</small></div>
                    </td>
                    <td>
                        <span class="badge {{ $bc }}">{{ ucfirst(str_replace('_', ' ', $c->status_konfirmasi)) }}</span>
                        @if($c->tanggal_konfirmasi)<div class="muted" style="font-size:11.5px;margin-top:4px">{{ $c->tanggal_konfirmasi->format('d/m/Y H:i') }}</div>@endif
                    </td>
                    <td>
                        @if($c->tanggal_usulan_baru)
                            <div class="cell-text"><strong style="font-weight:650">{{ $c->tanggal_usulan_baru->translatedFormat('d M Y') }}</strong><small>{{ \Illuminate\Support\Str::limit($c->alasan_ketidaksesuaian, 40) }}</small></div>
                        @else <span class="muted">—</span> @endif
                    </td>
                    <td class="t-right">
                        <div class="row-actions" style="margin-bottom:6px">
                            <form method="post" action="{{ route('preventive.konfirmasi.proses', $c) }}">
                                @csrf <input type="hidden" name="status_konfirmasi" value="tersedia"><input type="hidden" name="token_qr" value="{{ $c->token_qr }}">
                                <button class="btn btn-sm" type="submit"><x-icon name="check-circle" :size="14" />Tersedia</button>
                            </form>
                            @if($c->jadwal && (in_array($c->jadwal->status_jadwal, ['siap_diperiksa', 'dalam_pemeriksaan', 'menunggu_validasi_karyawan', 'menunggu_validasi_ketua_it', 'selesai', 'ditolak'], true) || $c->jadwal->formulir))
                                <a class="btn btn-sm btn-outline" href="{{ route('preventive.checklist.edit', $c->jadwal) }}">Checksheet</a>
                            @endif
                        </div>
                        <details style="text-align:left">
                            <summary style="font-size:12px;color:#b45309;cursor:pointer;font-weight:650;text-align:right;list-style:none">Tidak tersedia / usul tanggal baru ▾</summary>
                            <form method="post" action="{{ route('preventive.konfirmasi.proses', $c) }}" style="margin-top:10px;background:var(--warn-soft);padding:12px;border-radius:11px;border:1px solid var(--warn-line)">
                                @csrf <input type="hidden" name="status_konfirmasi" value="tidak_tersedia"><input type="hidden" name="token_qr" value="{{ $c->token_qr }}">
                                <div class="field" style="margin-bottom:10px"><label style="font-size:11.5px">Tanggal usulan *</label><input type="date" name="tanggal_usulan_baru" value="{{ now()->addDays(3)->format('Y-m-d') }}" required></div>
                                <div class="field" style="margin-bottom:10px"><label style="font-size:11.5px">Alasan *</label><input type="text" name="alasan_ketidaksesuaian" placeholder="Sedang tutup buku bulanan" required></div>
                                <button class="btn btn-sm btn-warning" type="submit">Kirim usulan</button>
                            </form>
                        </details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty"><div class="empty-ico"><x-icon name="user-check" :size="26" /></div><strong>Belum ada konfirmasi</strong>Konfirmasi muncul setelah jadwal dibuat.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="panel-foot">{{ $confirmations->links() }}</div>
</div>
@endsection
