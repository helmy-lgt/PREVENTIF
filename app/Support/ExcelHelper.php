<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelHelper
{
    public static function streamSpreadsheet(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->stream(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public static function applyHeaderStyle($sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '059669'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);
    }

    public static function autoFitColumns($sheet, string $fromCol, string $toCol): void
    {
        foreach (range($fromCol, $toCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    public static function readRows(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        return $sheet->toArray(null, true, true, false);
    }

    public static function exportKaryawan($karyawans, string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Karyawan');

        $headers = [
            'NIK',
            'Nama Karyawan',
            'Departemen',
            'Sub Departemen',
            'Jabatan',
            'Lokasi Kerja',
            'Nomor Telepon',
            'Email',
            'Status',
        ];

        $sheet->fromArray([$headers], null, 'A1');
        self::applyHeaderStyle($sheet, 'A1:I1');

        $rowNum = 2;
        foreach ($karyawans as $k) {
            $sheet->fromArray([[
                $k->nomor_induk_karyawan,
                $k->nama_karyawan,
                $k->departemen,
                $k->sub_departemen ?: '-',
                $k->jabatan,
                $k->lokasi_kerja,
                $k->nomor_telepon,
                $k->surel,
                $k->status_karyawan,
            ]], null, "A{$rowNum}");
            $rowNum++;
        }

        self::autoFitColumns($sheet, 'A', 'I');

        return self::streamSpreadsheet($spreadsheet, $filename);
    }

    public static function applyTemplateHeaderStyle($sheet, array $headers): void
    {
        $colCount = count($headers);
        $sheet->getRowDimension(1)->setRowHeight(36);

        for ($i = 0; $i < $colCount; $i++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
            $headerText = $headers[$i];
            $isWajib = str_contains($headerText, 'Wajib') || str_contains($headerText, '*');

            // Header cell (Row 1): Hijau untuk Wajib (#047857), Abu-abu Slate untuk Opsional (#475569)
            $sheet->getStyle("{$colLetter}1")->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size' => 11,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $isWajib ? '047857' : '475569'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'FFFFFF'],
                    ],
                ],
            ]);
        }
    }

    public static function templateKaryawan(string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Karyawan');

        $headers = [
            'Nama Karyawan * (Wajib)',
            'Departemen * (Wajib)',
            'Tanggal Masuk * (Wajib - YYYY-MM-DD)',
            'Jabatan (Opsional)',
            'Lokasi Kerja (Opsional)',
            'Nomor Telepon (Opsional)',
            'Email (Opsional)',
            'Status (Opsional - aktif/tidak_aktif)',
        ];

        $sampleData = [
            ['Ahmad Dahlan', 'Finance & Accounting', '2026-10-01', 'Staff', 'Gedung Utama Lt. 2', '081234567890', 'ahmad@mwt.co.id', 'aktif'],
            ['Siti Aminah', 'IT / Sistem Informasi', '2026-10-05', 'Staff', 'Gedung Utama Lt. 2', '081234567891', 'siti@mwt.co.id', 'aktif'],
            ['Budi Santoso', 'Engineering & Produksi', '2026-10-10', 'Staff', 'Plant 1 Lt. 1', '081234567892', 'budi@mwt.co.id', 'aktif'],
        ];

        $sheet->fromArray([$headers], null, 'A1');
        self::applyTemplateHeaderStyle($sheet, $headers);

        $rowNum = 2;
        foreach ($sampleData as $row) {
            $sheet->fromArray([$row], null, "A{$rowNum}");
            $rowNum++;
        }

        self::autoFitColumns($sheet, 'A', 'H');

        return self::streamSpreadsheet($spreadsheet, $filename);
    }

    public static function exportAssets($assets, string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Aset Komputer');

        $headers = [
            'Kode Inventaris',
            'Kategori',
            'PIC Karyawan',
            'Departemen PIC',
            'Sub Departemen',
            'Merek',
            'Model',
            'Nama / Alias PC',
            'Nomor Seri',
            'Lokasi Aset',
            'Area Aset',
            'Status Penggunaan',
            'Kondisi',
            'Perlu Peremajaan',
            'Tanggal Beli',
            'Kepemilikan',
            'Nilai Perolehan',
            'Processor',
            'RAM',
            'Penyimpanan',
            'VGA',
            'Sistem Operasi',
            'MAC Address',
            'Token QR',
        ];

        $sheet->fromArray([$headers], null, 'A1');
        self::applyHeaderStyle($sheet, 'A1:X1');

        $rowNum = 2;
        foreach ($assets as $a) {
            $sheet->fromArray([[
                $a->kode_inventaris,
                $a->kategori ?: 'PC',
                $a->karyawan?->nama_karyawan ?? 'Belum Ditentukan',
                $a->karyawan?->departemen ?? $a->departemen ?? '-',
                $a->sub_departemen ?: ($a->karyawan?->sub_departemen ?? '-'),
                $a->merek,
                $a->model,
                $a->nama_pc,
                $a->nomor_seri,
                $a->lokasi_perangkat,
                $a->area_aset,
                $a->status_penggunaan ?: ucfirst($a->status_pc),
                $a->kondisi,
                $a->perlu_peremajaan ? 'Ya' : 'Tidak',
                $a->tanggal_beli ? $a->tanggal_beli->format('Y-m-d') : '',
                $a->kepemilikan_aset,
                $a->nilai_perolehan,
                $a->prosesor,
                $a->ram,
                $a->penyimpanan,
                $a->vga,
                $a->sistem_operasi,
                $a->mac_address,
                $a->token_qr,
            ]], null, "A{$rowNum}");
            $rowNum++;
        }

        self::autoFitColumns($sheet, 'A', 'W');

        return self::streamSpreadsheet($spreadsheet, $filename);
    }

    public static function templateAssets(string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Import Aset');

        $headers = [
            'Kategori * (Wajib - PC / Laptop / Lainnya)',
            'PIC Karyawan * (Wajib - Nama Karyawan)',
            'Departemen PIC (Opsional - Otomatis terisi)',
            'Sub Departemen (Opsional - Contoh: STAMPING, PACKING)',
            'Merek * (Wajib - Contoh: Dell, Lenovo, HP, Asus)',
            'Model * (Wajib - Contoh: OptiPlex 7090, ThinkPad E14)',
            'Nama / Alias PC (Opsional - Contoh: PC Accounting)',
            'Nomor Seri (Opsional - SN Unit)',
            'Lokasi Aset * (Wajib - Contoh: Kantor Pusat, Plant 1)',
            'Area Aset (Opsional - Ruangan / Lantai)',
            'Status Penggunaan * (Wajib - Digunakan / Cadangan / Perbaikan)',
            'Kondisi * (Wajib - Baik / Cukup Baik / Rusak Ringan / Rusak Berat)',
            'Perlu Peremajaan (Opsional - Ya / Tidak)',
            'Tanggal Beli * (Wajib - Format: YYYY-MM-DD)',
            'Kepemilikan * (Wajib - Milik Perusahaan / Sewa / Leasing)',
            'Nilai Perolehan * (Wajib - Angka tanpa titik, contoh: 14500000)',
            'Processor (Opsional - Contoh: Intel Core i5 / AMD Ryzen 5)',
            'RAM (Opsional - Contoh: 16 GB)',
            'Penyimpanan (Opsional - Contoh: SSD 512 GB / HDD 1 TB)',
            'VGA (Opsional - Contoh: Intel UHD Graphics)',
            'Sistem Operasi (Opsional - Contoh: Windows 11 Pro 64-bit)',
            'MAC Address (Opsional - Format: 00:1A:2B:3C:4D:5E)',
        ];

        $sampleData = [
            [
                'PC',
                'ADE',
                'PRODUKSI',
                'STAMPING',
                'Dell',
                'OptiPlex 7090',
                'PC Operasional PPIC',
                'SN-DELL-9981',
                'Kantor Pusat',
                'Ruang PPIC Lt. 1',
                'Digunakan',
                'Baik',
                'Tidak',
                '2025-01-10',
                'Milik Perusahaan',
                '14500000',
                'Intel Core i5-11500 @ 2.7GHz',
                '16 GB',
                'SSD 512 GB',
                'Intel UHD Graphics 750',
                'Windows 11 Pro 64-bit',
                '00:1A:2B:3C:4D:5E',
            ],
            [
                'Laptop',
                'AKBAR',
                'ENG',
                '',
                'Lenovo',
                'ThinkPad E14 Gen 4',
                'Laptop Engineering Design',
                'SN-LEN-4412',
                'Kantor Pusat',
                'Ruang Engineering Lt. 2',
                'Digunakan',
                'Baik',
                'Tidak',
                '2025-02-15',
                'Milik Perusahaan',
                '13200000',
                'AMD Ryzen 5 5625U @ 2.3GHz',
                '16 GB',
                'SSD 512 GB',
                'AMD Radeon Graphics',
                'Windows 11 Pro 64-bit',
                'F4:8E:38:12:34:56',
            ],
        ];

        $sheet->fromArray([$headers], null, 'A1');
        self::applyTemplateHeaderStyle($sheet, $headers);

        $rowNum = 2;
        foreach ($sampleData as $row) {
            $sheet->fromArray([$row], null, "A{$rowNum}");
            $rowNum++;
        }

        self::autoFitColumns($sheet, 'A', 'V');

        return self::streamSpreadsheet($spreadsheet, $filename);
    }

    public static function exportPenilaianWp($items, string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Penilaian Kondisi PC WP');

        $headers = [
            'Peringkat (Rank)',
            'Kode Inventaris',
            'Nama Perangkat PC',
            'Departemen',
            'PIC Pengguna',
            'C1: Checksheet Preventif (Rating 1-5)',
            'C2: Frekuensi Kerusakan (Rating 1-5)',
            'C3: Durasi Downtime (Rating 1-5)',
            'C4: Usia Aset (Rating 1-5)',
            'Vektor S',
            'Vektor V (Preferensi WP)',
            'Indeks Kesehatan (%)',
            'Kategori Kondisi',
            'Rekomendasi Tindakan (ISO 55001:2024)',
        ];

        $sheet->fromArray([$headers], null, 'A1');
        self::applyHeaderStyle($sheet, 'A1:N1');

        $rowNum = 2;
        foreach ($items as $item) {
            $sheet->fromArray([[
                $item['rank'],
                $item['kode_inventaris'],
                $item['nama_pc'],
                $item['departemen'],
                $item['karyawan'],
                $item['ratings']['c1'],
                $item['ratings']['c2'],
                $item['ratings']['c3'],
                $item['ratings']['c4'],
                $item['vector_s_formatted'],
                $item['vector_v'],
                $item['health_score'] . '%',
                $item['status']['label'],
                $item['rekomendasi'],
            ]], null, "A{$rowNum}");
            $rowNum++;
        }

        self::autoFitColumns($sheet, 'A', 'N');

        return self::streamSpreadsheet($spreadsheet, $filename);
    }

    public static function templatePreventif(string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Preventif');

        $headers = [
            'Kode PC * (Wajib - Contoh: PC.250520.001)',
            'Tanggal Pelaksanaan * (Wajib - Format: YYYY-MM-DD)',
            'Nama PIC Pengguna (Opsional - Kosongkan jika sesuai data PC)',
            'Departemen (Opsional - Otomatis terisi)',
            'Kondisi Akhir * (Wajib - Normal / Ada Masalah)',
            'Ringkasan Tindakan (Opsional - Pembersihan fisik, Cek jaringan, Update AV, Upgrade)',
            'Kesimpulan / Catatan (Opsional - Catatan teknisi hasil perawatan)',
        ];

        $sampleData = [
            [
                'PC.250520.001',
                '2025-06-15',
                'UMMI',
                'HRD',
                'Normal',
                'Pembersihan fisik, Cek jaringan, Update sistem / AV',
                'Pembersihan heatsink, pergantian thermal paste, OS dan antivirus ter-update normal.',
            ],
            [
                'PC.250520.002',
                '2025-07-20',
                'SEILA',
                'MKT',
                'Normal',
                'Pembersihan fisik, Update sistem / AV',
                'Pembersihan debu casing dan kipas, scan malware bersih, unit siap operasional.',
            ],
        ];

        $sheet->fromArray([$headers], null, 'A1');
        self::applyHeaderStyle($sheet, 'A1:G1');

        $rowNum = 2;
        foreach ($sampleData as $row) {
            $sheet->fromArray([$row], null, "A{$rowNum}");
            $rowNum++;
        }

        self::autoFitColumns($sheet, 'A', 'G');

        return self::streamSpreadsheet($spreadsheet, $filename);
    }
}

