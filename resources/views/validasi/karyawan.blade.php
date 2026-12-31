@extends('layouts.app')

@section('content')
<x-page-header title="Validasi Karyawan" :crumbs="['Validasi Preventif', 'Validasi Karyawan']" />

<div class="panel">
    <div class="panel-toolbar">
        <form class="filters" method="get" action="{{ route('validation.page', ['page' => 'validasi-karyawan']) }}">
            <div class="field-inline"><x-icon name="search" :size="16" /><input type="text" name="q" value="{{ request('q') }}" placeholder="Cari no. dokumen, kode PC, karyawan, teknisi…"></div>
            <select name="status_validasi">
                <option value="">Semua status validasi</option>
                @foreach(['menunggu' => 'Menunggu Konfirmasi', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak / Revisi'] as $k => $v)
                    <option value="{{ $k }}" {{ request('status_validasi') === $k ? 'selected' : '' }}>{{ $v }}</option>
                @endforeach
            </select>
            <button class="btn" type="submit"><x-icon name="filter" :size="15" />Terapkan</button>
            <a class="btn btn-outline" href="{{ route('validation.page', ['page' => 'validasi-karyawan']) }}">Reset</a>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Dokumen &amp; Perangkat</th>
                    <th>Karyawan (PIC)</th>
                    <th>Teknisi &amp; Tanggal</th>
                    <th>Kondisi Akhir</th>
                    <th>Status Validasi</th>
                    <th class="t-right" style="min-width:340px">Form Validasi Karyawan</th>
                </tr>
            </thead>
            <tbody>
            @forelse($validations as $v)
                @php
                    $b = match($v->status_validasi) {
                        'disetujui' => 'badge-success',
                        'ditolak' => 'badge-danger',
                        default => 'badge-warning',
                    };
                    $kondisiServis = $v->formulir?->kondisi_setelah_preventif === 'berfungsi_normal';
                @endphp
                <tr>
                    <td>
                        <div class="cell-text">
                            <strong style="color:var(--text);font-size:13.5px">{{ $v->formulir?->dataPc?->nama_pc ?? '-' }}</strong>
                            <span class="mono" style="font-weight:700;color:var(--brand-700);font-size:12px">{{ $v->formulir?->dataPc?->kode_inventaris ?? '-' }}</span>
                            <small class="mono" style="color:#64748b">{{ $v->formulir->nomor_dokumen ?? '-' }}</small>
                        </div>
                    </td>
                    <td>
                        <div class="cell">
                            <x-avatar :name="$v->nama_validator" :size="32" />
                            <div class="cell-text">
                                <strong style="font-weight:600">{{ $v->nama_validator }}</strong>
                                <small>{{ $v->nomor_induk_validator ?: '-' }} &middot; {{ $v->formulir->departemen ?? ($v->formulir?->dataPc?->departemen ?? '-') }}</small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="cell-text">
                            <strong>{{ $v->formulir?->teknisi?->nama_lengkap ?? 'Teknisi IT' }}</strong>
                            <small style="color:#64748b">{{ $v->formulir?->tanggal_preventif?->translatedFormat('d M Y') ?? '-' }}</small>
                        </div>
                    </td>
                    <td>
                        <span class="badge {{ $kondisiServis ? 'badge-success' : 'badge-danger' }}">
                            {{ $kondisiServis ? 'Berfungsi normal' : 'Ada masalah' }}
                        </span>
                        @if($v->formulir?->kesimpulan)
                            <div class="muted" style="font-size:11.5px;margin-top:4px;max-width:180px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="{{ $v->formulir->kesimpulan }}">
                                {{ $v->formulir->kesimpulan }}
                            </div>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $b }}">{{ ucfirst(str_replace('_', ' ', $v->status_validasi)) }}</span>
                        @if($v->divalidasi_pada)
                            <div class="muted" style="font-size:11px;margin-top:4px">{{ $v->divalidasi_pada->format('d/m/Y H:i') }}</div>
                        @endif
                    </td>
                    <td>
                        @if($v->status_validasi !== 'disetujui')
                            <form method="post" action="{{ route('validasi.karyawan.proses', $v) }}" style="background:#f8fafc;padding:12px 14px;border-radius:10px;border:1px solid #e2e8f0">
                                @csrf
                                <input type="hidden" name="token_qr" value="{{ $v->token_qr }}">
                                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#475569;margin-bottom:6px;letter-spacing:0.5px">
                                    Formulir Tanda Terima Karyawan
                                </div>
                                <div class="form-grid" style="gap:6px;margin-bottom:6px">
                                    <div>
                                        <div style="font-size:11px;color:#64748b;margin-bottom:2px">Nama Karyawan (PIC)</div>
                                        <input type="text" name="nama_validator" value="{{ $v->nama_validator }}" readonly tabindex="-1" style="height:34px;font-size:12px;background:#f1f5f9;cursor:not-allowed;color:#475569;border:1px solid #cbd5e1;pointer-events:none">
                                    </div>
                                    <div>
                                        <div style="font-size:11px;color:#64748b;margin-bottom:2px">NIK</div>
                                        <input type="text" name="nomor_induk_validator" value="{{ $v->nomor_induk_validator }}" readonly tabindex="-1" style="height:34px;font-size:12px;background:#f1f5f9;cursor:not-allowed;color:#475569;border:1px solid #cbd5e1;pointer-events:none">
                                    </div>
                                </div>
                                <input type="text" name="catatan" value="{{ $v->catatan }}" placeholder="Catatan (contoh: Unit diterima baik &amp; normal)" style="height:34px;font-size:12px;margin-bottom:8px;background:#fff">
                                <div class="row-actions" style="justify-content:flex-start;gap:6px">
                                    <button class="btn btn-sm btn-success" type="submit" name="status_validasi" value="disetujui">
                                        <x-icon name="check-circle" :size="14" />
                                        <span>Setujui (Unit Normal)</span>
                                    </button>
                                    <button class="btn btn-sm btn-danger" type="submit" name="status_validasi" value="ditolak">
                                        <x-icon name="x" :size="14" />
                                        <span>Tolak</span>
                                    </button>
                                    @if($v->formulir)
                                        <a class="btn btn-sm btn-outline" href="{{ route('preventive.formulir.cetak', $v->formulir) }}" target="_blank" title="Lihat draf lembar checksheet">
                                            <x-icon name="file-text" :size="13" />
                                            <span>Lihat Checksheet</span>
                                        </a>
                                    @endif
                                </div>
                            </form>
                        @else
                            <div style="display:flex;flex-direction:column;align-items:flex-end;gap:6px">
                                <div style="display:inline-flex;align-items:center;gap:6px">
                                    <span class="badge badge-success"><x-icon name="check" :size="12" /> Telah Disetujui Karyawan</span>
                                </div>
                                <div style="font-size:11.5px;color:#64748b;text-align:right">
                                    Oleh <strong>{{ $v->nama_validator }}</strong> ({{ $v->divalidasi_pada ? $v->divalidasi_pada->translatedFormat('d M Y') : '' }})
                                </div>
                                @if($v->formulir)
                                    <a class="btn btn-sm btn-navy" href="{{ route('preventive.formulir.cetak', $v->formulir) }}" target="_blank" style="border-radius:8px;padding:6px 12px;font-size:12px;margin-top:2px">
                                        <x-icon name="printer" :size="14" />
                                        <span>Cetak Checksheet (Ada QR)</span>
                                    </a>
                                @endif
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <div class="empty">
                            <div class="empty-ico"><x-icon name="file-text" :size="26" /></div>
                            <strong>Belum ada antrean validasi karyawan</strong>
                            Daftar ini akan muncul secara otomatis setelah teknisi menyelesaikan pengisian formulir checksheet preventif.
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="panel-foot">{{ $validations->links() }}</div>
</div>
@endsection
