@extends('layouts.app')

@section('content')
<x-page-header
    :title="'Tiket Trouble: ' . $kerusakan->nomor_laporan"
    :subtitle="$kerusakan->judul_kerusakan"
    :crumbs="[['Operasional', route('kerusakan.index')], ['Data Kerusakan', route('kerusakan.index')], $kerusakan->nomor_laporan]">
    <x-slot:actions>
        <a class="btn btn-outline" href="{{ route('kerusakan.index') }}"><x-icon name="arrow-left" :size="15" />Daftar Kerusakan</a>
        @if(auth()->user()?->canAccess('kerusakan.manage'))
            <a class="btn btn-outline" href="{{ route('kerusakan.edit', $kerusakan) }}"><x-icon name="edit" :size="15" />Edit Info Lapor</a>
            @if($kerusakan->isActive())
                <a class="btn btn-outline" href="{{ route('kerusakan.tindakan', $kerusakan) }}">
                    <x-icon name="tool" :size="15" />{{ $kerusakan->status_kerusakan === 'dilaporkan' ? 'Tangani Trouble' : 'Update Progres' }}
                </a>
                @if($kerusakan->isReadyToComplete())
                    <form method="post" action="{{ route('kerusakan.selesai', $kerusakan) }}" style="display:inline">
                        @csrf
                        <button type="submit" class="btn btn-success" onclick="return simaitConfirmForm(event, 'Tandai tiket {{ $kerusakan->nomor_laporan }} sebagai Selesai Diperbaiki sekarang?', 'Selesaikan Perbaikan', 'Ya, Selesaikan', 'success')">
                            <x-icon name="check-circle" :size="15" />Selesaikan Perbaikan
                        </button>
                    </form>
                @else
                    <a class="btn btn-success" href="{{ route('kerusakan.tindakan', [$kerusakan, 'aksi' => 'selesai']) }}">
                        <x-icon name="check-circle" :size="15" />Selesaikan Perbaikan
                    </a>
                @endif
            @else
                <a class="btn btn-outline" href="{{ route('kerusakan.tindakan', $kerusakan) }}">
                    <x-icon name="tool" :size="15" />Ubah Tindakan Teknisi
                </a>
            @endif
        @endif
    </x-slot:actions>
</x-page-header>

<div class="detail-grid">
    <div class="stack">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">
                    <span class="tico" style="background:var(--info-soft);color:var(--info)"><x-icon name="alert-circle" :size="16" /></span>
                    <div>
                        <div>Rincian Laporan Trouble</div>
                        <div class="panel-desc">Gejala gangguan dan kronologi yang dialami pengguna</div>
                    </div>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <span class="badge {{ $kerusakan->urgensi_badge_class }}">Urgensi: {{ $kerusakan->urgensi_label }}</span>
                    <span class="badge {{ $kerusakan->status_badge_class }}">{{ $kerusakan->status_label }}</span>
                </div>
            </div>
            <div class="panel-body">
                <table class="kv">
                    <tbody>
                        <tr><th>Nomor Tiket</th><td><span class="trouble-ticket-code">{{ $kerusakan->nomor_laporan }}</span></td></tr>
                        <tr><th>Tanggal Lapor</th><td>{{ $kerusakan->tanggal_lapor ? $kerusakan->tanggal_lapor->translatedFormat('d F Y, H:i') : '-' }}</td></tr>
                        <tr><th>Kategori Masalah</th><td><span class="badge badge-neutral">{{ $kerusakan->kategori_label }}</span></td></tr>
                        <tr><th>Judul Kendala</th><td><strong>{{ $kerusakan->judul_kerusakan }}</strong></td></tr>
                        <tr><th>Deskripsi Gejala</th><td><div class="trouble-kronologi">{{ trim((string) $kerusakan->deskripsi_kerusakan) }}</div></td></tr>

                        @if($kerusakan->foto_kerusakan)
                            <tr>
                                <th>Foto Lampiran</th>
                                <td>
                                    <a href="{{ asset('storage/' . $kerusakan->foto_kerusakan) }}" target="_blank" class="trouble-photo-card">
                                        <img src="{{ asset('storage/' . $kerusakan->foto_kerusakan) }}" alt="Foto Kerusakan">
                                        <div>
                                            <strong style="display:block;font-size:13px;color:var(--ink)">Lampiran Bukti Kerusakan</strong>
                                            <small style="display:block;font-size:11.5px;color:var(--brand-600);margin-top:2px;font-weight:600">Klik untuk melihat ukuran penuh &rarr;</small>
                                        </div>
                                    </a>
                                </td>
                            </tr>
                        @endif

                        @if($kerusakan->akibat_keterlambatan_preventif)
                            <tr>
                                <th>Korelasi Preventif</th>
                                <td>
                                    <div style="background:#fff1f2;border:1px solid #fecdd3;border-radius:10px;padding:10px 14px;color:#9f1239">
                                        <strong style="display:flex;align-items:center;gap:6px">
                                            <x-icon name="clock" :size="15" /> Kerusakan Terkait Keterlambatan Preventif
                                        </strong>
                                        <div style="font-size:12px;margin-top:3px;line-height:1.45">
                                            Insiden ini dicatat terjadi akibat keterlambatan atau ketiadaan pemeliharaan preventif berkala pada perangkat bersangkutan.
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">
                    <span class="tico"><x-icon name="tool" :size="16" /></span>
                    <div>
                        <div>Tindakan &amp; Diagnosa Teknisi</div>
                        <div class="panel-desc">Hasil pemeriksaan, tindakan perbaikan, serta evaluasi tindak lanjut</div>
                    </div>
                </div>
            </div>
            <div class="panel-body">
                <table class="kv">
                    <tbody>
                        <tr>
                            <th>Teknisi IT</th>
                            <td>
                                @if($kerusakan->teknisi)
                                    <strong>{{ $kerusakan->teknisi->nama_lengkap }}</strong> <span class="muted">({{ $kerusakan->teknisi->peranLabel() }})</span>
                                @else
                                    <span class="muted">Belum ada teknisi ditugaskan</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Akar Penyebab</th>
                            <td>{{ $kerusakan->penyebab_kerusakan ?: 'Belum diisi / masih dalam proses investigasi' }}</td>
                        </tr>
                        <tr>
                            <th>Tindakan Perbaikan</th>
                            <td>{{ $kerusakan->tindakan_perbaikan ?: 'Belum ada tindakan perbaikan yang dicatat' }}</td>
                        </tr>
                        <tr>
                            <th>Biaya Perbaikan</th>
                            <td><strong style="color:var(--ok);font-size:14px">{{ $kerusakan->formatted_biaya }}</strong></td>
                        </tr>
                        <tr>
                            <th>Tanggal Penyelesaian</th>
                            <td>
                                @if($kerusakan->status_kerusakan === 'selesai')
                                    <strong>{{ $kerusakan->tanggal_selesai ? $kerusakan->tanggal_selesai->translatedFormat('d F Y') : '-' }}</strong>
                                @elseif($kerusakan->status_kerusakan === 'dibatalkan')
                                    <span class="badge badge-neutral">Dibatalkan</span>
                                @else
                                    <span class="muted">Belum selesai ({{ $kerusakan->status_label }})</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Durasi Penanganan</th>
                            <td><strong>{{ $kerusakan->durasi_label }}</strong></td>
                        </tr>
                        <tr>
                            <th>Rekomendasi Lanjutan</th>
                            <td>
                                @php
                                    $rekClass = match(true) {
                                        $kerusakan->status_kerusakan !== 'selesai' && !$kerusakan->isReadyToComplete() => 'badge-neutral',
                                        $kerusakan->rekomendasi === 'perlu_peremajaan' => 'badge-warning',
                                        $kerusakan->rekomendasi === 'afkir' => 'badge-danger',
                                        $kerusakan->rekomendasi === 'jadwalkan_preventif' => 'badge-info',
                                        default => 'badge-success'
                                    };
                                @endphp
                                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                                    <span class="badge {{ $rekClass }}">{{ $kerusakan->rekomendasi_label }}</span>
                                    @if($kerusakan->rekomendasi === 'jadwalkan_preventif')
                                        <a href="{{ route('preventive.page', ['page' => 'jadwal']) }}" class="btn btn-sm btn-outline">
                                            <x-icon name="calendar-check" :size="13" />Buka Jadwal Preventif
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="stack">
        {{-- Card Info Perangkat PC Terkait --}}
        <div class="panel">
            <div class="panel-head">
                <div class="panel-title"><span class="tico"><x-icon name="monitor" :size="16" /></span>Perangkat Komputer</div>
            </div>
            <div class="panel-body">
                @if($kerusakan->dataPc)
                    <div style="font-size:15px;font-weight:750;color:var(--navy);margin-bottom:4px">{{ $kerusakan->dataPc->nama_pc }}</div>
                    <div style="margin-bottom:14px"><span class="code-pill">{{ $kerusakan->dataPc->kode_inventaris }}</span></div>

                    <div class="trouble-info-kv" style="margin-bottom:16px">
                        <div class="trouble-info-kv-row">
                            <span>Merek / Model</span>
                            <strong>{{ trim(($kerusakan->dataPc->merek ?? '') . ' ' . ($kerusakan->dataPc->model ?? '')) ?: '-' }}</strong>
                        </div>
                        <div class="trouble-info-kv-row">
                            <span>Departemen</span>
                            <strong>{{ $kerusakan->dataPc->departemen ?: '-' }}</strong>
                        </div>
                        <div class="trouble-info-kv-row">
                            <span>Lokasi</span>
                            <strong>{{ $kerusakan->dataPc->lokasi_perangkat ?: '-' }}</strong>
                        </div>
                    </div>

                    <a href="{{ route('assets.show', $kerusakan->dataPc) }}" class="btn btn-sm btn-outline" style="width:100%">
                        <x-icon name="eye" :size="14" />Lihat Profil Lengkap PC
                    </a>
                @else
                    <span class="muted">Data PC tidak ditemukan</span>
                @endif
            </div>
        </div>

        {{-- Card Pelapor --}}
        <div class="panel">
            <div class="panel-head">
                <div class="panel-title"><span class="tico" style="background:var(--warn-soft);color:#d97706"><x-icon name="user" :size="16" /></span>Informasi Pelapor</div>
            </div>
            <div class="panel-body">
                @if($kerusakan->pelapor)
                    <div style="font-size:14.5px;font-weight:750;color:var(--navy);margin-bottom:4px">{{ $kerusakan->pelapor->nama_karyawan }}</div>
                    <div style="margin-bottom:14px"><span class="code-pill">NIK: {{ $kerusakan->pelapor->nomor_induk_karyawan }}</span></div>

                    <div class="trouble-info-kv" style="margin-bottom:16px">
                        <div class="trouble-info-kv-row">
                            <span>Departemen</span>
                            <strong>{{ $kerusakan->pelapor->departemen ?: '-' }}</strong>
                        </div>
                        <div class="trouble-info-kv-row">
                            <span>Jabatan</span>
                            <strong>{{ $kerusakan->pelapor->jabatan ?: '-' }}</strong>
                        </div>
                        @if($kerusakan->pelapor->nomor_telepon)
                            <div class="trouble-info-kv-row">
                                <span>Kontak</span>
                                <strong>{{ $kerusakan->pelapor->nomor_telepon }}</strong>
                            </div>
                        @endif
                    </div>

                    <a href="{{ route('karyawan.show', $kerusakan->pelapor) }}" class="btn btn-sm btn-outline" style="width:100%">
                        <x-icon name="user" :size="14" />Lihat Profil Pelapor
                    </a>
                @else
                    <span class="muted">Pelapor umum / tidak tercatat</span>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
