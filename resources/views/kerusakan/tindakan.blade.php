@extends('layouts.app')

@section('content')
<x-page-header
    :title="'Penanganan Trouble ' . $kerusakan->nomor_laporan"
    subtitle="Dokumentasikan diagnosa akar masalah, tindakan perbaikan, biaya komponen, dan penyelesaian gangguan PC."
    :crumbs="[['Operasional', route('kerusakan.index')], ['Data Kerusakan', route('kerusakan.index')], [$kerusakan->nomor_laporan, route('kerusakan.show', $kerusakan)], 'Penanganan']">
    <x-slot:actions>
        <a class="btn btn-outline" href="{{ route('kerusakan.index') }}"><x-icon name="arrow-left" :size="15" />Kembali ke Daftar</a>
        <a class="btn btn-outline" href="{{ route('kerusakan.show', $kerusakan) }}"><x-icon name="eye" :size="15" />Detail Tiket</a>
    </x-slot:actions>
</x-page-header>

{{-- Strip Ringkasan Status Tiket --}}
<div class="trouble-meta-strip">
    <div class="trouble-meta-left">
        <span class="trouble-ticket-code">{{ $kerusakan->nomor_laporan }}</span>
        <span class="badge {{ $kerusakan->status_badge_class }}">{{ $kerusakan->status_label }}</span>
        <span class="badge {{ $kerusakan->urgensi_badge_class }}">Urgensi: {{ $kerusakan->urgensi_label }}</span>
        <span class="badge badge-neutral plain">Kategori: {{ $kerusakan->kategori_label }}</span>
    </div>
    <div class="trouble-meta-right" style="font-size:12.5px;color:var(--muted)">
        <span><strong style="color:var(--ink)">Lapor:</strong> {{ $kerusakan->tanggal_lapor ? $kerusakan->tanggal_lapor->translatedFormat('d M Y, H:i') : '-' }}</span>
        <span>&middot;</span>
        <span><strong style="color:var(--ink)">Durasi:</strong> {{ $kerusakan->durasi_label }}</span>
    </div>
</div>

{{-- 1. LAPORAN MASALAH DARI PENGGUNA --}}
<div class="panel">
    <div class="panel-head">
        <div class="panel-title">
            <span class="tico" style="background:var(--info-soft);color:var(--info)"><x-icon name="alert-circle" :size="16" /></span>
            <div>
                <div>Laporan Masalah dari Pengguna</div>
                <div class="panel-desc">Keluhan awal, gejala kendala, dan identitas perangkat terdampak</div>
            </div>
        </div>
        <a href="{{ route('kerusakan.edit', $kerusakan) }}" class="btn btn-sm btn-outline" title="Ubah informasi laporan awal">
            <x-icon name="edit" :size="13" />Edit Info Lapor
        </a>
    </div>

    <div class="panel-body">
        <div class="trouble-split">
            {{-- Kolom Kiri: Keluhan, Kronologi, Lampiran --}}
            <div style="display:flex;flex-direction:column;gap:16px">
                <div>
                    <div class="trouble-label-cap">Keluhan / Judul Masalah</div>
                    <div style="font-size:17px;font-weight:750;color:var(--navy);line-height:1.35">{{ $kerusakan->judul_kerusakan }}</div>
                </div>

                <div>
                    <div class="trouble-label-cap">Kronologi &amp; Gejala Kerusakan</div>
                    <div class="trouble-kronologi">{{ trim((string) $kerusakan->deskripsi_kerusakan) }}</div>
                </div>

                @if($kerusakan->foto_kerusakan)
                    <div>
                        <div class="trouble-label-cap">Foto Bukti Kerusakan Terlampir</div>
                        <a href="{{ asset('storage/' . $kerusakan->foto_kerusakan) }}" target="_blank" class="trouble-photo-card">
                            <img src="{{ asset('storage/' . $kerusakan->foto_kerusakan) }}" alt="Foto Kerusakan">
                            <div>
                                <strong style="display:block;font-size:13px;color:var(--ink)">Lampiran Bukti Kerusakan</strong>
                                <small style="display:block;font-size:11.5px;color:var(--brand-600);margin-top:2px;font-weight:600">Klik untuk melihat ukuran penuh &rarr;</small>
                            </div>
                        </a>
                    </div>
                @endif
            </div>

            {{-- Kolom Kanan: Meta Perangkat & Pelapor --}}
            <div style="display:flex;flex-direction:column;gap:14px">
                <div class="trouble-info-card">
                    <div class="trouble-info-head">
                        <span class="cell-icon" style="width:34px;height:34px;border-radius:9px"><x-icon name="monitor" :size="16" /></span>
                        <div style="min-width:0;flex:1">
                            <div class="trouble-label-cap" style="margin-bottom:1px">Perangkat Terkendala</div>
                            @if($kerusakan->dataPc)
                                <a href="{{ route('assets.show', $kerusakan->dataPc) }}" style="font-weight:750;font-size:13.5px;color:var(--navy);text-decoration:none;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                                    {{ $kerusakan->dataPc->nama_pc }}
                                </a>
                            @else
                                <strong style="font-size:13.5px;color:var(--muted)">PC Terhapus</strong>
                            @endif
                        </div>
                    </div>
                    <div class="trouble-info-kv">
                        <div class="trouble-info-kv-row">
                            <span>Kode Inventaris</span>
                            <span class="code-pill">{{ $kerusakan->dataPc?->kode_inventaris ?? '-' }}</span>
                        </div>
                        <div class="trouble-info-kv-row">
                            <span>Merek / Model</span>
                            <strong>{{ $kerusakan->dataPc ? (trim(($kerusakan->dataPc->merek ?? '') . ' ' . ($kerusakan->dataPc->model ?? '')) ?: '-') : '-' }}</strong>
                        </div>
                        <div class="trouble-info-kv-row">
                            <span>Departemen</span>
                            <strong>{{ $kerusakan->dataPc?->departemen ?? ($kerusakan->pelapor?->departemen ?? 'Umum') }}</strong>
                        </div>
                        <div class="trouble-info-kv-row">
                            <span>Lokasi</span>
                            <strong>{{ $kerusakan->dataPc?->lokasi_perangkat ?: '-' }}</strong>
                        </div>
                    </div>
                </div>

                <div class="trouble-info-card">
                    <div class="trouble-info-head">
                        <span class="cell-icon amber" style="width:34px;height:34px;border-radius:9px"><x-icon name="user" :size="16" /></span>
                        <div style="min-width:0;flex:1">
                            <div class="trouble-label-cap" style="margin-bottom:1px">Karyawan Pelapor</div>
                            @if($kerusakan->pelapor)
                                <a href="{{ route('karyawan.show', $kerusakan->pelapor) }}" style="font-weight:750;font-size:13.5px;color:var(--navy);text-decoration:none;display:block">
                                    {{ $kerusakan->pelapor->nama_karyawan }}
                                </a>
                            @else
                                <strong style="font-size:13.5px;color:var(--muted)">Pelapor Umum</strong>
                            @endif
                        </div>
                    </div>
                    <div class="trouble-info-kv">
                        <div class="trouble-info-kv-row">
                            <span>NIK Karyawan</span>
                            <span class="mono" style="font-weight:650">{{ $kerusakan->pelapor?->nomor_induk_karyawan ?? '-' }}</span>
                        </div>
                        <div class="trouble-info-kv-row">
                            <span>Departemen</span>
                            <strong>{{ $kerusakan->pelapor?->departemen ?? '-' }}</strong>
                        </div>
                        @if($kerusakan->pelapor?->nomor_telepon)
                            <div class="trouble-info-kv-row">
                                <span>Kontak</span>
                                <strong>{{ $kerusakan->pelapor->nomor_telepon }}</strong>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@php
    $selectedStatus = old('status_kerusakan');
    if (! $selectedStatus) {
        $selectedStatus = ($preferSelesai ?? false)
            ? 'selesai'
            : ($kerusakan->status_kerusakan === 'dilaporkan' ? 'dalam_perbaikan' : $kerusakan->status_kerusakan);
    }

    $currentUserAkunId = auth()->user()?->akunPenggunaId();
    $selectedTeknisiId = old('teknisi_id', $kerusakan->teknisi_id ?: ($teknisis->contains('akun_pengguna_id', $currentUserAkunId) ? $currentUserAkunId : ''));

    $tglLaporDate = $kerusakan->tanggal_lapor ? $kerusakan->tanggal_lapor->format('Y-m-d') : date('Y-m-d');
    $defaultTglSelesai = old('tanggal_selesai');
    if ($defaultTglSelesai === null) {
        if ($selectedStatus === 'selesai') {
            $defaultTglSelesai = $kerusakan->tanggal_selesai ? $kerusakan->tanggal_selesai->format('Y-m-d') : date('Y-m-d');
        } else {
            $defaultTglSelesai = '';
        }
    }

    $statusCards = [
        'dalam_perbaikan' => ['tone' => 'info', 'icon' => 'tool', 'label' => 'Dalam Perbaikan', 'desc' => 'Sedang dikerjakan teknisi'],
        'menunggu_sparepart' => ['tone' => 'warn', 'icon' => 'clock', 'label' => 'Menunggu Sparepart', 'desc' => 'Menunggu komponen baru'],
        'selesai' => ['tone' => 'ok', 'icon' => 'check-circle', 'label' => 'Selesai Diperbaiki', 'desc' => 'Unit normal & siap pakai'],
        'dibatalkan' => ['tone' => 'bad', 'icon' => 'x-circle', 'label' => 'Dibatalkan', 'desc' => 'Kendala tidak valid / batal'],
    ];
@endphp

{{-- 2. FORM PENANGANAN TEKNISI IT --}}
<form method="post" action="{{ route('kerusakan.simpan-tindakan', $kerusakan) }}" id="formTindakanTrouble">
    @csrf
    @method('PUT')

    <div class="panel">
        <div class="panel-head">
            <div class="panel-title">
                <span class="tico"><x-icon name="tool" :size="16" /></span>
                <div>
                    <div>Lembar Kerja Penanganan Teknisi IT</div>
                    <div class="panel-desc">Pilih status, teknisi penanggung jawab, diagnosa akar penyebab, tindakan perbaikan, dan tindak lanjut</div>
                </div>
            </div>
        </div>

        <div class="panel-body">
            {{-- Status Penanganan Cards --}}
            <div class="field">
                <label>Status Penanganan Tiket <span style="color:#ef4444">*</span></label>
                <div class="status-radio-grid">
                    @foreach($statusCards as $val => $cfg)
                        <label class="status-radio-card" data-tone="{{ $cfg['tone'] }}">
                            <input type="radio" name="status_kerusakan" value="{{ $val }}" {{ $selectedStatus === $val ? 'checked' : '' }} onchange="syncStatusUi(this.value)">
                            <span class="status-radio-ico"><x-icon :name="$cfg['icon']" :size="16" /></span>
                            <span class="status-radio-text">
                                <strong>{{ $cfg['label'] }}</strong>
                                <small>{{ $cfg['desc'] }}</small>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Teknisi & Tanggal Selesai --}}
            <div class="form-grid">
                <div class="field">
                    <label for="teknisiSelect">Teknisi IT Penanggung Jawab <span id="reqTeknisiMark" style="color:#ef4444">*</span></label>
                    <select name="teknisi_id" id="teknisiSelect">
                        <option value="">— Pilih Teknisi IT Penangan —</option>
                        @foreach($teknisis as $tek)
                            <option value="{{ $tek->akun_pengguna_id }}" {{ (string) $selectedTeknisiId === (string) $tek->akun_pengguna_id ? 'selected' : '' }}>
                                {{ $tek->nama_lengkap }} ({{ $tek->peranLabel() }})
                            </option>
                        @endforeach
                    </select>
                    <div class="hint">Teknisi yang menangani pemeriksaan dan perbaikan perangkat ini.</div>
                </div>

                <div class="field">
                    <label for="tanggalSelesaiInput">Tanggal Selesai Diperbaiki</label>
                    <input
                        type="date"
                        name="tanggal_selesai"
                        id="tanggalSelesaiInput"
                        value="{{ $defaultTglSelesai }}"
                        min="{{ $tglLaporDate }}">
                    <div class="hint" id="tanggalSelesaiHint">
                        Otomatis terisi tanggal hari ini saat status &ldquo;Selesai Diperbaiki&rdquo;.
                    </div>
                </div>
            </div>

            {{-- Diagnosa & Tindakan --}}
            <div class="form-grid">
                <div class="field">
                    <label for="penyebabInput">
                        Analisis Akar Penyebab (Diagnosa Teknisi)
                        <span class="req-selesai" style="color:#ef4444">*</span>
                    </label>
                    <textarea
                        name="penyebab_kerusakan"
                        id="penyebabInput"
                        rows="3"
                        placeholder="Contoh: Heatsink tersumbat debu tebal, pasta pendingin kering, atau RAM bermasalah...">{{ old('penyebab_kerusakan', $kerusakan->penyebab_kerusakan) }}</textarea>
                    <div class="hint">Wajib diisi sebelum menandai perbaikan selesai.</div>
                </div>

                <div class="field">
                    <label for="tindakanInput">
                        Tindakan Perbaikan / Solusi yang Dilakukan
                        <span class="req-selesai" style="color:#ef4444">*</span>
                    </label>
                    <textarea
                        name="tindakan_perbaikan"
                        id="tindakanInput"
                        rows="3"
                        placeholder="Contoh: Pembersihan debu, ganti thermal paste, install ulang driver, dan uji stabilitas 30 menit...">{{ old('tindakan_perbaikan', $kerusakan->tindakan_perbaikan) }}</textarea>
                    <div class="hint">Dokumentasikan langkah perbaikan atau penggantian komponen.</div>
                </div>
            </div>

            {{-- Biaya & Rekomendasi --}}
            <div class="form-grid">
                <div class="field">
                    <label for="biayaInput">Biaya Perbaikan / Komponen</label>
                    <div class="currency-input-group">
                        <div class="currency-tag">Rp</div>
                        <input
                            type="number"
                            step="1"
                            min="0"
                            id="biayaInput"
                            name="biaya_perbaikan"
                            value="{{ old('biaya_perbaikan', (int) ($kerusakan->biaya_perbaikan ?? 0)) }}"
                            placeholder="0">
                    </div>
                    <div class="hint">Biaya sparepart atau jasa luar (isi 0 jika perbaikan internal tanpa biaya).</div>
                </div>

                <div class="field">
                    <label for="rekomendasiSelect">Rekomendasi Tindak Lanjut</label>
                    <select name="rekomendasi" id="rekomendasiSelect" onchange="updateRekomendasiHint(this.value)">
                        <option value="lanjut_digunakan" {{ old('rekomendasi', $kerusakan->rekomendasi) === 'lanjut_digunakan' ? 'selected' : '' }}>Lanjut Digunakan Normal</option>
                        <option value="jadwalkan_preventif" {{ old('rekomendasi', $kerusakan->rekomendasi) === 'jadwalkan_preventif' ? 'selected' : '' }}>Jadwalkan Preventif Segera</option>
                        <option value="perlu_peremajaan" {{ old('rekomendasi', $kerusakan->rekomendasi) === 'perlu_peremajaan' ? 'selected' : '' }}>Tandai Butuh Peremajaan</option>
                        <option value="afkir" {{ old('rekomendasi', $kerusakan->rekomendasi) === 'afkir' ? 'selected' : '' }}>Dipensiunkan / Afkir</option>
                    </select>
                    <div class="hint" id="rekomendasiHint">Unit dinyatakan layak beroperasi normal setelah perbaikan selesai.</div>
                </div>
            </div>

            {{-- Korelasi Keterlambatan Preventif --}}
            <div class="corr-toggle-card">
                <label>
                    <input type="checkbox" name="akibat_keterlambatan_preventif" value="1" {{ old('akibat_keterlambatan_preventif', $kerusakan->akibat_keterlambatan_preventif) ? 'checked' : '' }} style="margin-top:2px;accent-color:#e11d48">
                    <div>
                        <strong style="display:block;font-size:13.5px;color:var(--ink)">Kerusakan ini dipicu oleh keterlambatan / ketiadaan pemeliharaan preventif</strong>
                        <span style="display:block;font-size:12px;color:var(--muted);margin-top:3px;line-height:1.45">
                            Centang bila gangguan terjadi karena perawatan rutin terlewat (misal: debu menumpuk, storage penuh, atau pasta termal kering). Data ini menghubungkan modul trouble dengan evaluasi efektivitas preventif.
                        </span>
                    </div>
                </label>
            </div>
        </div>

        {{-- Action Footer --}}
        <div class="form-actions" style="justify-content:space-between;flex-wrap:wrap">
            <a class="btn btn-outline" href="{{ route('kerusakan.index') }}">Batal</a>

            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                @if($kerusakan->status_kerusakan !== 'selesai')
                    <button class="btn btn-navy" type="submit" name="submit_action" value="progres" id="btnSimpanProgres" onclick="return prepareProgresSubmit()">
                        <x-icon name="save" :size="15" />
                        <span id="btnSimpanProgresLabel">Simpan Progres</span>
                    </button>
                    <button class="btn btn-success" type="submit" name="submit_action" value="selesai" id="btnSelesaikanPerbaikan" onclick="return prepareSelesaiSubmit()">
                        <x-icon name="check-circle" :size="15" />
                        <span>Selesaikan Perbaikan</span>
                    </button>
                @else
                    <button class="btn btn-success" type="submit" name="submit_action" value="progres" onclick="return prepareProgresSubmit()">
                        <x-icon name="check-circle" :size="15" />
                        <span>Simpan Perubahan</span>
                    </button>
                @endif
            </div>
        </div>
    </div>
</form>

<script>
const todayDateStr = "{{ date('Y-m-d') }}";

function syncStatusUi(statusVal) {
    const tglInput = document.getElementById('tanggalSelesaiInput');
    const tglHint = document.getElementById('tanggalSelesaiHint');
    const teknisiSelect = document.getElementById('teknisiSelect');
    const reqTeknisiMark = document.getElementById('reqTeknisiMark');
    const reqSelesaiMarks = document.querySelectorAll('.req-selesai');
    const progresBtn = document.getElementById('btnSimpanProgres');
    const progresLabel = document.getElementById('btnSimpanProgresLabel');

    const isSelesai = (statusVal === 'selesai');
    const isDibatalkan = (statusVal === 'dibatalkan');

    if (teknisiSelect) {
        teknisiSelect.required = !isDibatalkan;
    }
    if (reqTeknisiMark) {
        reqTeknisiMark.style.display = isDibatalkan ? 'none' : 'inline';
    }

    reqSelesaiMarks.forEach(el => {
        el.style.display = isSelesai ? 'inline' : 'none';
    });

    if (tglInput) {
        if (isSelesai) {
            tglInput.disabled = false;
            tglInput.style.background = '#ffffff';
            if (!tglInput.value) {
                tglInput.value = todayDateStr;
            }
            if (tglHint) {
                tglHint.textContent = 'Tanggal unit selesai diperbaiki (tidak boleh sebelum tanggal lapor).';
            }
        } else {
            tglInput.value = '';
            tglInput.disabled = true;
            tglInput.style.background = '#f8fafc';
            if (tglHint) {
                tglHint.textContent = isDibatalkan
                    ? 'Tidak berlaku untuk tiket yang dibatalkan.'
                    : 'Aktif otomatis saat status dipilih "Selesai Diperbaiki" atau klik tombol Selesaikan Perbaikan.';
            }
        }
    }

    if (progresBtn && progresLabel) {
        if (isSelesai) {
            progresBtn.style.display = 'none';
        } else {
            progresBtn.style.display = 'inline-flex';
            progresLabel.textContent = isDibatalkan ? 'Simpan Pembatalan' : 'Simpan Progres';
        }
    }
}

function updateRekomendasiHint(val) {
    const hint = document.getElementById('rekomendasiHint');
    if (!hint) return;
    const map = {
        'lanjut_digunakan': 'Unit dinyatakan layak beroperasi normal setelah perbaikan selesai.',
        'jadwalkan_preventif': 'Disarankan segera menjadwalkan pemeliharaan preventif menyeluruh pada PC ini.',
        'perlu_peremajaan': 'Saat disimpan, status aset PC akan otomatis ditandai "Perlu Peremajaan".',
        'afkir': 'Bila tiket diselesaikan dengan rekomendasi ini, status aset PC otomatis berubah menjadi Tidak Aktif / Afkir.'
    };
    hint.textContent = map[val] || '';
}

function prepareProgresSubmit() {
    const checked = document.querySelector('input[name="status_kerusakan"]:checked');
    const val = checked ? checked.value : 'dalam_perbaikan';
    const penyebab = document.getElementById('penyebabInput');
    const tindakan = document.getElementById('tindakanInput');
    const teknisi = document.getElementById('teknisiSelect');

    if (teknisi) teknisi.required = (val !== 'dibatalkan');
    if (penyebab) penyebab.required = (val === 'selesai');
    if (tindakan) tindakan.required = (val === 'selesai');
    return true;
}

function prepareSelesaiSubmit() {
    const selesaiRadio = document.querySelector('input[name="status_kerusakan"][value="selesai"]');
    if (selesaiRadio) {
        selesaiRadio.checked = true;
        syncStatusUi('selesai');
    }

    const teknisi = document.getElementById('teknisiSelect');
    const penyebab = document.getElementById('penyebabInput');
    const tindakan = document.getElementById('tindakanInput');

    if (teknisi) teknisi.required = true;
    if (penyebab) penyebab.required = true;
    if (tindakan) tindakan.required = true;

    const form = document.getElementById('formTindakanTrouble');
    if (form && !form.reportValidity()) {
        return false;
    }
    return true;
}

document.addEventListener('DOMContentLoaded', function() {
    const checked = document.querySelector('input[name="status_kerusakan"]:checked');
    syncStatusUi(checked ? checked.value : 'dalam_perbaikan');

    const rek = document.getElementById('rekomendasiSelect');
    if (rek) updateRekomendasiHint(rek.value);
});
</script>
@endsection
