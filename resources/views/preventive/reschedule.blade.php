@extends('layouts.app')

@section('content')
<x-page-header title="Riwayat Penjadwalan" :crumbs="['Pemeliharaan Preventif', 'Riwayat Penjadwalan']" />

<div class="panel">
    <div class="panel-head">
        <div class="panel-title"><span class="tico"><x-icon name="refresh" :size="16" /></span>Proses Penjadwalan Ulang</div>
    </div>
    <form method="post" action="{{ route('preventive.reschedule.store') }}">
        @csrf
        <div class="panel-body">
            <div class="form-grid cols-3">
                <div class="field">
                    <label>Jadwal preventif *</label>
                    <select name="jadwal_preventif_id" required>
                        <option value="">— Pilih jadwal aktif —</option>
                        @foreach($activeSchedules as $s)
                            <option value="{{ $s->jadwal_preventif_id }}">{{ $s->dataPc->kode_inventaris ?? '-' }} · {{ $s->dataPc->nama_pc ?? '-' }} ({{ $s->tanggal_rencana->format('d/m/Y') }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label>Tanggal pengganti *</label><input type="date" name="tanggal_pengganti" value="{{ now()->addDays(5)->format('Y-m-d') }}" required></div>
                <div class="field">
                    <label>Diajukan oleh *</label>
                    <select name="diajukan_oleh" required><option value="karyawan">Karyawan (PIC)</option><option value="teknisi">Teknisi IT</option></select>
                </div>
            </div>
            <div class="field"><label>Alasan perubahan *</label><input type="text" name="alasan_perubahan" placeholder="Menyesuaikan operasional departemen / dinas luar" required></div>
        </div>
        <div class="form-actions"><button class="btn" type="submit"><x-icon name="save" :size="15" />Simpan Perubahan Jadwal</button></div>
    </form>
</div>

<div class="panel">
    <div class="panel-head">
        <div>
            <div class="panel-title"><span class="tico"><x-icon name="clock" :size="16" /></span>Catatan Perubahan Tanggal</div>
            <div class="panel-desc">Jejak audit setiap reschedule</div>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Waktu</th><th>Perangkat</th><th>Perubahan Tanggal</th><th>Diajukan oleh</th><th>Alasan</th><th>Diproses oleh</th></tr></thead>
            <tbody>
            @forelse($histories as $h)
                <tr>
                    <td class="nowrap">{{ ($h->diproses_pada ?? $h->created_at)?->translatedFormat('d M Y, H:i') }}</td>
                    <td><div class="cell-text"><strong>{{ $h->jadwal?->dataPc?->nama_pc ?? '-' }}</strong><small class="mono">{{ $h->jadwal?->dataPc?->kode_inventaris ?? '-' }}</small></div></td>
                    <td class="nowrap">
                        <span class="badge badge-neutral plain">{{ $h->tanggal_sebelumnya->translatedFormat('d M Y') }}</span>
                        <x-icon name="arrow-right" :size="14" style="margin:0 4px;vertical-align:middle;color:#98a4b6" />
                        <span class="badge badge-success plain">{{ $h->tanggal_pengganti->translatedFormat('d M Y') }}</span>
                    </td>
                    <td>
                        <div class="cell-text"><strong style="font-weight:650">{{ ucfirst($h->diajukan_oleh) }}</strong>@if($h->karyawan)<small>{{ $h->karyawan->nama_karyawan }}</small>@endif</div>
                    </td>
                    <td style="max-width:300px">{{ $h->alasan_perubahan }}</td>
                    <td>{{ $h->pemroses->nama_lengkap ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty"><div class="empty-ico"><x-icon name="refresh" :size="26" /></div><strong>Belum ada riwayat</strong>Perubahan jadwal akan tercatat di sini.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="panel-foot">{{ $histories->links() }}</div>
</div>
@endsection
