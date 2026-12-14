@extends('layouts.app')

@section('content')
@php
    $u = auth()->user();
    $firstName = explode(' ', trim($u->name ?? 'Admin'))[0];
    $canAssetView = $u && $u->canAccess('assets.view');
    $canAssetManage = $u && $u->canAccess('assets.manage');
    $canPrevJadwal = $u && $u->canAccess('preventive.jadwal');
    $canPrevCheck = $u && $u->canAccess('preventive.checklist');
    $canKerusakanView = $u && $u->canAccess('kerusakan.view');
    $canValKoor = $u && $u->canAccess('validasi.ketua');
    $canQrScan = $u && $u->canAccess('qr.scan');
    $canPenilaianView = $u && $u->canAccess('penilaian.view');
    $card1Href = $canAssetView ? route('assets.index') : ($canPenilaianView ? route('penilaian.index') : '#');
    $card2Href = $canPrevJadwal ? route('preventive.page', ['page' => 'jadwal']) : ($canPrevCheck ? route('preventive.page', ['page' => 'checklist']) : '#');
    $card3Href = $canKerusakanView ? route('kerusakan.index') : '#';
    $card4Href = $canValKoor ? route('validation.page', ['page' => 'validasi-ketua']) : ($canPrevJadwal ? route('preventive.page', ['page' => 'jadwal']) : '#');
@endphp

<div class="dash-ref-container">
    {{-- 1. HEADER RINGKAS & MINIMALIS --}}
    <div class="dash-ref-header">
        <h1>Selamat datang, {{ $firstName }}</h1>
        <div class="dash-ref-actions">
            @if($canAssetManage)
                <a href="{{ route('assets.create') }}" class="btn btn-primary btn-sm">
                    <x-icon name="plus" :size="15" /> Tambah Aset
                </a>
            @endif
            @if($canQrScan)
                <a href="{{ route('validation.page', ['page' => 'pemindaian-qr']) }}" class="btn btn-outline btn-sm">
                    <x-icon name="scan" :size="15" /> Scan QR
                </a>
            @endif
        </div>
    </div>

    {{-- 2. 4 KARTU METRIK UTAMA --}}
    <div class="dash-ref-kpis">
        {{-- KARTU 1: TOTAL ASET (DARK ACCENT) --}}
        <a href="{{ $card1Href }}" class="ref-kpi-card dark" title="Buka Data Aset">
            <div class="ref-kpi-top">
                <span class="ref-kpi-ico-box dark"><x-icon name="monitor" :size="18" /></span>
                <span class="ref-kpi-dots">•••</span>
            </div>
            <div class="ref-kpi-mid">
                <div class="ref-kpi-label">Total Aset</div>
                <div class="ref-kpi-val">{{ $assetCount }}</div>
            </div>
            @php
                $primaVerified = (int) ($assetSummary['prima'] ?? 0);
                $belumDicek = (int) ($assetSummary['belum_diperiksa'] ?? 0);
                $perluPantauan = (int) ($assetSummary['perlu_pantauan'] ?? 0);
                $kritisTotal = max((int) ($rejuvenateCount ?? 0), (int) ($wpSummary['kritis'] ?? 0));
            @endphp
            <div class="ref-kpi-bot">
                <span class="ref-pill-trend">● {{ $activeCount }} Aktif</span>
                @if($primaVerified > 0)
                    <span class="ref-kpi-sub">·</span>
                    <span class="ref-kpi-sub">{{ $primaVerified }} Prima</span>
                @endif
                @if($belumDicek > 0)
                    <span class="ref-kpi-sub">·</span>
                    <span class="ref-kpi-sub">{{ $belumDicek }} Belum Dicek</span>
                @elseif($primaVerified === 0 && $assetCount > 0 && $perluPantauan === 0)
                    <span class="ref-kpi-sub">·</span>
                    <span class="ref-kpi-sub">0 Prima</span>
                @endif
                @if($perluPantauan > 0)
                    <span class="ref-kpi-sub" style="color:#fbbf24">· {{ $perluPantauan }} Pantauan</span>
                @endif
                @if($kritisTotal > 0)
                    <span class="ref-kpi-sub" style="color:#f87171">· {{ $kritisTotal }} Peremajaan</span>
                @endif
            </div>
        </a>

        {{-- KARTU 2: JADWAL PREVENTIF --}}
        <a href="{{ $card2Href }}" class="ref-kpi-card" title="Buka Jadwal Preventif">
            <div class="ref-kpi-top">
                <span class="ref-kpi-ico-box teal"><x-icon name="calendar-check" :size="18" /></span>
                <span class="ref-kpi-dots">•••</span>
            </div>
            <div class="ref-kpi-mid">
                <div class="ref-kpi-label">Jadwal Preventif</div>
                <div class="ref-kpi-val">{{ $totalSchedules }}</div>
            </div>
            <div class="ref-kpi-bot">
                <span class="ref-pill-trend">● {{ $completedCount }} Selesai</span>
                <span class="ref-kpi-sub">·</span>
                <span class="ref-kpi-sub">{{ $complianceRate }}% Patuh</span>
            </div>
        </a>

        {{-- KARTU 3: TROUBLE ASET --}}
        <a href="{{ $card3Href }}" class="ref-kpi-card" title="Buka Data Kerusakan Aset">
            <div class="ref-kpi-top">
                <span class="ref-kpi-ico-box rose"><x-icon name="alert-triangle" :size="18" /></span>
                <span class="ref-kpi-dots">•••</span>
            </div>
            <div class="ref-kpi-mid">
                <div class="ref-kpi-label">Trouble Aset</div>
                <div class="ref-kpi-val" style="{{ $activeTroublesCount > 0 ? 'color:#dc2626' : '' }}">{{ $activeTroublesCount }}</div>
            </div>
            <div class="ref-kpi-bot">
                @if($troubleDelayedCount > 0)
                    <span class="ref-pill-trend bad">● {{ $troubleDelayedCount }} Akibat Delay</span>
                @else
                    <span class="ref-pill-trend">● 0 Delay</span>
                @endif
                <span class="ref-kpi-sub">·</span>
                <span class="ref-kpi-sub">{{ $totalTroublesCount }} Total</span>
            </div>
        </a>

        {{-- KARTU 4: SLA PENYELESAIAN --}}
        <a href="{{ $card4Href }}" class="ref-kpi-card" title="Buka Validasi & SLA">
            <div class="ref-kpi-top">
                <span class="ref-kpi-ico-box amber"><x-icon name="shield-check" :size="18" /></span>
                <span class="ref-kpi-dots">•••</span>
            </div>
            <div class="ref-kpi-mid">
                <div class="ref-kpi-label">SLA Penyelesaian</div>
                <div class="ref-kpi-val">{{ preg_replace('/,0$/', '', $slaMetrics['sla_rate_formatted'] ?? '0') }}%</div>
            </div>
            <div class="ref-kpi-bot">
                @if($pendingValidationCount > 0)
                    <span class="ref-pill-trend warn">● {{ $pendingValidationCount }} Validasi</span>
                @else
                    <span class="ref-pill-trend">● Valid</span>
                @endif
                <span class="ref-kpi-sub">·</span>
                <span class="ref-kpi-sub">{{ $overdueCount }} Terlambat</span>
            </div>
        </a>
    </div>

    {{-- 3. BARIS TENGAH: BEBAN JADWAL & STATUS SIKLUS --}}
    <div class="dash-ref-mid">
        {{-- BEBAN JADWAL --}}
        <div class="dash-ref-panel">
            <div class="dash-ref-phead">
                <div class="dash-ref-ptitle">
                    <span class="tico"><x-icon name="layers" :size="16" /></span>
                    Beban Jadwal {{ $year }}
                </div>
                <div class="dash-ref-phead-ctrls">
                    <div class="chart-legend" style="margin-right:8px">
                        <span><i style="background:#6366f1"></i>Rencana</span>
                        <span><i style="background:#0d9488"></i>Selesai</span>
                    </div>
                    <span class="dash-ref-badge-year">{{ $year }}</span>
                </div>
            </div>
            <div class="dash-ref-pbody">
                <div class="bars" style="height:175px">
                    @foreach($months as $m)
                        <div class="bar-col {{ $m['now'] ? 'now' : '' }}" title="{{ $m['label'] }}: {{ $m['plan'] }} rencana, {{ $m['done'] }} selesai">
                            <div class="bar-track">
                                <div class="bar plan" style="height: {{ $m['plan'] ? max(6, $m['plan'] / $barMax * 100) : 0 }}%"></div>
                                <div class="bar done" style="height: {{ $m['done'] ? max(6, $m['done'] / $barMax * 100) : 0 }}%"></div>
                            </div>
                            <span class="bar-lbl">{{ $m['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- STATUS SIKLUS (DONUT DI KIRI, LEGENDA DI KANAN) --}}
        <div class="dash-ref-panel">
            <div class="dash-ref-phead">
                <div class="dash-ref-ptitle">
                    <span class="tico"><x-icon name="activity" :size="16" /></span>
                    Status Siklus
                </div>
                <span class="dash-ref-badge-year">{{ $year }}</span>
            </div>
            <div class="dash-ref-pbody">
                <div class="dash-ref-donut-row">
                    <div class="donut" style="--g: {{ $donutGradient }}; width: 135px; height: 135px; flex-shrink: 0">
                        <div class="donut-center">
                            <strong style="font-size:26px">{{ $totalSchedules }}</strong>
                            <span style="font-size:11px">Total</span>
                        </div>
                    </div>
                    <div class="dash-ref-donut-side">
                        @foreach($groups as $g)
                            <div class="dash-ref-donut-item">
                                <span class="dash-ref-donut-lbl">
                                    <i class="dash-ref-donut-dot" style="background:{{ $g['color'] }}"></i>
                                    {{ $g['label'] }}
                                </span>
                                <span class="dash-ref-donut-val">{{ $g['count'] }} <small style="font-weight:500;color:#94a3b8">({{ $g['percent'] }}%)</small></span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. BARIS BAWAH: 3 PANEL INFORMASI --}}
    <div class="dash-ref-bot">
        {{-- JADWAL TERDEKAT --}}
        <div class="dash-ref-panel">
            <div class="dash-ref-phead">
                <div class="dash-ref-ptitle"><span class="tico"><x-icon name="calendar-check" :size="15" /></span>Jadwal Terdekat</div>
                @if($canPrevJadwal)
                    <a class="btn btn-sm btn-outline" href="{{ route('preventive.page', ['page' => 'jadwal']) }}">Semua <x-icon name="arrow-right" :size="12" /></a>
                @endif
            </div>
            <div class="ref-table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Perangkat</th>
                            <th>PIC</th>
                            <th>Rencana</th>
                            <th>Status</th>
                            <th class="t-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($upcomingSchedules->take(4) as $s)
                        <tr>
                            <td>
                                <div class="cell">
                                    <span class="cell-icon"><x-icon name="monitor" :size="16" /></span>
                                    <div class="cell-text">
                                        <strong style="font-size:12.5px">{{ $s->dataPc->nama_pc ?? '-' }}</strong>
                                        <small class="mono" style="font-size:10.5px">{{ $s->dataPc->kode_inventaris ?? '-' }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="cell">
                                    <x-avatar :name="$s->dataPc?->karyawan?->nama_karyawan ?? 'N A'" :size="24" />
                                    <span style="font-size:12px;font-weight:600">{{ $s->dataPc?->karyawan?->nama_karyawan ?? 'PIC' }}</span>
                                </div>
                            </td>
                            <td class="nowrap"><strong style="font-size:11.5px">{{ $s->tanggal_rencana->translatedFormat('d M') }}</strong></td>
                            <td><span class="badge {{ \App\Models\JadwalPreventif::badgeClass($s->status_jadwal) }}" style="font-size:10.5px;padding:2px 7px">{{ \App\Models\JadwalPreventif::labelStatus($s->status_jadwal) }}</span></td>
                            <td class="t-right">
                                @if($canPrevCheck)
                                    <a class="icon-btn" href="{{ route('preventive.checklist.edit', $s) }}" title="Buka checksheet"><x-icon name="clipboard-check" :size="14" /></a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty" style="padding:18px 0;font-size:12px">Belum ada jadwal</div>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TROUBLE ASET --}}
        <div class="dash-ref-panel">
            <div class="dash-ref-phead">
                <div class="dash-ref-ptitle">
                    <span class="tico" style="background:#fee2e2;color:#ef4444"><x-icon name="alert-triangle" :size="15" /></span>
                    Trouble Aset
                </div>
                @if($canKerusakanView)
                    <a class="btn btn-sm btn-outline" href="{{ route('kerusakan.index') }}">Semua <x-icon name="arrow-right" :size="12" /></a>
                @endif
            </div>
            <div class="ref-trouble-list">
                @forelse($recentTroubles->take(4) as $tr)
                    <a href="{{ $canKerusakanView ? route('kerusakan.show', $tr) : '#' }}" class="ref-trouble-row">
                        <div class="ref-trouble-left">
                            <span class="cell-icon" style="width:28px;height:28px"><x-icon name="monitor" :size="15" /></span>
                            <div class="ref-trouble-meta">
                                <strong>{{ \Illuminate\Support\Str::limit($tr->judul_kerusakan, 26) }}</strong>
                                <small>{{ $tr->dataPc->kode_inventaris ?? '-' }} · {{ $tr->pelapor->nama_karyawan ?? 'PIC' }}</small>
                            </div>
                        </div>
                        <div style="text-align:right">
                            <span class="badge {{ $tr->status_badge_class }}" style="font-size:10.5px;padding:2px 7px">{{ $tr->status_label }}</span>
                            @if($tr->akibat_keterlambatan_preventif)
                                <small style="display:block;color:#ef4444;font-size:10px;font-weight:600;margin-top:2px">Delay</small>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="empty" style="padding:22px 0;font-size:12px">
                        <x-icon name="check-circle" :size="20" style="color:var(--ok)" />
                        <strong style="margin-top:4px">Tidak ada trouble aktif</strong>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- ASET PER DEPARTEMEN --}}
        <div class="dash-ref-panel">
            <div class="dash-ref-phead">
                <div class="dash-ref-ptitle"><span class="tico"><x-icon name="building" :size="15" /></span>Departemen</div>
                <span class="dash-ref-badge-year">Top 5</span>
            </div>
            <div class="dash-ref-pbody" style="padding:16px 20px">
                <div class="hbar-list" style="gap:10px">
                    @forelse($departments as $d)
                        <div>
                            <div class="hbar-top" style="font-size:12px;margin-bottom:3px">
                                <span>{{ $d->departemen }}</span>
                                <b>{{ $d->total }} unit</b>
                            </div>
                            <div class="hbar-track" style="height:7px">
                                <div class="hbar-fill" style="width: {{ $d->total / $deptMax * 100 }}%"></div>
                            </div>
                        </div>
                    @empty
                        <div class="empty" style="padding:16px 0;font-size:12px">Belum ada data</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
