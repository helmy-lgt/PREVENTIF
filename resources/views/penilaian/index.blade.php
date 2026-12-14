@extends('layouts.app')

@section('content')
<x-page-header 
    title="Penilaian Kondisi PC" 
    :crumbs="[['Data Aset', route('assets.index')], 'Penilaian Kondisi PC']">
    <x-slot:actions>
        <a class="btn btn-outline" href="{{ route('penilaian.export') }}">
            <x-icon name="download" :size="15" />Export Excel
        </a>
        <form method="post" action="{{ route('penilaian.sync') }}" style="display:inline" onsubmit="return simaitConfirmForm(event, 'Apakah Anda yakin ingin menyinkronkan status Perlu Peremajaan seluruh PC secara otomatis berdasarkan rekomendasi analisis kondisi?', 'Sinkronisasi Peremajaan', 'Ya, Sinkronkan', 'warning')">
            @csrf
            <button class="btn btn-outline" type="submit" style="border-color:#bae6fd;color:#0284c7;background:#f0f9ff">
                <x-icon name="refresh-cw" :size="15" />Sinkronkan Peremajaan
            </button>
        </form>
    </x-slot:actions>
</x-page-header>

{{-- 5 Kartu Ringkasan Kondisi (Interaktif sebagai Tab Filter Cepat) --}}
@php
    $curKat = request('kategori');
@endphp
<div class="kpi-grid" style="grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:14px;margin-bottom:18px">
    {{-- 1. Total Komputer --}}
    <a href="{{ route('penilaian.index') }}" class="kpi" style="text-decoration:none;cursor:pointer;transition:all .18s;{{ empty($curKat) && !request('q') && !request('departemen') ? 'border-color:var(--brand-500);background:var(--brand-soft);box-shadow:0 4px 14px rgba(79,70,229,0.12);' : '' }}">
        <span class="kpi-ico teal"><x-icon name="monitor" :size="22" /></span>
        <div>
            <div class="kpi-label" style="display:flex;align-items:center;gap:6px">
                Total Komputer
                @if(empty($curKat) && !request('q') && !request('departemen'))
                    <span class="badge badge-success plain" style="font-size:9.5px;padding:1px 6px">Semua</span>
                @endif
            </div>
            <div class="kpi-value">{{ $summary['total'] }}</div>
            <div class="kpi-note">Seluruh unit aktif dinilai</div>
        </div>
    </a>

    {{-- 2. Kondisi Prima --}}
    <a href="{{ route('penilaian.index', ['kategori' => 'prima']) }}" class="kpi" style="text-decoration:none;cursor:pointer;transition:all .18s;{{ $curKat === 'prima' ? 'border-color:#10b981;background:#ecfdf5;box-shadow:0 4px 14px rgba(16,185,129,0.18);' : '' }}">
        <span class="kpi-ico green"><x-icon name="check-circle" :size="22" /></span>
        <div>
            <div class="kpi-label" style="display:flex;align-items:center;gap:6px">
                Kondisi Prima
                @if($curKat === 'prima')
                    <span class="badge badge-success plain" style="font-size:9.5px;padding:1px 6px">Filter</span>
                @endif
            </div>
            <div class="kpi-value" style="color:#059669">{{ $summary['prima'] }}</div>
            <div class="kpi-note up">Skor &ge; 80% (Optimal)</div>
        </div>
    </a>

    {{-- 3. Kondisi Baik --}}
    <a href="{{ route('penilaian.index', ['kategori' => 'baik']) }}" class="kpi" style="text-decoration:none;cursor:pointer;transition:all .18s;{{ $curKat === 'baik' ? 'border-color:#0284c7;background:#f0f9ff;box-shadow:0 4px 14px rgba(2,132,199,0.18);' : '' }}">
        <span class="kpi-ico blue"><x-icon name="shield-check" :size="22" /></span>
        <div>
            <div class="kpi-label" style="display:flex;align-items:center;gap:6px">
                Kondisi Baik
                @if($curKat === 'baik')
                    <span class="badge badge-info plain" style="font-size:9.5px;padding:1px 6px">Filter</span>
                @endif
            </div>
            <div class="kpi-value" style="color:#0284c7">{{ $summary['baik'] }}</div>
            <div class="kpi-note">Skor 60 - 79% (Stabil)</div>
        </div>
    </a>

    {{-- 4. Perlu Perhatian --}}
    <a href="{{ route('penilaian.index', ['kategori' => 'perhatian']) }}" class="kpi" style="text-decoration:none;cursor:pointer;transition:all .18s;{{ $curKat === 'perhatian' ? 'border-color:#d97706;background:#fffbeb;box-shadow:0 4px 14px rgba(217,119,6,0.18);' : '' }}">
        <span class="kpi-ico amber"><x-icon name="alert-triangle" :size="22" /></span>
        <div>
            <div class="kpi-label" style="display:flex;align-items:center;gap:6px">
                Perlu Perhatian
                @if($curKat === 'perhatian')
                    <span class="badge badge-warning plain" style="font-size:9.5px;padding:1px 6px">Filter</span>
                @endif
            </div>
            <div class="kpi-value" style="color:#d97706">{{ $summary['perhatian'] }}</div>
            <div class="kpi-note warn">Skor 40 - 59% (Rentan)</div>
        </div>
    </a>

    {{-- 5. Butuh Peremajaan --}}
    <a href="{{ route('penilaian.index', ['kategori' => 'kritis']) }}" class="kpi" style="text-decoration:none;cursor:pointer;transition:all .18s;{{ $curKat === 'kritis' ? 'border-color:#dc2626;background:#fef2f2;box-shadow:0 4px 14px rgba(220,38,38,0.18);' : '' }}">
        <span class="kpi-ico rose"><x-icon name="alert-circle" :size="22" /></span>
        <div>
            <div class="kpi-label" style="display:flex;align-items:center;gap:6px">
                Butuh Peremajaan
                @if($curKat === 'kritis')
                    <span class="badge badge-danger plain" style="font-size:9.5px;padding:1px 6px">Filter</span>
                @endif
            </div>
            <div class="kpi-value" style="color:#dc2626">{{ $summary['kritis'] }}</div>
            <div class="kpi-note" style="color:{{ ($summary['kritis'] ?? 0) > 0 ? '#dc2626' : 'var(--muted)' }};font-weight:{{ ($summary['kritis'] ?? 0) > 0 ? '700' : '500' }}">
                {{ ($summary['kritis'] ?? 0) > 0 ? 'Prioritas penggantian' : 'Skor < 40% (Kritis)' }}
            </div>
        </div>
    </a>
</div>

{{-- Banner Metodologi Standar ISO 55001 & Weighted Product --}}
<div class="panel" style="margin-bottom:18px;background:#ffffff;border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow-1)">
    <div class="panel-body" style="padding:14px 20px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap">
            <div style="display:flex;align-items:center;gap:12px">
                <span class="cell-icon" style="background:var(--brand-soft);color:var(--brand-600);width:38px;height:38px;border-radius:10px;flex-shrink:0;border:1px solid var(--brand-200)">
                    <x-icon name="shield-check" :size="19" />
                </span>
                <div>
                    <div style="font-size:13.5px;font-weight:750;color:#0f172a;display:flex;align-items:center;gap:8px">
                        Standar Penilaian Kelayakan Aset Komputer
                        <span class="badge badge-neutral plain" style="font-size:10.5px;padding:1px 8px;font-weight:600">ISO 55001:2024 &bull; Weighted Product</span>
                    </div>
                    <div style="font-size:12px;color:#64748b;margin-top:2px">
                        Kondisi dihitung proporsional dari 4 pilar indikator operasional:
                    </div>
                </div>
            </div>

            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                <span class="badge plain" style="background:#f0fdf4;border:1px solid #bbf7d0;color:#15803d;font-size:11.5px;padding:4px 10px;font-weight:600">
                    Pemeliharaan Rutin (30%)
                </span>
                <span class="badge plain" style="background:#fffbeb;border:1px solid #fde68a;color:#b45309;font-size:11.5px;padding:4px 10px;font-weight:600">
                    Riwayat Kerusakan (25%)
                </span>
                <span class="badge plain" style="background:#f5f3ff;border:1px solid #ddd6fe;color:#6d28d9;font-size:11.5px;padding:4px 10px;font-weight:600">
                    Durasi Downtime (25%)
                </span>
                <span class="badge plain" style="background:#f1f5f9;border:1px solid #cbd5e1;color:#475569;font-size:11.5px;padding:4px 10px;font-weight:600">
                    Usia Komputer (20%)
                </span>
            </div>
        </div>
    </div>
</div>

{{-- Tabel Status & Prioritas Kondisi Komputer --}}
<div class="panel">
    <div class="panel-head">
        <div>
            <div class="panel-title">
                <span class="tico" style="background:#e0f2fe;color:#0284c7"><x-icon name="layers" :size="16" /></span>
                Daftar Kelayakan & Prioritas Kondisi Komputer
            </div>
            <div class="panel-desc">Urutan kondisi perangkat dari unit paling prima hingga yang mendesak untuk diganti</div>
        </div>
        <div style="display:flex;align-items:center;gap:8px">
            @if(request()->anyFilled(['q', 'kategori', 'departemen']))
                <span class="badge badge-info plain" style="font-weight:600">Filter Aktif</span>
            @endif
            <span class="badge badge-neutral plain" style="font-weight:700">{{ $items->total() }} Unit Komputer</span>
        </div>
    </div>

    {{-- Filter Bar Satu Baris Rapi (Panel Toolbar) --}}
    <div class="panel-toolbar" style="padding:14px 18px;border-bottom:1px solid var(--line-2);background:#f8fafc">
        <form class="filters" method="get" action="{{ route('penilaian.index') }}" style="gap:10px;align-items:center;display:flex;flex-wrap:wrap">
            <div class="field-inline" style="flex:1 1 240px;max-width:340px">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama PC, kode, atau PIC…">
            </div>

            <select name="kategori" onchange="this.form.submit()" style="min-width:180px">
                <option value="">Semua Kondisi</option>
                <option value="prima" {{ request('kategori') === 'prima' ? 'selected' : '' }}>Kondisi Prima (≥ 80%)</option>
                <option value="baik" {{ request('kategori') === 'baik' ? 'selected' : '' }}>Kondisi Baik (60 - 79%)</option>
                <option value="perhatian" {{ request('kategori') === 'perhatian' ? 'selected' : '' }}>Perlu Perhatian (40 - 59%)</option>
                <option value="kritis" {{ request('kategori') === 'kritis' ? 'selected' : '' }}>Butuh Peremajaan (&lt; 40%)</option>
            </select>

            <select name="departemen" onchange="this.form.submit()" style="min-width:170px">
                <option value="">Semua Departemen</option>
                @foreach($departemenList as $d)
                    <option value="{{ $d }}" {{ request('departemen') === $d ? 'selected' : '' }}>{{ $d }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-sm"><x-icon name="filter" :size="14" />Terapkan</button>
            @if(request()->anyFilled(['q', 'kategori', 'departemen']))
                <a href="{{ route('penilaian.index') }}" class="btn btn-sm btn-outline" title="Reset Filter"><x-icon name="x" :size="14" />Reset</a>
            @endif
        </form>
    </div>

    {{-- Tabel Sederhana & Ramah Manajemen --}}
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:70px;text-align:center">Prioritas</th>
                    <th>Perangkat Komputer</th>
                    <th>Pengguna & Departemen</th>
                    <th style="width:190px">Kondisi Aktual</th>
                    <th>Rekomendasi Tindakan</th>
                    <th class="t-right w-1">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($items as $item)
                <tr>
                    <td style="text-align:center">
                        @if($item['rank'] === 1)
                            <span class="badge" style="background:#fef3c7;color:#b45309;font-weight:800;border:1px solid #fde68a">#1</span>
                        @elseif($item['rank'] <= 3)
                            <span class="badge badge-neutral" style="font-weight:700">#{{ $item['rank'] }}</span>
                        @else
                            <span style="font-weight:600;color:#64748b;font-size:12.5px">#{{ $item['rank'] }}</span>
                        @endif
                    </td>
                    <td>
                        <div style="font-weight:700;color:#111827">
                            <a href="{{ route('assets.show', $item['data_pc_id']) }}" style="color:inherit;text-decoration:none">
                                {{ $item['nama_pc'] }}
                            </a>
                        </div>
                        <div style="display:flex;align-items:center;gap:6px;margin-top:2px">
                            <span class="code-pill" style="font-size:11px">{{ $item['kode_inventaris'] }}</span>
                            @if($item['perlu_peremajaan'])
                                <span class="badge badge-danger plain" style="font-size:10.5px;padding:1px 6px">Butuh Peremajaan</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        <div style="font-weight:600;font-size:13px;color:#1e293b">{{ $item['karyawan'] }}</div>
                        <div style="font-size:12px;color:#64748b;margin-top:1px">{{ $item['departemen'] }}</div>
                    </td>
                    <td>
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px">
                            <span class="badge plain" style="{{ $item['status']['badge_style'] }};font-size:11px;padding:2px 7px;font-weight:600">
                                {{ $item['status']['label'] }}
                            </span>
                            <strong style="font-size:13px;color:{{ $item['status']['color'] }}">{{ $item['health_score'] }}%</strong>
                        </div>
                        <div style="background:#e2e8f0;border-radius:99px;height:7px;overflow:hidden;width:100%">
                            <div style="background:{{ $item['status']['color'] }};width:{{ $item['health_score'] }}%;height:100%;border-radius:99px"></div>
                        </div>
                    </td>
                    <td>
                        <div style="font-size:12.5px;color:#334155;line-height:1.45;max-width:380px">
                            {{ $item['rekomendasi'] }}
                        </div>
                    </td>
                    <td class="w-1">
                        <div class="row-actions">
                            <a class="btn btn-sm btn-outline" href="{{ route('penilaian.show', $item['data_pc_id']) }}" title="Lihat Rincian Analisis & Rumus">
                                <x-icon name="file-text" :size="13" />Rincian
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        @if(request('kategori') === 'kritis')
                            <div class="empty" style="padding:48px 20px">
                                <div class="empty-ico" style="background:#ecfdf5;color:#059669;width:56px;height:56px;border-radius:16px;display:inline-flex;align-items:center;justify-content:center;margin-bottom:12px">
                                    <x-icon name="check-circle" :size="28" />
                                </div>
                                <strong style="font-size:15px;color:#0f172a;display:block;margin-bottom:4px">Tidak Ada PC yang Butuh Peremajaan</strong>
                                <p style="color:#64748b;font-size:13px;max-width:440px;margin:0 auto 16px;line-height:1.5">
                                    Seluruh komputer operasional dalam kondisi prima dan layak pakai. Belum ada unit yang tergolong kritis menurut evaluasi Weighted Product (ISO 55001).
                                </p>
                                <a href="{{ route('penilaian.index') }}" class="btn btn-sm btn-outline" style="display:inline-flex;align-items:center;gap:6px">
                                    <x-icon name="layers" :size="14" />Lihat Semua Komputer ({{ $summary['total'] }})
                                </a>
                            </div>
                        @elseif(request()->anyFilled(['q', 'kategori', 'departemen']))
                            <div class="empty" style="padding:48px 20px">
                                <div class="empty-ico" style="background:#f1f5f9;color:#64748b;width:56px;height:56px;border-radius:16px;display:inline-flex;align-items:center;justify-content:center;margin-bottom:12px">
                                    <x-icon name="search" :size="28" />
                                </div>
                                <strong style="font-size:15px;color:#0f172a;display:block;margin-bottom:4px">Tidak Ditemukan Komputer yang Sesuai</strong>
                                <p style="color:#64748b;font-size:13px;max-width:440px;margin:0 auto 16px;line-height:1.5">
                                    Tidak ada data komputer yang cocok dengan kriteria filter yang Anda pilih. Silakan sesuaikan kata kunci atau reset filter.
                                </p>
                                <a href="{{ route('penilaian.index') }}" class="btn btn-sm btn-outline" style="display:inline-flex;align-items:center;gap:6px">
                                    <x-icon name="x" :size="14" />Reset Filter
                                </a>
                            </div>
                        @else
                            <div class="empty" style="padding:48px 20px">
                                <div class="empty-ico" style="background:var(--brand-soft);color:var(--brand-600);width:56px;height:56px;border-radius:16px;display:inline-flex;align-items:center;justify-content:center;margin-bottom:12px">
                                    <x-icon name="monitor" :size="28" />
                                </div>
                                <strong style="font-size:15px;color:#0f172a;display:block;margin-bottom:4px">Belum Ada Komputer Aktif untuk Dinilai</strong>
                                <p style="color:#64748b;font-size:13px;max-width:440px;margin:0 auto 16px;line-height:1.5">
                                    Belum ada data PC aktif untuk dinilai. Pastikan data komputer sudah terdaftar dengan status aktif di modul Data Aset.
                                </p>
                                <a href="{{ route('assets.create') }}" class="btn btn-sm" style="display:inline-flex;align-items:center;gap:6px">
                                    <x-icon name="plus" :size="14" />Tambah Komputer
                                </a>
                            </div>
                        @endif
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($items->hasPages())
        <div class="panel-foot">
            {{ $items->links('pagination.simait') }}
        </div>
    @endif
</div>
@endsection
