@extends('layouts.app')

@section('content')
@php
    $canManageKerusakan = auth()->user()?->canAccess('kerusakan.manage') ?? false;
@endphp
<x-page-header title="Data Kerusakan PC" :crumbs="['Operasional', 'Data Kerusakan']">
    <x-slot:actions>
        @if($canManageKerusakan)
            <a class="btn" href="{{ route('kerusakan.create') }}"><x-icon name="plus" :size="16" />Tambah Laporan</a>
        @endif
    </x-slot:actions>
</x-page-header>

@php
    $curStatus = request('status_kerusakan');
    $curDelay = request('akibat_keterlambatan_preventif');
    $hasFilter = request()->anyFilled(['q', 'status_kerusakan', 'kategori_kerusakan', 'tingkat_urgensi', 'akibat_keterlambatan_preventif', 'per_page']);
@endphp

{{-- Kartu Ringkasan KPI (Filter Cepat) --}}
<div class="kpi-grid" style="grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:14px;margin-bottom:18px">
    <a href="{{ route('kerusakan.index') }}" class="kpi" style="{{ empty($curStatus) && empty($curDelay) && !request()->filled('q') && !request()->filled('kategori_kerusakan') && !request()->filled('tingkat_urgensi') ? 'border-color:var(--brand-500);background:var(--brand-soft);' : '' }}">
        <span class="kpi-ico teal"><x-icon name="alert-circle" :size="22" /></span>
        <div>
            <div class="kpi-label">Semua Laporan</div>
            <div class="kpi-value">{{ $stats['total'] }}</div>
        </div>
    </a>

    <a href="{{ route('kerusakan.index', ['status_kerusakan' => 'aktif']) }}" class="kpi" style="{{ $curStatus === 'aktif' ? 'border-color:#d97706;background:#fffbeb;' : '' }}">
        <span class="kpi-ico amber"><x-icon name="activity" :size="22" /></span>
        <div>
            <div class="kpi-label">Dalam Penanganan</div>
            <div class="kpi-value" style="color:#d97706">{{ $stats['aktif'] }}</div>
        </div>
    </a>

    <a href="{{ route('kerusakan.index', ['status_kerusakan' => 'selesai']) }}" class="kpi" style="{{ $curStatus === 'selesai' ? 'border-color:var(--ok);background:var(--ok-soft);' : '' }}">
        <span class="kpi-ico green"><x-icon name="check-circle" :size="22" /></span>
        <div>
            <div class="kpi-label">Selesai</div>
            <div class="kpi-value" style="color:var(--ok)">{{ $stats['selesai'] }}</div>
        </div>
    </a>

    <a href="{{ route('kerusakan.index', ['akibat_keterlambatan_preventif' => '1']) }}" class="kpi" style="{{ $curDelay === '1' ? 'border-color:#e11d48;background:#fff1f2;' : '' }}">
        <span class="kpi-ico rose"><x-icon name="clock" :size="22" /></span>
        <div>
            <div class="kpi-label">Imbas Pemeliharaan Tertunda</div>
            <div class="kpi-value" style="color:#e11d48">{{ $stats['akibat_preventif'] }}</div>
        </div>
    </a>
</div>

<div class="panel">
    <div class="panel-toolbar">
        <form class="filters" method="get" action="{{ route('kerusakan.index') }}" style="display:flex;align-items:center;gap:10px;flex-wrap:nowrap;overflow-x:auto">
            <div class="field-inline" style="flex:1 1 auto;min-width:240px">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari tiket, nama PC, pelapor, atau kendala…">
            </div>

            <select name="status_kerusakan" onchange="this.form.submit()" style="width:auto;min-width:160px">
                <option value="">Semua Status</option>
                <option value="aktif" {{ $curStatus === 'aktif' ? 'selected' : '' }}>Dalam Penanganan (Aktif)</option>
                <option value="dilaporkan" {{ $curStatus === 'dilaporkan' ? 'selected' : '' }}>Dilaporkan</option>
                <option value="dalam_perbaikan" {{ $curStatus === 'dalam_perbaikan' ? 'selected' : '' }}>Dalam Perbaikan</option>
                <option value="menunggu_sparepart" {{ $curStatus === 'menunggu_sparepart' ? 'selected' : '' }}>Menunggu Sparepart</option>
                <option value="selesai" {{ $curStatus === 'selesai' ? 'selected' : '' }}>Selesai</option>
                <option value="dibatalkan" {{ $curStatus === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
            </select>

            <select name="kategori_kerusakan" onchange="this.form.submit()" style="width:auto;min-width:150px">
                <option value="">Semua Kategori</option>
                <option value="hardware" {{ request('kategori_kerusakan') === 'hardware' ? 'selected' : '' }}>Hardware</option>
                <option value="software" {{ request('kategori_kerusakan') === 'software' ? 'selected' : '' }}>Software</option>
                <option value="jaringan" {{ request('kategori_kerusakan') === 'jaringan' ? 'selected' : '' }}>Jaringan</option>
                <option value="operasional" {{ request('kategori_kerusakan') === 'operasional' ? 'selected' : '' }}>Operasional</option>
                <option value="lainnya" {{ request('kategori_kerusakan') === 'lainnya' ? 'selected' : '' }}>Lainnya</option>
            </select>

            @if($hasFilter)
                <a class="btn btn-outline" href="{{ route('kerusakan.index') }}" style="white-space:nowrap">Reset Filter</a>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:160px;white-space:nowrap">No. Tiket</th>
                    <th style="min-width:200px">Komputer / Perangkat</th>
                    <th style="min-width:150px">Pelapor</th>
                    <th>Kendala</th>
                    <th style="width:140px;white-space:nowrap">Kategori</th>
                    <th style="width:160px;white-space:nowrap">Status</th>
                    <th class="t-right w-1" style="width:110px;text-align:right">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($kerusakans as $k)
                <tr>
                    <td class="nowrap" style="white-space:nowrap">
                        <a href="{{ route('kerusakan.show', $k) }}" class="mono" style="font-weight:700;color:var(--brand-700);font-size:13px;text-decoration:none">{{ $k->nomor_laporan }}</a>
                        <div style="font-size:12px;color:var(--muted);margin-top:2px">
                            {{ $k->tanggal_lapor ? $k->tanggal_lapor->translatedFormat('d M Y') : '-' }}
                        </div>
                    </td>
                    <td>
                        <div class="cell">
                            <span class="cell-icon"><x-icon name="monitor" :size="18" /></span>
                            <div class="cell-text">
                                <strong style="color:var(--ink-1);font-size:13.5px">{{ $k->dataPc?->nama_pc ?? 'PC Terhapus' }}</strong>
                                <small class="mono" style="color:var(--muted)">{{ $k->dataPc?->kode_inventaris ?? '-' }}</small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div style="font-weight:600;color:var(--ink-1);font-size:13.5px">{{ $k->pelapor?->nama_karyawan ?? 'Umum' }}</div>
                        <div style="font-size:12px;color:var(--muted);margin-top:2px">
                            {{ $k->pelapor?->departemen ?? '-' }}@if($k->pelapor?->sub_departemen) · {{ $k->pelapor->sub_departemen }}@endif
                        </div>
                    </td>
                    <td>
                        <div style="font-weight:600;color:var(--ink-1);font-size:13.5px">{{ $k->judul_kerusakan }}</div>
                        @if($k->akibat_keterlambatan_preventif)
                            <div style="font-size:11.5px;color:#dc2626;margin-top:3px;display:flex;align-items:center;gap:4px;font-weight:500">
                                <x-icon name="clock" :size="12" />
                                <span>Terkait pemeliharaan tertunda</span>
                            </div>
                        @endif
                    </td>
                    <td class="nowrap" style="white-space:nowrap">
                        <div style="font-weight:600;font-size:13px;color:var(--ink-1)">{{ $k->kategori_label }}</div>
                        <div style="font-size:11.5px;color:var(--muted);margin-top:2px">
                            Urgensi: <span style="{{ in_array($k->tingkat_urgensi, ['kritis', 'tinggi']) ? 'color:#dc2626;font-weight:600' : 'color:#64748b' }}">{{ $k->urgensi_label }}</span>
                        </div>
                    </td>
                    <td class="nowrap" style="white-space:nowrap">
                        <span class="badge {{ $k->status_badge_class }}" style="font-size:11.5px;padding:3px 10px">{{ $k->status_label }}</span>
                        @if($k->teknisi)
                            <div style="font-size:11.5px;color:var(--muted);margin-top:4px;display:flex;align-items:center;gap:4px">
                                <x-icon name="user" :size="11" />{{ $k->teknisi->nama_lengkap }}
                            </div>
                        @else
                            <div style="font-size:11.5px;color:var(--muted);margin-top:4px">Belum ada teknisi</div>
                        @endif
                    </td>
                    <td class="t-right w-1" style="white-space:nowrap;text-align:right">
                        <div class="row-actions" style="justify-content:flex-end;gap:4px">
                            @if($canManageKerusakan)
                                @if($k->status_kerusakan === 'dilaporkan')
                                    <a href="{{ route('kerusakan.tindakan', $k) }}" class="btn btn-sm" style="padding:4px 10px;font-size:12px" title="Mulai diagnosa trouble">
                                        <x-icon name="tool" :size="13" /><span>Tangani</span>
                                    </a>
                                @elseif(in_array($k->status_kerusakan, ['dalam_perbaikan', 'menunggu_sparepart'], true))
                                    <a href="{{ route('kerusakan.tindakan', $k) }}" class="btn btn-sm btn-warning" style="padding:4px 10px;font-size:12px" title="Update penanganan teknisi">
                                        <x-icon name="refresh-cw" :size="13" /><span>Update</span>
                                    </a>
                                @endif
                            @endif

                            <a class="icon-btn" href="{{ route('kerusakan.show', $k) }}" title="Lihat Detail Laporan"><x-icon name="eye" :size="16" /></a>
                            @if($canManageKerusakan)
                                <a class="icon-btn" href="{{ route('kerusakan.edit', $k) }}" title="Edit Info Laporan"><x-icon name="edit" :size="16" /></a>
                                <form method="post" action="{{ route('kerusakan.destroy', $k) }}" style="display:inline">
                                    @csrf @method('DELETE')
                                    <button class="icon-btn danger" type="submit" title="Hapus Laporan" onclick="return simaitConfirmForm(event, 'Apakah Anda yakin ingin menghapus laporan trouble {{ $k->nomor_laporan }}?', 'Hapus Laporan Trouble', 'Ya, Hapus', 'danger')">
                                        <x-icon name="trash" :size="16" />
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <div class="empty">
                            <div class="empty-ico"><x-icon name="alert-circle" :size="28" /></div>
                            <strong>Belum ada laporan kerusakan</strong>
                            <p style="margin:6px 0 16px;color:var(--muted);font-size:13px">Seluruh komputer tercatat beroperasi dengan normal atau tidak ada yang cocok dengan filter.</p>
                            @if($canManageKerusakan)
                                <a class="btn btn-sm" href="{{ route('kerusakan.create') }}">
                                    <x-icon name="plus" :size="14" />
                                    <span>Tambah Laporan Baru</span>
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="panel-foot">
        {{ $kerusakans->links('pagination.simait') }}
    </div>
</div>
@endsection
