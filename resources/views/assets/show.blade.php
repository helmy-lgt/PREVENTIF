@extends('layouts.app')

@section('content')
@php 
    $sc = match($asset->status_pc) { 
        'aktif' => 'badge-success', 
        'rusak' => 'badge-danger', 
        'tidak_digunakan' => 'badge-warning', 
        default => 'badge-neutral' 
    }; 
@endphp
@php
    $showKat = in_array($asset->kategori, ['PC', 'Laptop'], true) ? $asset->kategori : null;
    $backAssetUrl = $showKat ? route('assets.index', ['kategori' => $showKat]) : route('assets.index');
@endphp
<x-page-header :title="$asset->nama_pc" :crumbs="[['Data Aset', route('assets.index')], [$showKat ?: 'Komputer', $backAssetUrl], $asset->kode_inventaris]">
    <x-slot:actions>
        <a class="btn btn-outline" href="{{ $backAssetUrl }}"><x-icon name="arrow-left" :size="15" />Kembali</a>
        @if(auth()->user()?->canAccess('assets.manage'))
            <a class="btn" href="{{ route('assets.edit', $asset) }}"><x-icon name="edit" :size="15" />Edit {{ $showKat ?: 'Aset' }}</a>
        @endif
    </x-slot:actions>
</x-page-header>

{{-- ==================== BAGIAN ATAS: SPESIFIKASI & PANEL KONTROL KONDISI (SIMETRIS) ==================== --}}
<div class="dash-row" style="grid-template-columns: minmax(0, 1.45fr) minmax(0, 1fr); gap: 20px; margin-bottom: 22px; align-items: stretch">
    {{-- KOLOM KIRI: DATA SPESIFIKASI & PENGGUNA (2 SUB-KOLOM SIMETRIS) --}}
    <div class="panel" style="display:flex;flex-direction:column;margin-bottom:0">
        <div class="profile-hero" style="padding:18px 22px;border-bottom:1px solid #f1f5f9">
            @if($asset->gambar_aset)
                <img src="{{ $asset->gambar_aset }}" alt="{{ $asset->nama_pc }}" style="width:62px;height:62px;border-radius:14px;object-fit:cover;border:1px solid #e2e8f0;flex-shrink:0">
            @else
                <span class="cell-icon" style="width:54px;height:54px;border-radius:14px"><x-icon name="monitor" :size="26" /></span>
            @endif
            <div style="flex:1;min-width:0">
                <h2 style="font-size:18px;margin:0 0 6px">{{ $asset->nama_pc }}</h2>
                <div style="display:flex;gap:7px;align-items:center;flex-wrap:wrap">
                    <span class="code-pill">{{ $asset->kode_inventaris }}</span>
                    <span class="badge {{ $sc }}">{{ $asset->status_penggunaan ?: ucfirst(str_replace('_', ' ', $asset->status_pc)) }}</span>
                    @if(isset($wpEvaluation) && ($wpEvaluation['has_preventif'] ?? false))
                        <span class="badge" style="{{ $wpEvaluation['status']['badge_style'] }};font-weight:700">
                            WP: {{ $wpEvaluation['health_score'] }}% ({{ $wpEvaluation['status']['label'] }})
                        </span>
                    @else
                        @if($asset->kondisi)
                            <span class="badge badge-neutral plain">Kondisi: {{ $asset->kondisi }}</span>
                        @endif
                        <span class="badge badge-neutral plain" style="font-size:11px"><x-icon name="clock" :size="12" /> Belum Pernah Preventif</span>
                    @endif
                    @if($asset->perlu_peremajaan)
                        <span class="badge badge-warning">Perlu Peremajaan</span>
                    @endif
                    @if($asset->is_draft)
                        <span class="badge badge-warning plain">Draft</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="panel-body" style="flex:1;padding:20px 22px">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px 26px">
                {{-- SUB-KOLOM 1: SPESIFIKASI TEKNIS --}}
                <div>
                    <div style="font-size:11px;font-weight:750;color:#64748b;text-transform:uppercase;letter-spacing:0.6px;margin-bottom:12px;display:flex;align-items:center;gap:6px">
                        <x-icon name="cpu" :size="13" />Spesifikasi Hardware &amp; OS
                    </div>
                    <table class="kv" style="font-size:12.5px">
                        <tbody>
                            <tr><th style="width:105px">Kategori</th><td><strong>{{ $asset->kategori ?: 'PC' }}</strong></td></tr>
                            <tr><th>Merek &amp; Model</th><td>{{ trim($asset->merek . ' ' . $asset->model) ?: '-' }}</td></tr>
                            <tr><th>Nomor Seri</th><td><span class="mono">{{ $asset->nomor_seri ?: '-' }}</span></td></tr>
                            <tr><th>Sistem Operasi</th><td>{{ $asset->sistem_operasi ?: '-' }}</td></tr>
                            <tr>
                                <th>Spesifikasi</th>
                                <td>
                                    <div><strong>{{ $asset->prosesor ?: 'CPU -' }}</strong></div>
                                    <div style="color:#64748b;font-size:12px;margin-top:2px">
                                        RAM: {{ $asset->ram ?: '-' }} &middot; {{ $asset->penyimpanan ?: '-' }}
                                    </div>
                                    @if($asset->ssd_gb || $asset->hdd_gb || $asset->vga)
                                        <div style="font-size:11.5px;color:#94a3b8;margin-top:2px">
                                            @if($asset->ssd_gb) SSD: {{ $asset->ssd_gb }} GB @endif
                                            @if($asset->hdd_gb) &middot; HDD: {{ $asset->hdd_gb }} GB @endif
                                            @if($asset->vga) &middot; VGA: {{ $asset->vga }} @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                            @if($asset->mac_address)
                                <tr><th>MAC Address</th><td><span class="mono">{{ $asset->mac_address }}</span></td></tr>
                            @endif
                            @if($asset->alias)
                                <tr><th>Alias Unit</th><td>{{ $asset->alias }}</td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                {{-- SUB-KOLOM 2: PENEMPATAN, PIC & NILAI --}}
                <div>
                    <div style="font-size:11px;font-weight:750;color:#64748b;text-transform:uppercase;letter-spacing:0.6px;margin-bottom:12px;display:flex;align-items:center;gap:6px">
                        <x-icon name="user" :size="13" />Pengguna &amp; Kepemilikan
                    </div>
                    <table class="kv" style="font-size:12.5px">
                        <tbody>
                            <tr>
                                <th style="width:105px">PIC Pemegang</th>
                                <td>
                                    @if($asset->karyawan)
                                        <div class="cell" style="gap:8px">
                                            <x-avatar :name="$asset->karyawan->nama_karyawan" :size="28" />
                                            <div class="cell-text">
                                                <strong style="font-size:13px">{{ $asset->karyawan->nama_karyawan }}</strong>
                                                <small class="mono">{{ $asset->karyawan->nomor_induk_karyawan }}</small>
                                            </div>
                                        </div>
                                    @else
                                        <span class="muted">Belum ditautkan ke PIC</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Departemen</th>
                                <td>
                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                                        <strong>{{ $asset->departemen_pengguna ?: ($asset->departemen ?: '-') }}</strong>
                                        @php
                                            $subDeptDisplay = $asset->sub_departemen ?: $asset->karyawan?->sub_departemen;
                                        @endphp
                                        @if($subDeptDisplay)
                                            <span class="badge badge-teal" style="font-size:11px;padding:2px 8px;font-weight:600">{{ $subDeptDisplay }}</span>
                                        @endif
                                    </div>
                                    @if($asset->departemen_pemilik && $asset->departemen_pemilik !== ($asset->departemen_pengguna ?: $asset->departemen))
                                        <div style="font-size:11px;color:#64748b;margin-top:2px">Pemilik: {{ $asset->departemen_pemilik }}</div>
                                    @endif
                                </td>
                            </tr>
                            <tr><th>Lokasi &amp; Area</th><td>{{ $asset->lokasi_perangkat ?: '-' }}{{ $asset->area_aset ? ' · ' . $asset->area_aset : '' }}</td></tr>
                            <tr><th>Tanggal Beli</th><td>{{ $asset->tanggal_beli ? $asset->tanggal_beli->translatedFormat('d F Y') : ($asset->tanggal_perolehan ? $asset->tanggal_perolehan->translatedFormat('d F Y') : '-') }}</td></tr>
                            <tr><th>Nilai Aset</th><td><strong style="color:var(--brand-700)">{{ $asset->formatted_nilai_perolehan }}</strong></td></tr>
                            <tr><th>Kepemilikan</th><td>{{ $asset->kepemilikan_aset ?: 'Milik Perusahaan' }}{{ $asset->negara_asal ? ' · Buatan ' . $asset->negara_asal : '' }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            @if($asset->detail_spek || $asset->keterangan)
                <div style="margin-top:16px;padding-top:14px;border-top:1px dashed #e2e8f0;font-size:12px;color:#64748b">
                    <strong style="color:#334155">Catatan Tambahan:</strong> {{ $asset->detail_spek ?: $asset->keterangan }}
                </div>
            @endif

            @if(!empty($asset->data_lainnya) && is_array($asset->data_lainnya))
                <div style="margin-top:16px;padding-top:14px;border-top:1px dashed #e2e8f0;">
                    <strong style="color:#334155;font-size:12px;display:block;margin-bottom:8px">Atribut Tambahan:</strong>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));gap:8px">
                        @foreach($asset->data_lainnya as $item)
                            @php
                                $kLabel = is_array($item) ? ($item['kunci'] ?? '') : $loop->index;
                                $vVal = is_array($item) ? ($item['nilai'] ?? '') : $item;
                            @endphp
                            <div style="background:#f8fafc;padding:6px 10px;border-radius:6px;border:1px solid #e2e8f0;font-size:12px">
                                <span style="color:#64748b">{{ $kLabel }}:</span> <strong style="color:#1e293b">{{ $vVal }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- JEJAK AUDIT & AUTENTIKASI SISTEM --}}
            <div style="margin-top:18px;padding:14px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap">
                <div style="display:flex;align-items:center;gap:10px">
                    <span style="display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:8px;background:var(--brand-soft);color:var(--brand-600)">
                        <x-icon name="shield-check" :size="18" />
                    </span>
                    <div>
                        <div style="font-size:12.5px;font-weight:700;color:#0f172a">Jejak Autentikasi &amp; Audit Data</div>
                        <div style="font-size:11.5px;color:#64748b">Integritas data sistem SIMAIT terverifikasi</div>
                    </div>
                </div>
                <div style="display:flex;gap:20px;font-size:12px;color:#475569;flex-wrap:wrap">
                    <div>
                        <span style="color:#64748b;display:block;font-size:11px">Tanggal Ditambahkan:</span>
                        <strong>{{ $asset->created_at ? $asset->created_at->translatedFormat('d F Y, H:i') : '-' }} WIB</strong>
                    </div>
                    <div>
                        <span style="color:#64748b;display:block;font-size:11px">Akun Pembuat (Entri Pertama):</span>
                        <strong style="color:var(--brand-700)">{{ $asset->dibuat_oleh ?: 'Administrator IT (admin)' }}</strong>
                    </div>
                    @if($asset->updated_at && $asset->updated_at != $asset->created_at)
                        <div>
                            <span style="color:#64748b;display:block;font-size:11px">Terakhir Diperbarui:</span>
                            <strong>{{ $asset->updated_at->translatedFormat('d F Y, H:i') }} WIB</strong>
                            @if($asset->diperbarui_oleh)
                                <span style="color:#64748b">oleh {{ $asset->diperbarui_oleh }}</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- KOLOM KANAN: ANALISIS SPK WEIGHTED PRODUCT & LABEL QR INVENTARIS --}}
    <div style="display:flex;flex-direction:column;gap:18px">
        {{-- KARTU ANALISIS SPK WEIGHTED PRODUCT --}}
        @if(isset($wpEvaluation))
            <div class="panel" style="margin-bottom:0;border-top:3px solid {{ $wpEvaluation['status']['color'] }};display:flex;flex-direction:column">
                <div class="panel-head" style="padding:14px 18px;border-bottom:1px solid #f1f5f9">
                    <div>
                        <div class="panel-title" style="font-size:13.5px">
                            <span class="tico" style="background:#e0f2fe;color:#0284c7"><x-icon name="calculator" :size="15" /></span>
                            Indeks Kondisi (ISO 55001) &bull; Metode Weighted Product
                        </div>
                        <div class="panel-desc">Metodologi ISO 55001:2024 &bull; Pengambilan Keputusan Aset</div>
                    </div>
                    <span class="badge" style="{{ $wpEvaluation['status']['badge_style'] }};font-size:11px">
                        Rank #{{ $wpEvaluation['rank'] }}
                    </span>
                </div>
                <div class="panel-body" style="padding:15px 18px">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                        <span style="font-size:13px;font-weight:700;color:#334155">{{ $wpEvaluation['status']['label'] }}</span>
                        <strong style="font-size:17px;font-weight:800;color:{{ $wpEvaluation['status']['color'] }}">{{ $wpEvaluation['health_score'] }}%</strong>
                    </div>
                    <div style="background:#e2e8f0;border-radius:99px;height:7px;overflow:hidden;width:100%;margin-bottom:12px">
                        <div style="background:{{ $wpEvaluation['status']['color'] }};width:{{ $wpEvaluation['health_score'] }}%;height:100%;border-radius:99px"></div>
                    </div>

                    {{-- 4 Pilar Kriteria Weighted Product (Skala 5 Terbaik s/d 1 Terendah) --}}
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px;font-size:11.5px;margin-bottom:12px">
                        <div style="background:#f8fafc;padding:6px 8px;border-radius:6px;border:1px solid #f1f5f9">
                            <div style="color:#64748b;display:flex;justify-content:space-between;align-items:center;font-size:11px">
                                <span>C1: Pemeliharaan Rutin (30%)</span>
                                <span style="color:var(--brand-600);font-weight:700;font-size:10px">Bobot 30%</span>
                            </div>
                            <strong style="color:{{ $wpEvaluation['ratings']['c1'] >= 4 ? '#0d9488' : ($wpEvaluation['ratings']['c1'] == 3 ? '#d97706' : '#dc2626') }};font-size:12px;display:block;margin-top:2px">
                                Skala {{ $wpEvaluation['ratings']['c1'] }}/5 &middot; {{ $wpEvaluation['ratings']['c1'] == 5 ? 'Lolos Checksheet' : ($wpEvaluation['ratings']['c1'] >= 3 ? 'Cukup Normal' : 'Ada Temuan') }}
                            </strong>
                        </div>
                        <div style="background:#f8fafc;padding:6px 8px;border-radius:6px;border:1px solid #f1f5f9">
                            <div style="color:#64748b;display:flex;justify-content:space-between;align-items:center;font-size:11px">
                                <span>C2: Bebas Trouble (25%)</span>
                                <span style="color:var(--brand-600);font-weight:700;font-size:10px">Bobot 25%</span>
                            </div>
                            <strong style="color:{{ $wpEvaluation['ratings']['c2'] >= 4 ? '#0d9488' : ($wpEvaluation['ratings']['c2'] == 3 ? '#d97706' : '#dc2626') }};font-size:12px;display:block;margin-top:2px">
                                Skala {{ $wpEvaluation['ratings']['c2'] }}/5 &middot; {{ $wpEvaluation['metrics']['c2_raw']['trouble_count'] }} Kali Rusak
                            </strong>
                        </div>
                        <div style="background:#f8fafc;padding:6px 8px;border-radius:6px;border:1px solid #f1f5f9">
                            <div style="color:#64748b;display:flex;justify-content:space-between;align-items:center;font-size:11px">
                                <span>C3: Bebas Downtime (25%)</span>
                                <span style="color:var(--brand-600);font-weight:700;font-size:10px">Bobot 25%</span>
                            </div>
                            <strong style="color:{{ $wpEvaluation['ratings']['c3'] >= 4 ? '#0d9488' : ($wpEvaluation['ratings']['c3'] == 3 ? '#d97706' : '#dc2626') }};font-size:12px;display:block;margin-top:2px">
                                Skala {{ $wpEvaluation['ratings']['c3'] }}/5 &middot; {{ $wpEvaluation['metrics']['c3_raw']['formatted'] }} Mati
                            </strong>
                        </div>
                        <div style="background:#f8fafc;padding:6px 8px;border-radius:6px;border:1px solid #f1f5f9">
                            <div style="color:#64748b;display:flex;justify-content:space-between;align-items:center;font-size:11px">
                                <span>C4: Usia Komputer (20%)</span>
                                <span style="color:var(--brand-600);font-weight:700;font-size:10px">Bobot 20%</span>
                            </div>
                            <strong style="color:{{ $wpEvaluation['ratings']['c4'] >= 4 ? '#0d9488' : ($wpEvaluation['ratings']['c4'] == 3 ? '#d97706' : '#dc2626') }};font-size:12px;display:block;margin-top:2px">
                                Skala {{ $wpEvaluation['ratings']['c4'] }}/5 &middot; {{ $wpEvaluation['metrics']['c4_raw']['age_formatted_short'] ?? ($wpEvaluation['metrics']['c4_raw']['age_years'] . ' Th') }} ({{ $wpEvaluation['ratings']['c4'] >= 4 ? 'Prima' : ($wpEvaluation['ratings']['c4'] == 3 ? 'Menengah' : 'Usang') }})
                            </strong>
                        </div>
                    </div>

                    <p style="font-size:12px;color:#475569;margin:0 0 10px;line-height:1.4">
                        {{ $wpEvaluation['rekomendasi'] }}
                    </p>

                    {{-- Collapsible Detail Perhitungan Matematis (S & V) --}}
                    <details style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px;font-size:11.5px">
                        <summary style="cursor:pointer;font-weight:600;color:var(--brand-700);display:flex;align-items:center;gap:6px">
                            <x-icon name="info" :size="13" />
                            <span>Lihat Rincian Rumus Vektor S &amp; V (Bab 4 TA)</span>
                        </summary>
                        <div style="margin-top:8px;padding-top:8px;border-top:1px dashed #cbd5e1;line-height:1.5;color:#334155">
                            <div><strong>Rumus Vektor S:</strong> <code>S = C1^0.30 &times; C2^0.25 &times; C3^0.25 &times; C4^0.20</code></div>
                            <div style="margin-top:3px"><strong>Substitusi Nilai:</strong> <code>S = {{ $wpEvaluation['ratings']['c1'] }}^0.30 &times; {{ $wpEvaluation['ratings']['c2'] }}^0.25 &times; {{ $wpEvaluation['ratings']['c3'] }}^0.25 &times; {{ $wpEvaluation['ratings']['c4'] }}^0.20</code></div>
                            <div style="margin-top:3px"><strong>Nilai Vektor S:</strong> <span class="mono" style="font-weight:700;color:var(--brand-700)">{{ $wpEvaluation['vector_s_formatted'] }}</span></div>
                            <div style="margin-top:3px"><strong>Nilai Vektor V (Preferensi):</strong> <span class="mono" style="font-weight:700;color:var(--info)">{{ $wpEvaluation['vector_v'] }}</span></div>
                            <div style="margin-top:8px;padding:6px 10px;background:var(--brand-soft);border-radius:6px;font-size:11px;color:var(--brand-700);line-height:1.45">
                                <strong>💡 Skala Terstandar (5 = Terbaik, 1 = Terendah):</strong> Seluruh kriteria terstandardisasi seragam di mana nilai 5 adalah kondisi paling optimal (bebas gangguan, 0 downtime, usia baru, checksheet lolos). Jika semua kriteria bernilai 5, Vektor S mencapai nilai maksimum 5.0 (Indeks Kesehatan 100%).
                            </div>
                        </div>
                    </details>
                </div>
            </div>
        @endif

        {{-- LABEL QR INVENTARIS (HORIZONTAL & KOMPAK) --}}
        <div class="panel" style="margin-bottom:0;flex:1;display:flex;flex-direction:column">
            <div class="panel-head" style="padding:13px 18px;border-bottom:1px solid #f1f5f9">
                <div class="panel-title" style="font-size:13.5px">
                    <span class="tico"><x-icon name="qr" :size="15" /></span>
                    Label QR Inventaris
                </div>
                <span class="badge badge-success plain" style="font-size:11px">QR Aktif</span>
            </div>
            <div class="panel-body" style="padding:14px 18px;display:flex;align-items:center;gap:16px;flex:1">
                <div style="background:#fff;border:1px solid var(--line);border-radius:12px;padding:8px;box-shadow:var(--shadow-1);flex-shrink:0">
                    {!! \App\Support\QrSvgGenerator::render(route('qr.verifikasi', $asset->token_qr), 96) !!}
                </div>
                <div style="flex:1;min-width:0">
                    <span class="code-pill" style="font-size:11px;word-break:break-all">{{ $asset->token_qr }}</span>
                    <p style="font-size:11.5px;color:#64748b;margin:6px 0 10px;line-height:1.4">
                        Pindai untuk verifikasi unit &amp; riwayat pemeliharaan di lapangan.
                    </p>
                    <a class="btn btn-sm btn-outline" style="font-size:11.5px;padding:4px 10px" href="{{ route('qr.verifikasi', $asset->token_qr) }}">
                        Buka Halaman QR <x-icon name="arrow-right" :size="13" />
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ==================== BAGIAN BAWAH: RIWAYAT JADWAL & KERUSAKAN (2 KOLOM SIMETRIS 50-50) ==================== --}}
<div class="dash-row halves" style="margin-bottom:22px;align-items:stretch">
    {{-- KOLOM BAWAH KIRI: RIWAYAT JADWAL PREVENTIF --}}
    <div class="panel" style="display:flex;flex-direction:column;margin-bottom:0">
        <div class="panel-head" style="padding:14px 18px">
            <div>
                <div class="panel-title" style="font-size:14px;display:flex;align-items:center;gap:7px">
                    <span class="tico"><x-icon name="calendar-check" :size="15" /></span>
                    Riwayat Jadwal Preventif
                    <span class="badge badge-neutral plain" style="font-size:11px">{{ $asset->jadwalPreventif->count() }}</span>
                </div>
                <div class="panel-desc">Jadwal tahunan dan dokumen checksheet</div>
            </div>
            <a class="btn btn-sm btn-outline" href="{{ route('preventive.page', ['page' => 'jadwal']) }}">
                <x-icon name="plus" :size="13" />Kelola Jadwal
            </a>
        </div>
        <div class="table-wrap" style="flex:1">
            <table>
                <thead>
                    <tr>
                        <th>Tahun</th>
                        <th>Rencana</th>
                        <th>Teknisi</th>
                        <th>Status</th>
                        <th class="t-right w-1">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($asset->jadwalPreventif as $s)
                    <tr>
                        <td><strong>{{ $s->tahun }}</strong></td>
                        <td class="nowrap" style="font-size:12.5px">{{ $s->tanggal_rencana->translatedFormat('d M Y') }}</td>
                        <td style="font-size:12.5px">{{ $s->teknisi->nama_lengkap ?? '-' }}</td>
                        <td><span class="badge {{ \App\Models\JadwalPreventif::badgeClass($s->status_jadwal) }}" style="font-size:11px">{{ \App\Models\JadwalPreventif::labelStatus($s->status_jadwal) }}</span></td>
                        <td class="w-1">
                            <div class="row-actions">
                                <a class="icon-btn" href="{{ route('preventive.checklist.edit', $s) }}" title="Checksheet"><x-icon name="clipboard-check" :size="15" /></a>
                                @if($s->formulir)<a class="icon-btn" href="{{ route('preventive.formulir.cetak', $s->formulir) }}" target="_blank" title="Cetak"><x-icon name="printer" :size="15" /></a>@endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty" style="padding:32px 16px">
                                <div class="empty-ico" style="width:42px;height:42px"><x-icon name="calendar" :size="20" /></div>
                                <strong style="font-size:13px">Belum ada jadwal preventif</strong>
                                <span style="font-size:12px;color:#64748b">Perangkat ini belum memiliki jadwal pemeriksaan berkala.</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- KOLOM BAWAH KANAN: RIWAYAT KERUSAKAN & TROUBLE PC --}}
    <div class="panel" style="display:flex;flex-direction:column;margin-bottom:0">
        <div class="panel-head" style="padding:14px 18px">
            <div>
                <div class="panel-title" style="font-size:14px;display:flex;align-items:center;gap:7px">
                    <span class="tico" style="background:#fee2e2;color:#dc2626"><x-icon name="alert-circle" :size="15" /></span>
                    Riwayat Kerusakan &amp; Trouble
                    <span class="badge badge-neutral plain" style="font-size:11px">{{ $asset->kerusakan->count() }}</span>
                </div>
                <div class="panel-desc">Catatan gangguan, penanganan, dan biaya perbaikan</div>
            </div>
            @if(auth()->user()?->canAccess('kerusakan.manage'))
                <a class="btn btn-sm btn-outline" href="{{ route('kerusakan.create', ['data_pc_id' => $asset->data_pc_id]) }}">
                    <x-icon name="plus" :size="13" />Lapor Trouble
                </a>
            @endif
        </div>
        <div class="table-wrap" style="flex:1">
            <table>
                <thead>
                    <tr>
                        <th>Tiket</th>
                        <th>Kendala</th>
                        <th>Status</th>
                        <th>Biaya</th>
                        <th class="t-right w-1">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($asset->kerusakan as $k)
                    <tr>
                        <td>
                            <strong class="mono" style="color:var(--brand-600);font-size:12px">{{ $k->nomor_laporan }}</strong>
                            <div style="font-size:11px;color:var(--muted)">{{ $k->tanggal_lapor ? $k->tanggal_lapor->translatedFormat('d M Y') : '-' }}</div>
                        </td>
                        <td>
                            <strong style="font-size:12.5px">{{ $k->judul_kerusakan }}</strong>
                            <div style="font-size:11px;color:#64748b;text-transform:capitalize">{{ $k->kategori_kerusakan }} &middot; {{ $k->tingkat_urgensi }}</div>
                        </td>
                        <td><span class="badge {{ $k->status_badge_class }}" style="font-size:11px">{{ $k->status_label }}</span></td>
                        <td style="font-size:12.5px">{{ $k->formatted_biaya }}</td>
                        <td class="w-1">
                            <div class="row-actions">
                                <a class="icon-btn" href="{{ route('kerusakan.show', $k) }}" title="Detail Trouble"><x-icon name="eye" :size="15" /></a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty" style="padding:32px 16px">
                                <div class="empty-ico" style="width:42px;height:42px;background:#ecfdf5;color:#059669"><x-icon name="check-circle" :size="20" /></div>
                                <strong style="font-size:13px">Tidak ada riwayat kerusakan</strong>
                                <span style="font-size:12px;color:#64748b">Perangkat ini belum pernah mengalami trouble atau kendala tercatat.</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
