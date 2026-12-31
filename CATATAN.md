# Catatan pekerjaan tertunda

## Tiket kerusakan harus tersambung ke tiket sim-mwt (ditunda, 31 Des 2026)

Temuan "ada masalah" pada checksheet sekarang hanya membuat tiket di `data_kerusakan` milik PREVENTIF.
Seharusnya tersambung ke tiket masalah sim-mwt. **Jangan dikerjakan sampai diminta.**

- Calon tujuan di sim-mwt: tabel `ticket` beserta `ticket_jenis`, `ticket_sub_jenis`, `ticket_level`, `ticket_progress`
  (database `db_simmwt`; alur modulnya belum dipelajari).
- Perlu diputuskan: jenis/level tiket, pelapor dan penerima, satu atau dua arah, nasib tiket lokal.
- Isu: https://github.com/helmy-lgt/PREVENTIF/issues/6

## Kekurangan lain (sudah jadi isu upstream)

| Isu | Isi |
|---|---|
| [#1](https://github.com/helmy-lgt/PREVENTIF/issues/1) | Dashboard SLA 0% bila jadwal berpindah tahun |
| [#2](https://github.com/helmy-lgt/PREVENTIF/issues/2) | Status aset tetap "Perlu Perbaikan" setelah tiket selesai |
| [#3](https://github.com/helmy-lgt/PREVENTIF/issues/3) | Kartu "Tidak Aktif" ikut menghitung aset bermasalah |
| [#4](https://github.com/helmy-lgt/PREVENTIF/issues/4) | Test suite gagal (SQLite dan MariaDB) |
| [#5](https://github.com/helmy-lgt/PREVENTIF/issues/5) | Tanggal berbahasa Inggris |
| [#7](https://github.com/helmy-lgt/PREVENTIF/issues/7) | Master Karyawan dan Import Excel masih hanya lokal |

Temuan keamanan sengaja tidak ditulis di sini maupun di isu publik.
