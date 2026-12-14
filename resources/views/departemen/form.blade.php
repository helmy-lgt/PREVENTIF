@extends('layouts.app')

@section('content')
<div style="max-width:540px;margin:20px auto;background:#ffffff;border-radius:22px;padding:28px 30px 24px;box-shadow:0 20px 40px -15px rgba(15,23,42,0.12),0 0 0 1px rgba(15,23,42,0.06)">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px">
        <h3 style="margin:0;font-size:20px;font-weight:800;color:#0f172a;letter-spacing:-0.02em;display:flex;align-items:center;gap:10px">
            <x-icon name="building" :size="22" style="color:#0f172a" />
            <span>{{ $departemen->exists ? 'Edit Data Departemen' : 'Tambah Departemen Baru' }}</span>
        </h3>
        <a href="{{ route('departemen.index') }}" style="width:38px;height:38px;border-radius:50%;background:#f1f5f9;border:none;display:inline-flex;align-items:center;justify-content:center;color:#334155;text-decoration:none">
            <x-icon name="x" :size="18" />
        </a>
    </div>

    <form method="post" action="{{ $departemen->exists ? route('departemen.update', $departemen) : route('departemen.store') }}">
        @csrf
        @if($departemen->exists) @method('PUT') @endif

        <div style="margin-bottom:20px">
            <label style="display:block;font-size:13.5px;font-weight:700;color:#0f172a;margin-bottom:8px">
                Nama Departemen <span style="color:#ef4444">*</span>
            </label>
            <input
                type="text"
                name="nama_departemen"
                value="{{ old('nama_departemen', $departemen->nama_departemen) }}"
                placeholder="Contoh: INFORMATION TECHNOLOGY, PRODUKSI, HRD"
                style="width:100%;height:48px;padding:0 18px;border:1.5px solid #cbd5e1;border-radius:16px;font-size:14px;color:#0f172a;background:#fff;outline:none"
                required>
        </div>

        <div style="margin-bottom:20px">
            <label style="display:block;font-size:13.5px;font-weight:700;color:#0f172a;margin-bottom:8px">
                Kode Singkatan (2-5 Karakter) <span style="color:#ef4444">*</span>
            </label>
            <input
                type="text"
                name="kode_departemen"
                maxlength="10"
                value="{{ old('kode_departemen', $departemen->kode_departemen) }}"
                placeholder="CONTOH: IT, PROD, HRD"
                style="width:100%;height:48px;padding:0 18px;border:1.5px solid #cbd5e1;border-radius:16px;font-size:14px;font-family:'JetBrains Mono',monospace;letter-spacing:0.06em;text-transform:uppercase;color:#0f172a;background:#fff;outline:none"
                required>
            <div style="font-size:12.5px;color:#64748b;margin-top:7px">
                Kode singkatan digunakan sebagai pengenal unik pada sistem dan kode aset.
            </div>
        </div>

        <div style="margin-bottom:26px">
            <label style="display:block;font-size:13.5px;font-weight:700;color:#0f172a;margin-bottom:8px">
                Sub Departemen Awal <span style="font-weight:400;color:#64748b">(Opsional, pisahkan koma)</span>
            </label>
            <input
                type="text"
                name="sub_departemen"
                value="{{ old('sub_departemen', $departemen->keterangan) }}"
                placeholder="Contoh: STAMPING, WELDING, MACHINING"
                style="width:100%;height:48px;padding:0 18px;border:1.5px solid #cbd5e1;border-radius:16px;font-size:14px;color:#0f172a;background:#fff;outline:none">
            <div style="font-size:12.5px;color:#64748b;margin-top:7px">
                Jika departemen memiliki beberapa bagian cabang operasional.
            </div>
        </div>

        <div style="border-top:1px solid #f1f5f9;padding-top:18px;display:flex;align-items:center;justify-content:flex-end;gap:12px">
            <a
                href="{{ route('departemen.index') }}"
                style="background:#ffffff;color:#0f172a;border:1.5px solid #cbd5e1;border-radius:14px;height:46px;padding:0 24px;font-size:14px;font-weight:700;display:inline-flex;align-items:center;text-decoration:none">
                Batal
            </a>
            <button
                type="submit"
                style="background:var(--brand-600);color:#ffffff;border:none;border-radius:14px;height:46px;padding:0 24px;font-size:14px;font-weight:700;display:inline-flex;align-items:center;gap:10px;cursor:pointer;box-shadow:0 4px 12px rgba(79,70,229,0.24)">
                <x-icon name="save" :size="17" />
                <span>Simpan Departemen</span>
            </button>
        </div>
    </form>
</div>
@endsection

