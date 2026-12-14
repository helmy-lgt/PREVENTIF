@extends('layouts.app')

@section('content')
<x-page-header 
    :title="'Analisis Kondisi PC: ' . $pc->nama_pc" 
    subtitle="Rincian perhitungan matematis Metode Weighted Product (WP) dan keselarasan 4 Pilar ISO 55001:2024." 
    :crumbs="[['Data Aset', route('assets.index')], ['Penilaian Kondisi (WP)', route('penilaian.index')], $pc->kode_inventaris]">
    <x-slot:actions>
        <a class="btn btn-outline" href="{{ route('penilaian.index') }}"><x-icon name="arrow-left" :size="15" />Kembali ke Perangkingan</a>
        <a class="btn" href="{{ route('assets.show', $pc) }}"><x-icon name="monitor" :size="15" />Lihat Profil Aset</a>
    </x-slot:actions>
</x-page-header>

{{-- Hero Summary Card --}}
<div class="panel" style="margin-bottom:22px;background:linear-gradient(135deg, #f8fafc 0%, #ffffff 100%)">
    <div class="panel-body" style="padding:24px 28px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:24px;flex-wrap:wrap">
            <div style="display:flex;align-items:center;gap:20px;flex:1;min-width:300px">
                <div style="width:84px;height:84px;border-radius:20px;background:{{ $eval['status']['badge_style'] }};display:flex;flex-direction:column;align-items:center;justify-content:center;box-shadow:0 4px 12px rgba(0,0,0,0.06);flex-shrink:0">
                    <span style="font-size:26px;font-weight:800;color:{{ $eval['status']['color'] }};line-height:1">{{ $eval['health_score'] }}%</span>
                    <span style="font-size:10.5px;font-weight:700;color:{{ $eval['status']['color'] }};text-transform:uppercase;margin-top:2px">Skor Sehat</span>
                </div>
                <div>
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                        <span class="badge" style="{{ $eval['status']['badge_style'] }};font-size:12.5px;padding:4px 10px;font-weight:700">
                            {{ $eval['status']['label'] }}
                        </span>
                        <span class="badge badge-neutral" style="font-weight:700;font-size:12px">
                            Peringkat ke-{{ $eval['rank'] }}
                        </span>
                        @if($eval['perlu_peremajaan'])
                            <span class="badge badge-warning" style="font-weight:700">Perlu Peremajaan Segera</span>
                        @endif
                    </div>
                    <h2 style="margin:8px 0 4px;font-size:20px;font-weight:800;color:#0f172a">{{ $pc->nama_pc }}</h2>
                    <div style="font-size:13px;color:#64748b">
                        <span class="mono" style="font-weight:600">{{ $pc->kode_inventaris }}</span> · {{ $eval['departemen'] }} · PIC: <strong>{{ $eval['karyawan'] }}</strong>
                    </div>
                </div>
            </div>

            <div style="max-width:360px;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;box-shadow:0 1px 3px rgba(0,0,0,0.04)">
                <div style="font-size:11px;font-weight:700;color:#0284c7;text-transform:uppercase;letter-spacing:0.5px;display:flex;align-items:center;gap:5px;margin-bottom:4px">
                    <x-icon name="shield-check" :size="14" /> Rekomendasi ISO 55001:2024
                </div>
                <p style="font-size:12.5px;color:#334155;margin:0;line-height:1.45;font-weight:500">
                    {{ $eval['rekomendasi'] }}
                </p>
            </div>
        </div>
    </div>
</div>

{{-- 4 Pilar ISO 55001:2024 & Nilai Rating (1 - 5) --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(240px, 1fr));gap:16px;margin-bottom:24px">
    {{-- C1: Performance --}}
    <div class="panel" style="margin-bottom:0;border-top:3px solid var(--brand-600)">
        <div class="panel-body" style="padding:16px 18px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                <span style="font-size:11px;font-weight:700;color:var(--brand-600);text-transform:uppercase">1. Kinerja Pemeliharaan</span>
                <span class="badge" style="background:var(--brand-soft);color:var(--brand-700);font-weight:800;font-size:13px">Skala: {{ $eval['ratings']['c1'] }} / 5</span>
            </div>
            <h4 style="margin:0 0 4px;font-size:14px;color:#111827">C1: Checksheet Preventif</h4>
            <div style="font-size:12px;color:#64748b;margin-bottom:8px">Bobot: <strong>30% (+0.30)</strong> &middot; Sifat: <strong>Benefit</strong></div>
            <div style="background:#f8fafc;padding:10px 12px;border-radius:8px;font-size:12.5px;color:#334155;border:1px solid #f1f5f9;line-height:1.5">
                @if($eval['metrics']['c1_raw']['has_preventif'])
                    <div>Dokumen: <strong>{{ $eval['metrics']['c1_raw']['nomor_dokumen'] }}</strong></div>
                    <div>Tgl Pemeliharaan: {{ $eval['metrics']['c1_raw']['tanggal_preventif'] }}</div>
                    <div>Kelulusan Item: <strong>{{ $eval['metrics']['c1_raw']['pass_rate'] }}%</strong></div>
                @else
                    <div>Status Inspeksi: <strong>Belum ada riwayat checksheet</strong></div>
                @endif
                <div style="margin-top:4px;font-weight:600;color:var(--brand-600)">{{ $eval['ratings']['c1_desc'] }}</div>
            </div>
        </div>
    </div>

    {{-- C2: Reliability / Bebas Gangguan --}}
    <div class="panel" style="margin-bottom:0;border-top:3px solid {{ $eval['ratings']['c2'] >= 4 ? '#059669' : ($eval['ratings']['c2'] == 3 ? '#d97706' : '#dc2626') }}">
        <div class="panel-body" style="padding:16px 18px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                <span style="font-size:11px;font-weight:700;color:{{ $eval['ratings']['c2'] >= 4 ? '#059669' : ($eval['ratings']['c2'] == 3 ? '#d97706' : '#dc2626') }};text-transform:uppercase">2. Keandalan Bebas Trouble</span>
                <span class="badge" style="{{ $eval['ratings']['c2'] >= 4 ? 'background:#ecfdf5;color:#047857' : ($eval['ratings']['c2'] == 3 ? 'background:#fffbeb;color:#b45309' : 'background:#fff1f2;color:#be123c') }};font-weight:800;font-size:13px">Skala: {{ $eval['ratings']['c2'] }} / 5</span>
            </div>
            <h4 style="margin:0 0 4px;font-size:14px;color:#111827">C2: Frekuensi Kerusakan</h4>
            <div style="font-size:12px;color:#64748b;margin-bottom:8px">Bobot: <strong>25% (+0.25)</strong> &middot; Skala 5 = Terbaik (0 Trouble)</div>
            <div style="background:#f8fafc;padding:10px 12px;border-radius:8px;font-size:12.5px;color:#334155;border:1px solid #f1f5f9;line-height:1.5">
                <div>Riwayat Trouble: <strong>{{ $eval['metrics']['c2_raw']['trouble_count'] }} kali insiden</strong></div>
                <div style="margin-top:4px;font-weight:600;color:{{ $eval['ratings']['c2'] >= 4 ? '#059669' : ($eval['ratings']['c2'] == 3 ? '#b45309' : '#dc2626') }}">{{ $eval['ratings']['c2_desc'] }}</div>
            </div>
        </div>
    </div>

    {{-- C3: Availability / Bebas Downtime --}}
    <div class="panel" style="margin-bottom:0;border-top:3px solid {{ $eval['ratings']['c3'] >= 4 ? '#059669' : ($eval['ratings']['c3'] == 3 ? '#d97706' : '#dc2626') }}">
        <div class="panel-body" style="padding:16px 18px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                <span style="font-size:11px;font-weight:700;color:{{ $eval['ratings']['c3'] >= 4 ? '#059669' : ($eval['ratings']['c3'] == 3 ? '#d97706' : '#dc2626') }};text-transform:uppercase">3. Bebas Waktu Terhenti</span>
                <span class="badge" style="{{ $eval['ratings']['c3'] >= 4 ? 'background:#ecfdf5;color:#047857' : ($eval['ratings']['c3'] == 3 ? 'background:#fffbeb;color:#b45309' : 'background:#fff1f2;color:#be123c') }};font-weight:800;font-size:13px">Skala: {{ $eval['ratings']['c3'] }} / 5</span>
            </div>
            <h4 style="margin:0 0 4px;font-size:14px;color:#111827">C3: Durasi Downtime / Waktu Terhenti</h4>
            <div style="font-size:12px;color:#64748b;margin-bottom:8px">Bobot: <strong>25% (+0.25)</strong> &middot; Skala 5 = Terbaik (0 Jam)</div>
            <div style="background:#f8fafc;padding:10px 12px;border-radius:8px;font-size:12.5px;color:#334155;border:1px solid #f1f5f9;line-height:1.5">
                <div>Total Waktu Terhenti: <strong style="color:{{ $eval['ratings']['c3'] >= 4 ? '#059669' : ($eval['ratings']['c3'] == 3 ? '#d97706' : '#dc2626') }}">{{ $eval['metrics']['c3_raw']['formatted'] }}</strong></div>
                <div style="margin-top:4px;font-weight:600;color:{{ $eval['ratings']['c3'] >= 4 ? '#059669' : ($eval['ratings']['c3'] == 3 ? '#b45309' : '#dc2626') }}">{{ $eval['ratings']['c3_desc'] }}</div>
            </div>
        </div>
    </div>

    {{-- C4: Lifecycle / Kebugaran Usia --}}
    <div class="panel" style="margin-bottom:0;border-top:3px solid {{ $eval['ratings']['c4'] >= 4 ? '#059669' : ($eval['ratings']['c4'] == 3 ? '#d97706' : '#dc2626') }}">
        <div class="panel-body" style="padding:16px 18px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                <span style="font-size:11px;font-weight:700;color:{{ $eval['ratings']['c4'] >= 4 ? '#059669' : ($eval['ratings']['c4'] == 3 ? '#d97706' : '#dc2626') }};text-transform:uppercase">4. Kebugaran Siklus Usia</span>
                <span class="badge" style="{{ $eval['ratings']['c4'] >= 4 ? 'background:#ecfdf5;color:#047857' : ($eval['ratings']['c4'] == 3 ? 'background:#fffbeb;color:#b45309' : 'background:#fff1f2;color:#be123c') }};font-weight:800;font-size:13px">Skala: {{ $eval['ratings']['c4'] }} / 5</span>
            </div>
            <h4 style="margin:0 0 4px;font-size:14px;color:#111827">C4: Usia Pakai Aset</h4>
            <div style="font-size:12px;color:#64748b;margin-bottom:8px">Bobot: <strong>20% (+0.20)</strong> &middot; Skala 5 = Baru (&lt; 2 Th)</div>
            <div style="background:#f8fafc;padding:10px 12px;border-radius:8px;font-size:12.5px;color:#334155;border:1px solid #f1f5f9;line-height:1.5">
                <div>Tanggal Beli: <strong>{{ $eval['metrics']['c4_raw']['tanggal_beli'] }}</strong></div>
                <div>Usia Operasional: <strong style="color:#0f766e">{{ $eval['metrics']['c4_raw']['age_formatted'] }}</strong></div>
                <div style="margin-top:4px;font-weight:600;color:{{ $eval['ratings']['c4'] >= 4 ? '#059669' : ($eval['ratings']['c4'] == 3 ? '#0284c7' : '#dc2626') }}">{{ $eval['ratings']['c4_desc'] }}</div>
            </div>
        </div>
    </div>
</div>

{{-- Kotak Langkah Perhitungan Matematis Ilmiah (Bab 4 Sidang TA) --}}
<div class="panel">
    <div class="panel-head">
        <div>
            <div class="panel-title">
                <span class="tico"><x-icon name="calculator" :size="16" /></span>
                Langkah-Langkah Perhitungan Matematis Weighted Product (WP)
            </div>
            <div class="panel-desc">Transparansi rumus komputasi lengkap untuk penulisan Bab 4 Laporan Tugas Akhir</div>
        </div>
    </div>
    <div class="panel-body">
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(320px, 1fr));gap:20px">
            <div>
                <h4 style="font-size:14px;color:#0f172a;margin:0 0 8px;display:flex;align-items:center;gap:6px">
                    <span style="background:var(--brand-600);color:#fff;width:22px;height:22px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:800">1</span>
                    Normalisasi Pangkat Bobot (Wj)
                </h4>
                <p style="font-size:12.5px;color:#64748b;margin:0 0 10px;line-height:1.5">
                    Seluruh kriteria menggunakan skala seragam (5 = kondisi terbaik/optimal) dengan bobot utilitas:
                </p>
                <table class="kv" style="font-size:12.5px">
                    <tbody>
                        <tr><th>W1 (Checksheet Preventif)</th><td><strong style="color:var(--brand-600)">+0.30</strong></td></tr>
                        <tr><th>W2 (Keandalan Bebas Trouble)</th><td><strong style="color:var(--brand-600)">+0.25</strong></td></tr>
                        <tr><th>W3 (Ketersediaan Bebas Downtime)</th><td><strong style="color:var(--brand-600)">+0.25</strong></td></tr>
                        <tr><th>W4 (Kebugaran Usia Komputer)</th><td><strong style="color:var(--brand-600)">+0.20</strong></td></tr>
                    </tbody>
                </table>
            </div>

            <div>
                <h4 style="font-size:14px;color:#0f172a;margin:0 0 8px;display:flex;align-items:center;gap:6px">
                    <span style="background:var(--brand-600);color:#fff;width:22px;height:22px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:800">2</span>
                    Perhitungan Vektor S
                </h4>
                <p style="font-size:12.5px;color:#64748b;margin:0 0 10px;line-height:1.5">
                    Perkalian seluruh nilai skala rating kriteria yang telah dipangkatkan:
                </p>
                <div style="background:var(--surface-2);border:1px solid var(--line);border-radius:8px;padding:12px;font-family:monospace;font-size:12.5px;color:#1e293b;line-height:1.8">
                    S = ({{ $eval['ratings']['c1'] }})<sup>+0.30</sup> × ({{ $eval['ratings']['c2'] }})<sup>+0.25</sup> × ({{ $eval['ratings']['c3'] }})<sup>+0.25</sup> × ({{ $eval['ratings']['c4'] }})<sup>+0.20</sup><br>
                    S = {{ $eval['components_s']['c1'] }} × {{ $eval['components_s']['c2'] }} × {{ $eval['components_s']['c3'] }} × {{ $eval['components_s']['c4'] }}<br>
                    <strong style="color:var(--brand-600);font-size:13.5px">S = {{ $eval['vector_s_formatted'] }}</strong>
                </div>
            </div>

            <div>
                <h4 style="font-size:14px;color:#0f172a;margin:0 0 8px;display:flex;align-items:center;gap:6px">
                    <span style="background:var(--brand-600);color:#fff;width:22px;height:22px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:800">3</span>
                    Nilai Preferensi Vektor V & Indeks
                </h4>
                <p style="font-size:12.5px;color:#64748b;margin:0 0 10px;line-height:1.5">
                    Rasio preferensi relatif (Vektor V = S<sub>i</sub> / &sum;S) dan persentase indeks kesehatan ((S<sub>i</sub> - 1.0) / 4.0 &times; 100%):
                </p>
                <table class="kv" style="font-size:12.5px">
                    <tbody>
                        <tr><th>Nilai Vektor V</th><td><strong class="mono" style="color:#0f172a;font-size:13px">{{ number_format($eval['vector_v'], 6) }}</strong></td></tr>
                        <tr><th>Peringkat Populasi</th><td><span class="badge badge-neutral">Rank #{{ $eval['rank'] }}</span></td></tr>
                        <tr><th>Indeks Kesehatan</th><td><strong style="color:{{ $eval['status']['color'] }};font-size:14px">{{ $eval['health_score'] }}%</strong></td></tr>
                        <tr><th>Status Aset</th><td><span class="badge" style="{{ $eval['status']['badge_style'] }}">{{ $eval['status']['label'] }}</span></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

