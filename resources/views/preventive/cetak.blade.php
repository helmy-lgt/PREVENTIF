<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form-IT-06 Rev.00 &bull; {{ $formulir->nomor_dokumen ?? 'FORM PREVENTIF ASSET IT' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-mwt-icon.png') }}?v=2">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/logo-mwt-icon.png') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-mwt-icon.png') }}?v=2">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Calibri, Arial, "Helvetica Neue", Helvetica, sans-serif;
            color: #000000;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body {
            background-color: #cbd5e1;
            padding: 20px 0;
            font-size: 11px;
            line-height: 1.25;
        }

        .no-print-bar {
            max-width: 210mm;
            margin: 0 auto 14px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
            padding: 10px 18px;
            border-radius: 6px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.12);
            border: 1px solid #94a3b8;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            font-size: 12px;
            font-weight: bold;
            border-radius: 4px;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }

        .btn-print {
            background: #0f172a;
            color: #ffffff;
        }
        .btn-print:hover { background: #1e293b; }

        .btn-back {
            background: #f1f5f9;
            color: #334155;
            border-color: #94a3b8;
        }
        .btn-back:hover { background: #e2e8f0; }

        /* A4 Page Container */
        .a4-page {
            width: 210mm;
            height: 297mm;
            min-height: 297mm;
            max-height: 297mm;
            margin: 0 auto 20px auto;
            background: #ffffff;
            padding: 9mm 11mm 8mm 11mm;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            position: relative;
            box-sizing: border-box;
            overflow: hidden;
        }

        /* ================= PAGE 1 STYLES ================= */
        .p1-outer-frame {
            border: 1.5px solid #000000;
            width: 100%;
        }

        .p1-kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 3px double #000000;
        }

        .p1-grid-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
        }
        .p1-grid-table td {
            border: 1px solid #d4d4d4;
            padding: 4.5px 7px;
            vertical-align: middle;
        }

        .p1-inset-box {
            margin: 0 6px 12px 6px;
            border: 1.5px solid #000000;
        }

        .p1-box-header {
            text-align: center;
            font-weight: bold;
            font-size: 11.5px;
            padding: 5px 6px;
            border-bottom: 3px double #000000;
            background: #ffffff;
        }

        .p1-inner-textarea {
            margin: 6px 9px 9px 9px;
            border: 1px solid #000000;
            min-height: 118px;
            padding: 5px 8px;
            background: #ffffff;
        }

        .p1-inner-label {
            font-style: italic;
            color: #737373;
            font-size: 10px;
            margin-bottom: 4px;
        }

        .chk-box {
            width: 19px;
            height: 19px;
            border: 1.5px solid #000000;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: bold;
            line-height: 1;
            background: #ffffff;
        }

        .p1-footer-code {
            width: 23%;
            margin-left: auto;
            border: 1.5px solid #000000;
            border-top: none;
            text-align: center;
            font-weight: bold;
            font-style: italic;
            font-size: 11px;
            padding: 3px 0;
        }

        /* ================= PAGE 2 STYLES ================= */
        .p2-master-table {
            width: 100%;
            border-collapse: collapse;
            border: 1.5px solid #000000;
            table-layout: fixed;
            font-size: 10.5px;
        }
        .p2-master-table th,
        .p2-master-table td {
            border: 1px solid #000000;
            padding: 4.8px 6px;
            vertical-align: middle;
            word-wrap: break-word;
        }

        .p2-master-table svg {
            border: none !important;
            border-radius: 0 !important;
            padding: 0 !important;
        }

        .v-label {
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            text-align: center;
            font-weight: bold;
            font-size: 12.5px;
            letter-spacing: 0.6px;
            padding: 4px 2px !important;
            background: #ffffff;
        }

        .p2-footer-code-wrap {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .page-break {
            page-break-after: always;
            break-after: page;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .no-print-bar {
                display: none !important;
            }
            .a4-page {
                box-shadow: none;
                margin: 0;
                width: 210mm;
                height: 297mm;
                min-height: 297mm;
                max-height: 297mm;
                padding: 8mm 10mm 7mm 10mm;
            }
            @page {
                size: A4 portrait;
                margin: 0;
            }
        }
    </style>
</head>
<body>

{{-- TOP ACTION BAR --}}
<div class="no-print-bar">
    <div>
        <strong style="font-size: 13px; color: #0f172a;">Form-IT-06 Rev.00 &bull; Dokumen Asli Preventif Asset IT PT Mada Wikri Tunggal</strong>
        <div style="font-size: 11px; color: #64748b;">Format Presisi 2 Lembar A4 (Hal 1/2 &amp; Hal 2/2) Sesuai Form Standar Perusahaan</div>
    </div>
    <div style="display: flex; gap: 8px;">
        <a href="{{ route('preventive.page', ['page' => 'checklist']) }}" class="btn btn-back">
            &larr; Kembali ke SIMAIT
        </a>
        <button onclick="window.print()" class="btn btn-print">
            🖨️ Cetak / Simpan PDF
        </button>
    </div>
</div>

@php
    $pc = $formulir->dataPc;
    $noDokumen = $formulir->nomor_dokumen ?: ('/MWT-IT/P1/F-KPA/     /20');
    $tglPreventif = $formulir->tanggal_preventif ? $formulir->tanggal_preventif->format('d/m/Y') : '';

    // Sort items hardware (15) and software (6)
    $hwItems = $formulir->hasilChecksheet
        ->filter(fn($h) => $h->checksheet && $h->checksheet->kategori === 'perangkat_keras')
        ->sortBy(fn($h) => $h->checksheet->urutan)
        ->values();

    $swItems = $formulir->hasilChecksheet
        ->filter(fn($h) => $h->checksheet && $h->checksheet->kategori === 'perangkat_lunak')
        ->sortBy(fn($h) => $h->checksheet->urutan)
        ->values();

    $fotoSebelum = $formulir->hasilChecksheet->flatMap->foto->firstWhere('jenis_foto', 'sebelum');
    $fotoSesudah = $formulir->hasilChecksheet->flatMap->foto->firstWhere('jenis_foto', 'sesudah');

    // QR Codes payload
    $qrTeknisiPayload = route('preventive.formulir.cetak', $formulir) . '?ttd=teknisi&doc=' . urlencode($noDokumen);
    $qrKetuaPayload = $formulir->validasiKetuaIt?->token_qr
        ? route('qr.verifikasi', $formulir->validasiKetuaIt->token_qr)
        : 'VALIDASI-KETUA-IT:MENUNGGU:' . $noDokumen;
    $qrPicPayload = $formulir->validasiKaryawan?->token_qr
        ? route('qr.verifikasi', $formulir->validasiKaryawan->token_qr)
        : 'VALIDASI-KARYAWAN:MENUNGGU:' . $noDokumen;

    $formatKondisi = function (?string $val): string {
        if (!$val) return '';
        return match ($val) {
            'baik' => 'Baik',
            'perlu_perbaikan' => 'Perlu Perbaikan',
            'rusak' => 'Rusak',
            default => ucfirst(str_replace('_', ' ', $val)),
        };
    };
@endphp

{{-- ========================================================================= --}}
{{-- HALAMAN 1 / 2 : FORM PREVENTIF ASSET IT (SAMA PERSIS GAMBAR 1)            --}}
{{-- ========================================================================= --}}
<div class="a4-page page-break">
    <div class="p1-outer-frame">
        {{-- KOP DOKUMEN HAL 1 --}}
        <table class="p1-kop-table">
            <tr>
                <td rowspan="2" style="width: 24.5%; border-right: 1px solid #000000; padding: 8px 10px; text-align: center; vertical-align: middle;">
                    <img src="{{ asset('images/logo-mwt-full.png') }}" alt="PT Mada Wikri Tunggal" style="height: 74px; object-fit: contain; display: block; margin: 0 auto;">
                </td>
                <td style="text-align: center; vertical-align: middle; font-size: 16px; font-weight: bold; padding: 18px 10px 8px 10px;">
                    FORM PREVENTIF ASSET IT
                </td>
            </tr>
            <tr>
                <td style="text-align: right; font-size: 9.5px; padding: 2px 5px; border-top: 1px solid #d4d4d4; height: 18px;">
                    HAL. 1/2
                </td>
            </tr>
        </table>

        {{-- BARIS NOMOR DOKUMEN & IDENTITAS USER --}}
        <table class="p1-grid-table" style="margin-bottom: 10px;">
            <tr>
                <td colspan="2" style="text-align: right; border-left: none; padding-right: 8px; width: 41%;">Nomor Dokumen :</td>
                <td colspan="4" style="border-right: none; padding-left: 16px;">{{ $noDokumen }}</td>
            </tr>
            <tr>
                <td colspan="6" style="height: 14px; padding: 0; border-left: none; border-right: none;"></td>
            </tr>
            <tr>
                <td style="width: 20%; border-left: none;">Nama</td>
                <td style="width: 2.5%; text-align: center; padding: 4px 0;">:</td>
                <td style="width: 29.5%;">{{ $formulir->nama_karyawan ?: ($pc?->karyawan?->nama_karyawan ?: '') }}</td>
                <td style="width: 19%;">Tanggal Preventif</td>
                <td style="width: 2.5%; text-align: center; padding: 4px 0;">:</td>
                <td style="width: 26.5%; border-right: none;">{{ $tglPreventif }}</td>
            </tr>
            <tr>
                <td style="border-left: none;">Departement</td>
                <td style="text-align: center; padding: 4px 0;">:</td>
                <td>{{ $formulir->departemen ?: ($pc->departemen ?? '') }}</td>
                <td>No Asset</td>
                <td style="text-align: center; padding: 4px 0;">:</td>
                <td style="border-right: none;">{{ $pc->kode_inventaris ?? '' }}</td>
            </tr>
        </table>

        {{-- INSET BOX 1: JENIS DEVICE --}}
        <div class="p1-inset-box">
            <div class="p1-box-header">JENIS DEVICE</div>
            <table class="p1-grid-table">
                <tr>
                    <td style="width: 20.5%; border-left: none; border-top: none;">PC / Laptop</td>
                    <td style="width: 4.5%; border-top: none; text-align: center; padding: 3px 0;">
                        <span class="chk-box">{!! $formulir->jenis_pc_laptop ? '✓' : '' !!}</span>
                    </td>
                    <td style="width: 27%; border-top: none;"></td>
                    <td style="width: 19.5%; border-top: none;">CCTV &amp; NVR / DVR</td>
                    <td style="width: 4.5%; border-top: none; text-align: center; padding: 3px 0;">
                        <span class="chk-box">{!! $formulir->jenis_cctv_nvr_dvr ? '✓' : '' !!}</span>
                    </td>
                    <td style="width: 24%; border-right: none; border-top: none;"></td>
                </tr>
                <tr>
                    <td style="border-left: none;">Printer / Scanner</td>
                    <td style="text-align: center; padding: 3px 0;">
                        <span class="chk-box">{!! $formulir->jenis_printer_scanner ? '✓' : '' !!}</span>
                    </td>
                    <td></td>
                    <td>Software</td>
                    <td style="text-align: center; padding: 3px 0;">
                        <span class="chk-box">{!! $formulir->jenis_software ? '✓' : '' !!}</span>
                    </td>
                    <td style="border-right: none;"></td>
                </tr>
                <tr>
                    <td colspan="6" style="height: 6px; padding: 0; border: none;"></td>
                </tr>
            </table>
        </div>

        {{-- INSET BOX 2: DETAIL DEVICE --}}
        <div class="p1-inset-box">
            <div class="p1-box-header">DETAIL DEVICE</div>
            <table class="p1-grid-table">
                <tr>
                    <td style="width: 20%; border-left: none; border-top: none;">Operating System</td>
                    <td style="width: 2.5%; border-top: none; text-align: center; padding: 4px 0;">:</td>
                    <td style="width: 29.5%; border-top: none;">{{ $pc->sistem_operasi ?? '' }}</td>
                    <td style="width: 18%; border-top: none;">Lokasi Device</td>
                    <td style="width: 2.5%; border-top: none; text-align: center; padding: 4px 0;">:</td>
                    <td style="width: 27.5%; border-right: none; border-top: none;">{{ $pc->lokasi_perangkat ?? '' }}</td>
                </tr>
                <tr>
                    <td style="border-left: none;">Nama Device</td>
                    <td style="text-align: center; padding: 4px 0;">:</td>
                    <td>{{ $pc->nama_pc ?? '' }}{{ ($pc?->merek || $pc?->model) ? ' (' . trim(($pc->merek ?? '') . ' ' . ($pc->model ?? '')) . ')' : '' }}</td>
                    <td>Serial Number</td>
                    <td style="text-align: center; padding: 4px 0;">:</td>
                    <td style="border-right: none;">{{ $pc->nomor_seri ?? '' }}</td>
                </tr>
                <tr>
                    <td colspan="6" style="height: 8px; padding: 0; border: none;"></td>
                </tr>
            </table>
        </div>

        {{-- INSET BOX 3: JENIS TINDAKAN PREVENTIF --}}
        <div class="p1-inset-box">
            <div class="p1-box-header">JENIS TINDAKAN PREVENTIF</div>
            <table class="p1-grid-table">
                <tr>
                    <td style="width: 27%; border-left: none; border-top: none;">Pembersihan Perangkat</td>
                    <td style="width: 4.5%; border-top: none; text-align: center; padding: 3px 0;">
                        <span class="chk-box">{!! $formulir->tindakan_pembersihan_perangkat ? '✓' : '' !!}</span>
                    </td>
                    <td style="width: 20.5%; border-top: none;"></td>
                    <td style="width: 23.5%; border-top: none;">Pemeriksaan Jaringan</td>
                    <td style="width: 4.5%; border-top: none; text-align: center; padding: 3px 0;">
                        <span class="chk-box">{!! $formulir->tindakan_pemeriksaan_jaringan ? '✓' : '' !!}</span>
                    </td>
                    <td style="width: 20%; border-right: none; border-top: none;"></td>
                </tr>
                <tr>
                    <td style="border-left: none;">Update Sistem</td>
                    <td style="text-align: center; padding: 3px 0;">
                        <span class="chk-box">{!! $formulir->tindakan_pembaruan_sistem ? '✓' : '' !!}</span>
                    </td>
                    <td></td>
                    <td>Upgrade Perangkat</td>
                    <td style="text-align: center; padding: 3px 0;">
                        <span class="chk-box">{!! $formulir->tindakan_peningkatan_perangkat ? '✓' : '' !!}</span>
                    </td>
                    <td style="border-right: none;"></td>
                </tr>
                <tr>
                    <td style="border-left: none;">Lainnya</td>
                    <td style="text-align: center; padding: 3px 0;">
                        <span class="chk-box">{!! $formulir->tindakan_lainnya ? '✓' : '' !!}</span>
                    </td>
                    <td></td>
                    <td colspan="3" style="border-right: none;"></td>
                </tr>
            </table>

            {{-- KOTAK DALAM: RINCIAN LAINNYA --}}
            <div class="p1-inner-textarea">
                <div class="p1-inner-label">Rincian Lainnya :</div>
                <div style="font-size: 10.5px; color: #000000;">{{ $formulir->rincian_tindakan_lainnya ?: '' }}</div>
            </div>
        </div>

        {{-- INSET BOX 4: KONDISI SETELAH PREVENTIF --}}
        <div class="p1-inset-box" style="margin-bottom: 8px;">
            <table class="p1-grid-table">
                <tr>
                    <td colspan="6" style="border-left: none; border-right: none; border-top: none; font-style: italic; text-decoration: underline; padding: 5px 7px;">
                        Kondisi Setelah Preventif :
                    </td>
                </tr>
                <tr>
                    <td style="width: 33%; border-left: none; text-align: right; padding-right: 8px;">Berfungsi Normal</td>
                    <td style="width: 4.5%; text-align: center; padding: 3px 0;">
                        <span class="chk-box">{!! $formulir->kondisi_setelah_preventif === 'berfungsi_normal' ? '✓' : '' !!}</span>
                    </td>
                    <td style="width: 14.5%;"></td>
                    <td style="width: 19%; text-align: right; padding-right: 8px;">Ada Masalah</td>
                    <td style="width: 4.5%; text-align: center; padding: 3px 0;">
                        <span class="chk-box">{!! $formulir->kondisi_setelah_preventif === 'ada_masalah' ? '✓' : '' !!}</span>
                    </td>
                    <td style="width: 24.5%; border-right: none;"></td>
                </tr>
            </table>

            {{-- KOTAK DALAM: DETAIL MASALAH --}}
            <div class="p1-inner-textarea" style="min-height: 125px;">
                <div class="p1-inner-label">Detail Masalah :</div>
                <div style="font-size: 10.5px; color: #000000;">{{ $formulir->rincian_masalah ?: '' }}</div>
            </div>
        </div>
    </div>

    {{-- KODE FORM POJOK KANAN BAWAH HAL 1 --}}
    <div class="p1-footer-code">Form-IT-06 Rev.00</div>
</div>

{{-- ========================================================================= --}}
{{-- HALAMAN 2 / 2 : CHECKSHEET PREVENTIF ASSET IT (SAMA PERSIS GAMBAR 2)      --}}
{{-- ========================================================================= --}}
<div class="a4-page">
    <table class="p2-master-table">
        {{-- 7-COLUMN MATHEMATICAL GRID --}}
        <colgroup>
            <col style="width: 6%;">     {{-- Col 1: Hardware / Software vertical label --}}
            <col style="width: 27.5%;">  {{-- Col 2: Left part of Kriteria (Col 1 + Col 2 = 33.5% -> Kop Logo & Dilaksanakan Oleh) --}}
            <col style="width: 9.5%;">   {{-- Col 3: Right part of Kriteria (Col 2 + Col 3 = 37% -> Kriteria pengecekan) --}}
            <col style="width: 11.5%;">  {{-- Col 4: Standar --}}
            <col style="width: 10.5%;">  {{-- Col 5: Sebelum / Before --}}
            <col style="width: 10.5%;">  {{-- Col 6: Sesudah / After (Col 3..6 = 42% -> Diverifikasi oleh) --}}
            <col style="width: 24.5%;">  {{-- Col 7: Foto Sebelum & Sesudah / Diterima oleh / Form-IT-06 Rev.00 --}}
        </colgroup>

        {{-- KOP DOKUMEN HALAMAN 2 --}}
        <tr>
            <td colspan="2" style="padding: 11px 10px; text-align: center; vertical-align: middle;">
                <img src="{{ asset('images/logo-mwt-horizontal.png') }}" alt="PT Mada Wikri Tunggal" style="max-width: 96%; height: 42px; object-fit: contain; display: block; margin: 0 auto;">
            </td>
            <td colspan="5" style="text-align: center; vertical-align: middle; padding: 15px 10px;">
                <div style="font-size: 16px; font-weight: bold; letter-spacing: 0.3px;">CHECKSHEET PREVENTIF ASSET IT</div>
            </td>
        </tr>

        {{-- STRIP HAL. 2/2 DI BAWAH KOP SEBELUM TABEL --}}
        <tr>
            <td colspan="7" style="text-align: right; font-size: 9px; font-weight: bold; padding: 2.5px 6px; height: 16px;">
                HAL. 2/2
            </td>
        </tr>

        {{-- HARDWARE HEADER ROWS (2 ROWS) --}}
        <tr>
            <td rowspan="17" class="v-label">Hardware</td>
            <th colspan="2" rowspan="2" style="text-align: center; font-weight: bold; font-size: 10.5px;">Kriteria pengecekan</th>
            <th colspan="3" style="text-align: center; font-weight: bold; font-size: 10.5px; padding: 3.5px 4px;">Kondisi</th>
            <th rowspan="2" style="text-align: center; font-weight: bold; font-size: 10.5px;">Foto Sebelum</th>
        </tr>
        <tr>
            <th style="text-align: center; font-weight: bold; font-size: 10px; padding: 3.5px 4px;">Standar</th>
            <th style="text-align: center; font-weight: bold; font-size: 10px; padding: 3.5px 4px;">Sebelum</th>
            <th style="text-align: center; font-weight: bold; font-size: 10px; padding: 3.5px 4px;">Sesudah</th>
        </tr>

        {{-- 15 HARDWARE ITEM ROWS --}}
        @php
            $hwLabels = [
                ['Bersihkan debu dan kotoran di dalam casing', 'Bersih'],
                ['Bersihkan debu pada lubang sirkulasi udara dan kipas', 'Bersih'],
                ['Bersihkan power supply unit', 'Bersih'],
                ['Bersihkan fan & heatsink prosesor', 'Bersih'],
                ['Ganti thermal pasta 1 tahun 1x', 'Tidak kering, harus rata'],
                ['Cek fisik mainboard & pengkabelan', 'Bersih & rapih'],
                ['Bersihkan memori dan slot memori pada mainboard', 'Bersih'],
                ['Cek harddisk drive (fisik & scan bad sector)', 'Bersih & tidak bad sector'],
                ['Cek kelengkapan casing (tutup, baut, dll)', 'Lengkap'],
                ['Cek keyboard & mouse', 'Berfungsi'],
                ['Cek monitor', 'Berfungsi'],
                ['Lokasi penempatan CPU (ada sirkulasi udara, posisi kipas tidak terhalang, dll)', 'Rapih, tidak ada barang'],
                ['Cek konektor LAN RJ45', 'Berfungsi'],
                ['Cek konektor VGA atau HDMI', 'Berfungsi'],
                ['Cek jaringan (speedtest, latency, dll)', 'Stabil & latency rendah'],
            ];
        @endphp

        @foreach($hwLabels as $idx => [$label, $std])
            @php
                $act = $hwItems[$idx] ?? null;
                $seb = $formatKondisi($act?->kondisi_sebelum);
                $ses = $formatKondisi($act?->kondisi_sesudah);
            @endphp
            <tr>
                <td colspan="2" style="font-size: 10px; font-weight: bold; padding: 5.2px 6px; line-height: 1.25;">{{ $label }}</td>
                <td style="font-size: 9.5px; font-style: italic; font-weight: bold; padding: 4px 5px; line-height: 1.2;">{{ $std }}</td>
                <td style="text-align: center; font-size: 10px; padding: 4px 3px;">{{ $seb }}</td>
                <td style="text-align: center; font-size: 10px; padding: 4px 3px;">{{ $ses }}</td>

                @if($idx === 0)
                    {{-- FOTO SEBELUM IMAGE BOX: SPANS ROWS 1..12 OF HARDWARE --}}
                    <td rowspan="12" style="vertical-align: middle; text-align: center; padding: 6px;">
                        @if($fotoSebelum && file_exists(storage_path('app/public/' . $fotoSebelum->lokasi_berkas)))
                            <img src="{{ asset('storage/' . $fotoSebelum->lokasi_berkas) }}" alt="Foto Sebelum" style="max-height: 270px; max-width: 100%; object-fit: contain;">
                        @endif
                    </td>
                @elseif($idx === 12)
                    {{-- FOTO SESUDAH HEADER: SPANS ROWS 13..14 (LAN RJ45 & VGA/HDMI) --}}
                    <th rowspan="2" style="text-align: center; font-weight: bold; font-size: 10.5px;">
                        Foto Sesudah
                    </th>
                @elseif($idx === 14)
                    {{-- FOTO SESUDAH IMAGE BOX: SPANS ROW 15 HW + 1 SEP + 2 SW HEADERS + 6 SW ROWS = 10 ROWS --}}
                    <td rowspan="10" style="vertical-align: middle; text-align: center; padding: 6px;">
                        @if($fotoSesudah && file_exists(storage_path('app/public/' . $fotoSesudah->lokasi_berkas)))
                            <img src="{{ asset('storage/' . $fotoSesudah->lokasi_berkas) }}" alt="Foto Sesudah" style="max-height: 270px; max-width: 100%; object-fit: contain;">
                        @endif
                    </td>
                @endif
            </tr>
        @endforeach

        {{-- SEPARATOR STRIP BETWEEN HARDWARE & SOFTWARE (COLS 1..6) --}}
        <tr>
            <td colspan="6" style="height: 7px; padding: 0;"></td>
        </tr>

        {{-- SOFTWARE HEADER ROWS (2 ROWS) --}}
        <tr>
            <td rowspan="8" class="v-label">Software</td>
            <th colspan="2" rowspan="2" style="text-align: center; font-weight: bold; font-size: 10.5px;">Kriteria pengecekan</th>
            <th colspan="3" style="text-align: center; font-weight: bold; font-size: 10.5px; padding: 3.5px 4px;">Kondisi</th>
        </tr>
        <tr>
            <th style="text-align: center; font-weight: bold; font-size: 10px; padding: 3.5px 4px;">Standar</th>
            <th style="text-align: center; font-weight: bold; font-size: 10px; padding: 3.5px 4px;">Before</th>
            <th style="text-align: center; font-weight: bold; font-size: 10px; padding: 3.5px 4px;">After</th>
        </tr>

        {{-- 6 SOFTWARE ITEM ROWS --}}
        @php
            $swLabels = [
                ['Cek antivirus (update, versi, dll)', 'Aktif & versi terbaru'],
                ['Terdapat utility standar (winRAR, Foxit, chrome, Anydesk, CPUZ, MS Office, PDF24)', 'Terinstall'],
                ['Cek firewall (update, versi, dll)', 'Aktif & versi terbaru'],
                ['Cek software non-standar (tujuan, resmi atau tidak, dll)', 'Original & jelas tujuannya'],
                ['Cek storage', 'Kesehatan > 80% & free > 20%'],
                ['Cek sampah (temporary, recycle bin, cache, dll)', 'Bersih dari sampah'],
            ];
        @endphp

        @foreach($swLabels as $idx => [$label, $std])
            @php
                $act = $swItems[$idx] ?? null;
                $seb = $formatKondisi($act?->kondisi_sebelum);
                $ses = $formatKondisi($act?->kondisi_sesudah);
            @endphp
            <tr>
                <td colspan="2" style="font-size: 10px; font-weight: bold; padding: 5.5px 6px; line-height: 1.25;">{{ $label }}</td>
                <td style="font-size: 9.5px; font-style: italic; font-weight: bold; padding: 4px 5px; line-height: 1.2;">{{ $std }}</td>
                <td style="text-align: center; font-size: 10px; padding: 4px 3px;">{{ $seb }}</td>
                <td style="text-align: center; font-size: 10px; padding: 4px 3px;">{{ $ses }}</td>
            </tr>
        @endforeach

        {{-- SEPARATOR STRIP BELOW SOFTWARE (ALL 7 COLS) --}}
        <tr>
            <td colspan="7" style="height: 7px; padding: 0;"></td>
        </tr>

        {{-- KESIMPULAN / JUDGEMENT HEADER & BOX --}}
        <tr>
            <th colspan="7" style="text-align: center; font-weight: bold; font-size: 10.5px; padding: 4.5px 6px;">
                Kesimpulan / Judgement setelah dilakukannya preventif
            </th>
        </tr>
        <tr>
            <td colspan="7" style="height: 62px; vertical-align: top; padding: 7px 9px; font-size: 10.5px; line-height: 1.4;">
                {{ $formulir->kesimpulan ?: '' }}
            </td>
        </tr>

        {{-- TANDA TANGAN 3 KOLOM (ALIGNED WITH COLGROUP: 2 COLS | 4 COLS | 1 COL) --}}
        <tr>
            <th colspan="2" style="text-align: center; font-weight: bold; font-size: 10.5px; padding: 4.5px 6px;">
                Dilaksanakan Oleh
            </th>
            <th colspan="4" style="text-align: center; font-weight: bold; font-size: 10.5px; padding: 4.5px 6px;">
                Diverifikasi oleh
            </th>
            <th colspan="1" style="text-align: center; font-weight: bold; font-size: 10.5px; padding: 4.5px 6px;">
                Diterima oleh
            </th>
        </tr>
        <tr>
            {{-- 1. DILAKSANAKAN OLEH (TEKNISI IT) --}}
            <td colspan="2" style="height: 94px; text-align: center; vertical-align: bottom; padding: 5px;">
                <div style="margin: 0 auto 4px auto; width: 62px; height: 62px; display: flex; align-items: center; justify-content: center;">
                    {!! \App\Support\QrSvgGenerator::render($qrTeknisiPayload, 62) !!}
                </div>
                <div style="font-size: 9.5px; font-weight: bold;">
                    {{ $formulir->teknisi?->nama_lengkap ?? '' }}
                </div>
            </td>

            {{-- 2. DIVERIFIKASI OLEH (KEPALA BAGIAN IT) --}}
            <td colspan="4" style="height: 94px; text-align: center; vertical-align: bottom; padding: 5px;">
                <div style="margin: 0 auto 4px auto; width: 62px; height: 62px; display: flex; align-items: center; justify-content: center;">
                    {!! \App\Support\QrSvgGenerator::render($qrKetuaPayload, 62) !!}
                </div>
                <div style="font-size: 9.5px; font-weight: bold;">
                    {{ $formulir->validasiKetuaIt?->nama_validator ?? '' }}
                </div>
            </td>

            {{-- 3. DITERIMA OLEH (PIC PENGGUNA) --}}
            <td colspan="1" style="height: 94px; text-align: center; vertical-align: bottom; padding: 5px;">
                <div style="margin: 0 auto 4px auto; width: 62px; height: 62px; display: flex; align-items: center; justify-content: center;">
                    {!! \App\Support\QrSvgGenerator::render($qrPicPayload, 62) !!}
                </div>
                <div style="font-size: 9.5px; font-weight: bold;">
                    {{ $formulir->validasiKaryawan?->nama_validator ?: ($formulir->nama_karyawan ?: '') }}
                </div>
            </td>
        </tr>
    </table>

    {{-- KODE FORM POJOK KANAN BAWAH HAL 2 (SEJAJAR PERSIS DENGAN KOLOM DITERIMA OLEH) --}}
    <table class="p2-footer-code-wrap">
        <colgroup>
            <col style="width: 75.5%;">
            <col style="width: 24.5%;">
        </colgroup>
        <tr>
            <td style="border: none;"></td>
            <td style="border: 1.5px solid #000000; border-top: none; text-align: center; font-weight: bold; font-style: italic; font-size: 9.5px; padding: 2.5px 0;">
                Form-IT-06 Rev.00
            </td>
        </tr>
    </table>
</div>

</body>
</html>
