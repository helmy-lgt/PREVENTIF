@extends('layouts.app')

@section('content')
<x-page-header title="Riwayat Pemindaian QR" :crumbs="['Validasi Preventif', 'Riwayat Pemindaian QR']" />

<div class="hero" style="padding:24px 30px;border-radius:18px">
    <div style="max-width:520px">
        <h2 style="font-size:19px;font-weight:800;letter-spacing:-.02em">Verifikasi cepat token QR</h2>
        <p style="margin-top:6px">Masukkan token dari label PC (<span class="mono">QR-PC-…</span>), konfirmasi karyawan (<span class="mono">QR-KONF-…</span>), atau validasi checksheet (<span class="mono">QR-VAL-…</span>).</p>
    </div>
    <form method="post" action="{{ route('qr.pindai') }}" style="display:flex;gap:10px;flex:1;min-width:300px;max-width:560px">
        @csrf
        <input type="text" name="token_qr" placeholder="Tempel kode token di sini…" required style="background:#fff;border-color:transparent">
        <button class="btn btn-light" type="submit" style="flex-shrink:0"><x-icon name="scan" :size="16" />Verifikasi</button>
    </form>
</div>

<div class="panel">
    <div class="panel-toolbar">
        <form class="filters" method="get" action="{{ route('validation.page', ['page' => 'pemindaian-qr']) }}">
            <div class="field-inline"><x-icon name="search" :size="16" /><input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama pemindai, NIK, IP, token…"></div>
            <select name="jenis_pemindaian">
                <option value="">Semua jenis</option>
                <option value="validasi_karyawan" {{ request('jenis_pemindaian') === 'validasi_karyawan' ? 'selected' : '' }}>Validasi karyawan</option>
                <option value="validasi_ketua_it" {{ request('jenis_pemindaian') === 'validasi_ketua_it' ? 'selected' : '' }}>Validasi Kepala Bagian IT</option>
            </select>
            <select name="hasil_pemindaian">
                <option value="">Semua hasil</option>
                @foreach(['berhasil' => 'Berhasil', 'gagal' => 'Gagal', 'token_kadaluarsa' => 'Token kadaluarsa', 'token_sudah_digunakan' => 'Token sudah digunakan'] as $k => $v)<option value="{{ $k }}" {{ request('hasil_pemindaian') === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
            </select>
            <button class="btn" type="submit"><x-icon name="filter" :size="15" />Terapkan</button>
            <a class="btn btn-outline" href="{{ route('validation.page', ['page' => 'pemindaian-qr']) }}">Reset</a>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Waktu</th><th>Token &amp; Dokumen</th><th>Jenis</th><th>Pemindai</th><th>IP &amp; Perangkat</th><th>Hasil</th></tr></thead>
            <tbody>
            @forelse($logs as $log)
                @php $cls = match($log->hasil_pemindaian) { 'berhasil' => 'badge-success', 'token_sudah_digunakan' => 'badge-warning', default => 'badge-danger' }; @endphp
                <tr>
                    <td class="nowrap"><div class="cell-text"><strong style="font-weight:650">{{ $log->dipindai_pada?->translatedFormat('d M Y') }}</strong><small>{{ $log->dipindai_pada?->format('H:i:s') }}</small></div></td>
                    <td><div class="cell-text"><span class="code-pill" style="align-self:flex-start">{{ $log->validasi->token_qr ?? '-' }}</span><small style="margin-top:4px">{{ $log->validasi?->formulir?->nomor_dokumen ?? '-' }} · {{ $log->validasi?->formulir?->dataPc?->kode_inventaris ?? '-' }}</small></div></td>
                    <td><span class="badge badge-info plain">{{ ucfirst(str_replace('_', ' ', $log->jenis_pemindaian)) }}</span></td>
                    <td>
                        <div class="cell"><x-avatar :name="$log->nama_pemindai ?: 'N A'" :size="30" />
                            <div class="cell-text"><strong style="font-weight:600">{{ $log->nama_pemindai ?: '-' }}</strong><small>{{ $log->nomor_induk_pemindai ?: '-' }}</small></div>
                        </div>
                    </td>
                    <td><div class="cell-text"><span class="mono" style="font-size:12px;font-weight:600">{{ $log->alamat_ip ?: '-' }}</span><small>{{ \Illuminate\Support\Str::limit($log->perangkat_pemindai, 44) }}</small></div></td>
                    <td><span class="badge {{ $cls }}">{{ ucfirst(str_replace('_', ' ', $log->hasil_pemindaian)) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty"><div class="empty-ico"><x-icon name="scan" :size="26" /></div><strong>Belum ada riwayat pemindaian</strong>Setiap validasi QR akan tercatat di sini.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="panel-foot">{{ $logs->links() }}</div>
</div>
@endsection
