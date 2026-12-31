@extends('layouts.app')

@section('content')
<x-page-header title="Verifikasi QR Code" :subtitle="'Token: ' . $token" :crumbs="['Validasi Preventif', 'Verifikasi QR']">
    <x-slot:actions>
        <a class="btn btn-outline" href="{{ route('validation.page', ['page' => 'pemindaian-qr']) }}"><x-icon name="arrow-left" :size="15" />Riwayat QR</a>
    </x-slot:actions>
</x-page-header>

<div class="detail-grid qr">
    <div class="panel qr-box">
        <div class="panel-title" style="justify-content:center"><span class="tico"><x-icon name="qr" :size="16" /></span>Kode QR Digital</div>
        <div class="qr-frame">{!! \App\Support\QrSvgGenerator::render(url()->current(), 180) !!}</div>
        <div><span class="code-pill">{{ $token }}</span></div>
        <div style="margin-top:12px"><span class="badge badge-info plain">Tipe: {{ ucfirst($tipe) }}</span></div>
    </div>

    <div class="stack">
        @if($tipe === 'validasi')
            @php $isKry = $validasi->jenis_validasi === 'karyawan'; @endphp
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <div class="panel-title"><span class="tico"><x-icon name="shield-check" :size="16" /></span>Validasi {{ $isKry ? 'Karyawan Pengguna (PIC)' : 'Kepala Bagian IT' }}</div>
                        <div class="panel-desc">Hasil pemeliharaan preventif untuk disahkan</div>
                    </div>
                    <span class="badge {{ $validasi->status_validasi === 'disetujui' ? 'badge-success' : ($validasi->status_validasi === 'ditolak' ? 'badge-danger' : 'badge-warning') }}">{{ ucfirst($validasi->status_validasi) }}</span>
                </div>
                <div class="panel-body">
                    <table class="kv">
                        <tr><th>No. dokumen</th><td><span class="code-pill">{{ $validasi->formulir->nomor_dokumen }}</span></td></tr>
                        <tr><th>Perangkat PC</th><td><strong>{{ $validasi->formulir->dataPc->nama_pc ?? '-' }}</strong> <span class="muted">· {{ $validasi->formulir->dataPc->kode_inventaris ?? '-' }}</span></td></tr>
                        <tr><th>Teknisi &amp; tanggal</th><td>{{ $validasi->formulir->teknisi->nama_lengkap ?? '-' }} <span class="muted">· {{ $validasi->formulir->tanggal_preventif->translatedFormat('d M Y') }}</span></td></tr>
                        <tr><th>Kondisi &amp; kesimpulan</th><td><span class="badge {{ $validasi->formulir->kondisi_setelah_preventif === 'berfungsi_normal' ? 'badge-success' : 'badge-danger' }}">{{ ucfirst(str_replace('_', ' ', $validasi->formulir->kondisi_setelah_preventif)) }}</span><div style="margin-top:8px">{{ $validasi->formulir->kesimpulan }}</div></td></tr>
                    </table>
                </div>
            </div>

            @if($validasi->status_validasi !== 'disetujui')
                <div class="panel">
                    <div class="panel-head"><div class="panel-title">Formulir Pengesahan</div></div>
                    @if($isKry)
                        <form method="post" action="{{ route('validasi.karyawan.proses', $validasi) }}">
                            @csrf
                            <input type="hidden" name="token_qr" value="{{ $validasi->token_qr }}">
                            <div class="panel-body">
                                <div class="form-grid">
                                    <div class="field">
                                        <label>Nama Validator (Karyawan)</label>
                                        <input type="text" name="nama_validator" value="{{ $validasi->nama_validator }}" readonly tabindex="-1" style="background:#f8fafc;cursor:not-allowed;font-weight:600;color:#1e293b;border-color:#cbd5e1;pointer-events:none;user-select:none;">
                                    </div>
                                    <div class="field">
                                        <label>NIK</label>
                                        <input type="text" name="nomor_induk_validator" value="{{ $validasi->nomor_induk_validator }}" readonly tabindex="-1" style="background:#f8fafc;cursor:not-allowed;font-weight:600;color:#1e293b;border-color:#cbd5e1;pointer-events:none;user-select:none;">
                                    </div>
                                </div>
                                <div class="field"><label>Catatan karyawan</label><input type="text" name="catatan" placeholder="Perangkat sudah dibersihkan dan berfungsi baik"></div>
                            </div>
                            <div class="form-actions">
                                <button class="btn" type="submit" name="status_validasi" value="disetujui"><x-icon name="check-circle" :size="15" />Setujui hasil</button>
                                <button class="btn btn-danger" type="submit" name="status_validasi" value="ditolak"><x-icon name="x" :size="15" />Tolak / periksa ulang</button>
                            </div>
                        </form>
                    @else
                        @php $valKryDisetujui = $validasi->formulir?->validasiKaryawan?->status_validasi === 'disetujui'; @endphp
                        @if(! $valKryDisetujui)
                            <div class="panel-body">
                                <div class="alert" style="background:#fffbeb;color:#92400e;border:1px solid #fde68a;margin:0;border-radius:10px;padding:12px 14px;font-size:13px">
                                    <strong>Menunggu Validasi Karyawan (PIC):</strong> Karyawan penanggung jawab unit harus menyetujui hasil pemeriksaan terlebih dahulu sebelum pengesahan Koor IT.
                                </div>
                            </div>
                        @else
                            <form method="post" action="{{ route('validasi.ketua.proses', $validasi) }}">
                                @csrf
                                <div class="panel-body"><div class="field"><label>Catatan pengesahan Koor IT</label><input type="text" name="catatan" placeholder="Checksheet lengkap dan sesuai standar SOP IT"></div></div>
                                <div class="form-actions">
                                    <button class="btn" type="submit" name="status_validasi" value="disetujui"><x-icon name="check-circle" :size="15" />Sahkan sebagai Koor IT</button>
                                    <button class="btn btn-danger" type="submit" name="status_validasi" value="ditolak"><x-icon name="x" :size="15" />Tolak</button>
                                </div>
                            </form>
                        @endif
                    @endif
                </div>
            @endif

        @elseif($tipe === 'konfirmasi')
            @if($konfirmasi->status_konfirmasi === 'tersedia')
                <div class="panel" style="border-top:4px solid #059669">
                    <div class="panel-body" style="text-align:center;padding:32px 24px">
                        <div style="width:54px;height:54px;border-radius:50%;background:#ecfdf5;color:#059669;display:flex;align-items:center;justify-content:center;margin:0 auto 16px">
                            <x-icon name="check-circle" :size="32" />
                        </div>
                        <h3 style="margin:0 0 8px;font-size:18px;font-weight:700;color:#065f46">Konfirmasi Berhasil Disimpan</h3>
                        <p style="margin:0 0 20px;font-size:14px;color:#475569">
                            Terima kasih. Proses konfirmasi Anda telah selesai.
                        </p>

                        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:16px;max-width:440px;margin:0 auto;text-align:left">
                            <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                                <span style="font-size:12px;color:#64748b">Kode Perangkat PC:</span>
                                <strong class="mono" style="font-size:13px">{{ $konfirmasi->jadwal->dataPc->kode_inventaris ?? '-' }}</strong>
                            </div>
                            <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                                <span style="font-size:12px;color:#64748b">Nama PIC:</span>
                                <strong style="font-size:13px">{{ $konfirmasi->nama_pic ?: ($konfirmasi->karyawan->nama_karyawan ?? 'Pengguna Unit') }}</strong>
                            </div>
                            <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                                <span style="font-size:12px;color:#64748b">Departemen:</span>
                                <span style="font-size:13px;font-weight:600">{{ $konfirmasi->jadwal->dataPc->departemen ?? '-' }}</span>
                            </div>
                            <div style="display:flex;justify-content:space-between">
                                <span style="font-size:12px;color:#64748b">Status Kesiapan:</span>
                                <span class="badge badge-success plain" style="font-size:12px">Unit Siap Diperiksa</span>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <div class="panel-title"><span class="tico"><x-icon name="calendar-check" :size="16" /></span>Form Konfirmasi Jadwal Preventif</div>
                            <div class="panel-desc">Karyawan pengguna PC mengonfirmasi kesiapan jadwal pemeliharaan preventif</div>
                        </div>
                        <span class="badge badge-info plain">Konfirmasi Karyawan</span>
                    </div>
                    <div class="panel-body">
                        {{-- Detail Perangkat --}}
                        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px 16px;margin-bottom:18px;display:flex;align-items:center;gap:14px">
                            <div style="width:38px;height:38px;border-radius:9px;background:#e0f2fe;color:#0284c7;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                                <x-icon name="monitor" :size="20" />
                            </div>
                            <div style="flex:1">
                                <div style="font-size:14px;font-weight:700;color:#0f172a">
                                    <span class="mono">{{ $konfirmasi->jadwal->dataPc->kode_inventaris ?? '-' }}</span> &middot; {{ $konfirmasi->jadwal->dataPc->nama_pc ?? '-' }}
                                </div>
                                <div style="font-size:12px;color:#64748b">
                                    Dept: <strong>{{ $konfirmasi->jadwal->dataPc->departemen ?? '-' }}</strong> &middot; Rencana: <strong>{{ $konfirmasi->jadwal->tanggal_rencana->translatedFormat('d M Y') }}</strong>
                                </div>
                            </div>
                        </div>

                        <form method="post" action="{{ route('preventive.konfirmasi.proses', $konfirmasi) }}">
                            @csrf
                            <input type="hidden" name="token_qr" value="{{ $konfirmasi->token_qr }}">
                            @php
                                $selectedId = old('data_karyawan_id', $konfirmasi->data_karyawan_id ?: ($konfirmasi->jadwal->dataPc->karyawan_penanggung_jawab_id ?? null));
                                $selectedKaryawan = ($karyawanList ?? collect())->firstWhere('data_karyawan_id', $selectedId);
                                $pcDept = strtoupper(trim($konfirmasi->jadwal->dataPc->departemen ?? ''));
                            @endphp

                            {{-- Dropdown Pencarian Karyawan (Searchable Combobox) --}}
                            <div class="field" style="margin-bottom:14px">
                                <label style="font-weight:600;font-size:13px;margin-bottom:6px;display:flex;justify-content:space-between;align-items:center">
                                    <span>Nama Karyawan (PIC Pengguna PC) <span style="color:#ef4444">*</span></span>
                                    <span style="font-size:11.5px;font-weight:500;color:var(--brand-600);display:flex;align-items:center;gap:4px">
                                        <x-icon name="search" :size="13" /> Cari Nama / NIK
                                    </span>
                                </label>
                                
                                <div class="searchable-combobox" id="comboPublicKaryawan" data-placeholder="-- Cari atau Pilih Nama Anda di Daftar Karyawan --" style="position:relative;width:100%">
                                    <button type="button" class="combo-trigger" onclick="togglePublicCombobox('comboPublicKaryawan')" style="min-height:44px;padding:8px 14px;border-radius:10px;border:1px solid #cbd5e1;background:#fff;display:flex;align-items:center;justify-content:space-between;width:100%;cursor:pointer;box-sizing:border-box;transition:all 0.18s">
                                        <span class="combo-selected-text" id="publicSelectedText" style="flex:1;text-align:left;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                                            @if($selectedKaryawan)
                                                <strong class="combo-selected-title" style="color:#0f172a;font-size:13.5px">{{ $selectedKaryawan->nama_karyawan }}</strong>
                                                <span class="combo-selected-sub mono" style="font-size:11.5px;color:var(--brand-700);background:var(--brand-soft);padding:2px 7px;border-radius:5px;font-weight:600;margin-left:6px">{{ $selectedKaryawan->nomor_induk_karyawan }}</span>
                                                <span class="combo-selected-sub" style="font-size:12px;color:#64748b;margin-left:6px">&middot; {{ $selectedKaryawan->departemen ?? 'Umum' }} ({{ $selectedKaryawan->jabatan ?: 'Staf' }})</span>
                                            @else
                                                <span class="combo-placeholder" style="color:#94a3b8;font-size:13px">-- Cari atau Pilih Nama Anda di Daftar Karyawan --</span>
                                            @endif
                                        </span>
                                        <x-icon name="chevron-down" :size="16" class="combo-chev" style="color:#64748b;margin-left:10px;flex-shrink:0;transition:transform 0.2s" />
                                    </button>

                                    <input type="hidden" name="data_karyawan_id" id="valKaryawanId" value="{{ $selectedId ?? '' }}" required>
                                    <input type="hidden" name="nama_pic" id="valNamaPic" value="{{ old('nama_pic', $konfirmasi->nama_pic ?: ($selectedKaryawan->nama_karyawan ?? '')) }}">

                                    <div class="combo-dropdown" id="dropdownPublicKaryawan" style="display:none;position:absolute;top:calc(100% + 6px);left:0;right:0;background:#fff;border:1px solid #cbd5e1;border-radius:12px;box-shadow:0 16px 36px -4px rgba(15, 23, 42, 0.22);z-index:1000;padding:10px">
                                        <div class="combo-search-wrap" style="position:relative;margin-bottom:8px">
                                            <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;display:flex;align-items:center;pointer-events:none">
                                                <x-icon name="search" :size="15" />
                                            </span>
                                            <input type="text" id="searchKaryawanInput" class="combo-search-input" placeholder="Ketik nama karyawan, NIK, atau departemen..." oninput="filterPublicKaryawan(this.value)" autocomplete="off" style="width:100%;height:38px;padding:0 12px 0 36px;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;background:#f8fafc;outline:none;box-sizing:border-box">
                                        </div>

                                        <div class="combo-list" id="listPublicKaryawan" style="max-height:240px;overflow-y:auto;overscroll-behavior:contain">
                                            @forelse($karyawanList ?? [] as $k)
                                                @php
                                                    $isSameDept = ($pcDept && strtoupper(trim($k->departemen ?? '')) === $pcDept);
                                                    $isSelected = ($selectedId == $k->data_karyawan_id);
                                                @endphp
                                                <div class="combo-item {{ $isSelected ? 'selected' : '' }}" 
                                                     id="item-kry-{{ $k->data_karyawan_id }}"
                                                     data-id="{{ $k->data_karyawan_id }}"
                                                     data-nama="{{ $k->nama_karyawan }}"
                                                     data-nik="{{ $k->nomor_induk_karyawan }}"
                                                     data-dept="{{ $k->departemen ?? 'Umum' }}"
                                                     data-jabatan="{{ $k->jabatan ?: 'Staf' }}"
                                                     data-search="{{ strtolower($k->nama_karyawan . ' ' . $k->nomor_induk_karyawan . ' ' . ($k->departemen ?? '') . ' ' . ($k->jabatan ?? '')) }}"
                                                     onclick="selectPublicKaryawan('{{ $k->data_karyawan_id }}', '{{ addslashes($k->nama_karyawan) }}', '{{ addslashes($k->nomor_induk_karyawan) }}', '{{ addslashes($k->departemen ?? 'Umum') }}', '{{ addslashes($k->jabatan ?: 'Staf') }}')"
                                                     style="padding:9px 12px;border-radius:8px;display:flex;align-items:center;justify-content:space-between;cursor:pointer;margin-bottom:2px;transition:background 0.15s;{{ $isSelected ? 'background:#eef2ff;' : '' }}">
                                                    <div style="flex:1;min-width:0">
                                                        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                                                            <strong style="font-size:13px;color:#0f172a">{{ $k->nama_karyawan }}</strong>
                                                            <span class="mono" style="font-size:11px;font-weight:600;color:var(--brand-700);background:var(--brand-soft);padding:1px 6px;border-radius:4px">{{ $k->nomor_induk_karyawan }}</span>
                                                            @if($isSameDept)
                                                                <span style="font-size:10.5px;font-weight:600;color:#0369a1;background:#e0f2fe;padding:1px 6px;border-radius:4px">Dept Sesuai PC</span>
                                                            @endif
                                                        </div>
                                                        <div style="font-size:11.5px;color:#64748b;margin-top:2px">
                                                            {{ $k->departemen ?? 'Umum' }} &middot; {{ $k->jabatan ?: 'Staf' }}
                                                        </div>
                                                    </div>
                                                    <span class="combo-item-check" style="color:var(--brand-600);display:{{ $isSelected ? 'block' : 'none' }};margin-left:8px;flex-shrink:0">
                                                        <x-icon name="check" :size="16" />
                                                    </span>
                                                </div>
                                            @empty
                                                <div style="padding:14px;text-align:center;color:#94a3b8;font-size:12.5px">Belum ada data karyawan terdaftar</div>
                                            @endforelse
                                            <div id="emptyPublicSearch" style="display:none;padding:14px;text-align:center;color:#94a3b8;font-size:12.5px">
                                                Tidak ada karyawan yang sesuai dengan kata kunci pencarian
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Tanggal & Waktu --}}
                            <div class="form-grid" style="margin-bottom:14px">
                                <div class="field">
                                    <label style="font-weight:600;font-size:13px;margin-bottom:6px">Tanggal &amp; Waktu Konfirmasi *</label>
                                    <input type="datetime-local" name="tanggal_waktu_konfirmasi" value="{{ date('Y-m-d\TH:i') }}" required style="font-size:13px;padding:8px 12px;border-radius:8px;border:1px solid #cbd5e1">
                                </div>
                                <div class="field">
                                    <label style="font-weight:600;font-size:13px;margin-bottom:6px">Status Kesiapan Unit *</label>
                                    <select name="status_konfirmasi" id="selectStatusKonfPublic" required style="font-size:13px;padding:8px 12px;border-radius:8px;border:1px solid #cbd5e1" onchange="togglePublicResched(this.value)">
                                        <option value="tersedia">Perangkat Tersedia &amp; Siap Diperiksa</option>
                                        <option value="tidak_tersedia">Perangkat Sedang Digunakan (Ajukan Jadwal Baru)</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Field Tambahan jika minta ubah jadwal --}}
                            <div id="boxReschedPublic" style="display:none;background:#fffbeb;border:1px solid #fde68a;border-radius:9px;padding:12px;margin-bottom:14px">
                                <div class="field" style="margin-bottom:10px">
                                    <label style="font-size:12px;font-weight:600;color:#92400e">Usulan Tanggal Pengganti *</label>
                                    <input type="date" name="tanggal_usulan_baru" min="{{ date('Y-m-d') }}" style="font-size:12.5px;padding:7px 10px;border-radius:7px">
                                </div>
                                <div class="field" style="margin:0">
                                    <label style="font-size:12px;font-weight:600;color:#92400e">Alasan Pengajuan Jadwal Baru *</label>
                                    <input type="text" name="alasan_ketidaksesuaian" placeholder="Contoh: Sedang ada audit atau pekerjaan lembur..." style="font-size:12.5px;padding:7px 10px;border-radius:7px">
                                </div>
                            </div>

                            <div class="form-actions" style="margin-top:16px">
                                <button class="btn btn-success" type="submit" style="background:#059669;color:#fff;border-color:#059669;font-weight:600;padding:9px 18px;font-size:13px">
                                    <x-icon name="check-circle" :size="16" />
                                    <span>Simpan Konfirmasi</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <script>
                function togglePublicCombobox(id) {
                    const wrap = document.getElementById(id);
                    const dd = document.getElementById('dropdownPublicKaryawan');
                    if (!wrap || !dd) return;
                    
                    const isOpen = dd.style.display === 'block';
                    if (isOpen) {
                        dd.style.display = 'none';
                        wrap.classList.remove('open');
                    } else {
                        dd.style.display = 'block';
                        wrap.classList.add('open');
                        const input = document.getElementById('searchKaryawanInput');
                        if (input) {
                            input.value = '';
                            filterPublicKaryawan('');
                            setTimeout(() => input.focus(), 50);
                        }
                    }
                }

                function filterPublicKaryawan(query) {
                    const q = (query || '').toLowerCase().trim();
                    const items = document.querySelectorAll('#listPublicKaryawan .combo-item');
                    let visibleCount = 0;
                    
                    items.forEach(item => {
                        const text = item.getAttribute('data-search') || '';
                        if (!q || text.includes(q)) {
                            item.style.display = 'flex';
                            visibleCount++;
                        } else {
                            item.style.display = 'none';
                        }
                    });
                    
                    const emptyEl = document.getElementById('emptyPublicSearch');
                    if (emptyEl) {
                        emptyEl.style.display = (visibleCount === 0) ? 'block' : 'none';
                    }
                }

                function selectPublicKaryawan(id, nama, nik, dept, jabatan) {
                    document.getElementById('valKaryawanId').value = id;
                    document.getElementById('valNamaPic').value = nama;
                    
                    const textEl = document.getElementById('publicSelectedText');
                    if (textEl) {
                        textEl.innerHTML = `
                            <strong class="combo-selected-title" style="color:#0f172a;font-size:13.5px">${nama}</strong>
                            <span class="combo-selected-sub mono" style="font-size:11.5px;color:#3730a3;background:#eef2ff;padding:2px 7px;border-radius:5px;font-weight:600;margin-left:6px">${nik}</span>
                            <span class="combo-selected-sub" style="font-size:12px;color:#64748b;margin-left:6px">&middot; ${dept} (${jabatan})</span>
                        `;
                    }
                    
                    // Update active highlight and checkmark
                    document.querySelectorAll('#listPublicKaryawan .combo-item').forEach(item => {
                        const isCurrent = (String(item.getAttribute('data-id')) === String(id));
                        item.style.background = isCurrent ? '#eef2ff' : '';
                        const check = item.querySelector('.combo-item-check');
                        if (check) check.style.display = isCurrent ? 'block' : 'none';
                    });
                    
                    const dd = document.getElementById('dropdownPublicKaryawan');
                    const wrap = document.getElementById('comboPublicKaryawan');
                    if (dd) dd.style.display = 'none';
                    if (wrap) wrap.classList.remove('open');
                }

                // Close dropdown on click outside
                document.addEventListener('click', function(e) {
                    const wrap = document.getElementById('comboPublicKaryawan');
                    const dd = document.getElementById('dropdownPublicKaryawan');
                    if (wrap && dd && !wrap.contains(e.target)) {
                        dd.style.display = 'none';
                        wrap.classList.remove('open');
                    }
                });

                // Close dropdown on Escape
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') {
                        const dd = document.getElementById('dropdownPublicKaryawan');
                        const wrap = document.getElementById('comboPublicKaryawan');
                        if (dd) dd.style.display = 'none';
                        if (wrap) wrap.classList.remove('open');
                    }
                });

                function togglePublicResched(val) {
                    const box = document.getElementById('boxReschedPublic');
                    if (box) box.style.display = (val === 'tidak_tersedia') ? 'block' : 'none';
                }

                // Form validation to ensure employee selected
                const konfForm = document.querySelector('form[action*="preventive/konfirmasi"]');
                if (konfForm) {
                    konfForm.addEventListener('submit', function(e) {
                        const val = document.getElementById('valKaryawanId');
                        if (!val || !val.value) {
                            e.preventDefault();
                            alert('Silakan pilih nama karyawan PIC pengguna PC terlebih dahulu.');
                            togglePublicCombobox('comboPublicKaryawan');
                        }
                    });
                }
                </script>
            @endif

        @elseif($tipe === 'pc')
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <div class="panel-title"><span class="tico"><x-icon name="monitor" :size="16" /></span>Informasi Label QR Perangkat</div>
                        <div class="panel-desc">Data inventaris perangkat PC</div>
                    </div>
                </div>
                <div class="panel-body">
                    <table class="kv">
                        <tr><th>Kode inventaris</th><td><span class="code-pill">{{ $pc->kode_inventaris }}</span></td></tr>
                        <tr><th>Nama perangkat</th><td><strong>{{ $pc->nama_pc }}</strong> <span class="muted">· {{ trim($pc->merek . ' ' . $pc->model) }}</span></td></tr>
                        <tr><th>Spesifikasi</th><td>{{ $pc->prosesor ?: '-' }} · RAM {{ $pc->ram ?: '-' }} · {{ $pc->penyimpanan ?: '-' }}</td></tr>
                        <tr><th>PIC &amp; lokasi</th><td>{{ $pc->karyawan->nama_karyawan ?? '-' }} <span class="muted">· {{ $pc->departemen }} ({{ $pc->lokasi_perangkat }})</span></td></tr>
                    </table>
                </div>
                <div class="form-actions"><a class="btn" href="{{ route('assets.show', $pc) }}">Buka riwayat lengkap <x-icon name="arrow-right" :size="15" /></a></div>
            </div>
        @endif
    </div>
</div>
@endsection
