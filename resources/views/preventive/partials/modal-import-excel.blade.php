{{-- Modal Import Riwayat Preventif Excel --}}
<div class="modal" id="modalImportPreventif" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.55);backdrop-filter:blur(3px);z-index:9999;align-items:center;justify-content:center;padding:16px">
    <div class="modal-dialog" style="background:#ffffff;border-radius:16px;max-width:540px;width:100%;box-shadow:0 25px 50px -12px rgba(15,23,42,0.3);overflow:hidden;border:1px solid #cbd5e1;animation:modalZoomIn 0.18s ease-out">
        <div style="padding:18px 22px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;background:#f8fafc">
            <div style="display:flex;align-items:center;gap:10px">
                <div style="width:38px;height:38px;border-radius:10px;background:var(--brand-soft);color:var(--brand-600);display:flex;align-items:center;justify-content:center;flex-shrink:0">
                    <x-icon name="upload" :size="20" />
                </div>
                <div>
                    <h3 style="margin:0;font-size:16px;font-weight:700;color:#0f172a">Import Riwayat Preventif (Excel)</h3>
                    <p style="margin:2px 0 0;font-size:12px;color:#64748b">Masukkan rekapan data pemeliharaan lama ke sistem</p>
                </div>
            </div>
            <button type="button" onclick="closeImportPreventifModal()" style="background:none;border:none;cursor:pointer;font-size:22px;color:#94a3b8;line-height:1">&times;</button>
        </div>

        <form method="post" action="{{ route('preventive.excel.import') }}" enctype="multipart/form-data" style="padding:22px">
            @csrf

            {{-- Info & Unduh Template --}}
            <div style="background:var(--brand-soft);border:1px solid var(--brand-200);border-radius:10px;padding:12px 14px;margin-bottom:18px">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px">
                    <div>
                        <div style="font-weight:700;font-size:13px;color:var(--brand-700);margin-bottom:3px">Format File Excel</div>
                        <p style="margin:0;font-size:12px;color:var(--brand);line-height:1.45">
                            Gunakan template resmi agar data langsung tersinkronisasi otomatis dengan Data Aset &amp; Master Karyawan.
                        </p>
                    </div>
                    <a href="{{ route('preventive.excel.template') }}" class="btn btn-sm btn-outline" style="background:#fff;border-color:var(--brand-200);color:var(--brand);white-space:nowrap;font-size:11.5px;padding:5px 10px">
                        <x-icon name="download" :size="13" /> Unduh Template
                    </a>
                </div>
            </div>

            {{-- Panduan Kolom --}}
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;margin-bottom:18px;font-size:12px;color:#475569">
                <strong style="color:#0f172a;display:block;margin-bottom:6px">Ketentuan Data yang Di-import:</strong>
                <ul style="margin:0;padding-left:18px;line-height:1.55">
                    <li><strong>Kode PC:</strong> Harus terdaftar di Data Aset (misal: <code class="mono" style="background:#e2e8f0;padding:1px 5px;border-radius:4px">PC.250520.001</code>).</li>
                    <li><strong>Tanggal Pelaksanaan:</strong> Format <code class="mono">YYYY-MM-DD</code> (contoh: <code class="mono">2025-05-15</code>).</li>
                    <li><strong>PIC Pengguna &amp; Dept:</strong> Opsional (otomatis terisi dari pemegang PC jika dikosongkan).</li>
                    <li><strong>Status:</strong> Riwayat yang di-import otomatis berstatus <strong>Selesai</strong> dan terhubung ke grafik kesehatan PC.</li>
                </ul>
            </div>

            {{-- Input File --}}
            <div class="field" style="margin-bottom:18px">
                <label style="font-weight:600;font-size:13px;color:#0f172a;margin-bottom:6px;display:block">
                    Pilih File Excel / CSV <span style="color:#ef4444">*</span>
                </label>
                <input type="file" name="berkas" accept=".xlsx,.xls,.csv" required style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:9px;font-size:13px;background:#ffffff">
                <small style="color:#64748b;font-size:11.5px;margin-top:4px;display:block">Format didukung: .xlsx, .xls, atau .csv (Maksimal 10 MB)</small>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:20px;border-top:1px solid #f1f5f9;padding-top:16px">
                <button type="button" class="btn btn-outline" onclick="closeImportPreventifModal()" style="padding:8px 16px;font-size:13px">Batal</button>
                <button type="submit" class="btn" style="padding:8px 18px;font-size:13px;font-weight:600">
                    <x-icon name="check-circle" :size="15" /> Unggah &amp; Proses Import
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openImportPreventifModal() {
    const m = document.getElementById('modalImportPreventif');
    if (m) {
        m.style.display = 'flex';
    }
}
function closeImportPreventifModal() {
    const m = document.getElementById('modalImportPreventif');
    if (m) {
        m.style.display = 'none';
    }
}
// Tutup jika klik backdrop
document.addEventListener('click', function(e) {
    const m = document.getElementById('modalImportPreventif');
    if (m && e.target === m) {
        closeImportPreventifModal();
    }
});
</script>

