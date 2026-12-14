@extends('layouts.app')

@section('content')
@php
    $u = auth()->user();
    $homeUrl = $u ? $u->defaultHomeRoute() : route('login');
@endphp

<div style="max-width:560px;margin:48px auto;text-align:center;background:#ffffff;border:1px solid var(--line);border-radius:20px;padding:38px 30px;box-shadow:var(--shadow-sm)">
    <div style="width:62px;height:62px;border-radius:16px;background:#fef2f2;border:1px solid #fecaca;color:#dc2626;display:inline-flex;align-items:center;justify-content:center;margin-bottom:16px">
        <x-icon name="lock" :size="28" />
    </div>
    <div style="font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#dc2626;margin-bottom:6px">
        Akses Dibatasi (403)
    </div>
    <h2 style="margin:0 0 10px;font-size:22px;font-weight:800;color:#0f172a;letter-spacing:-.02em">
        Anda tidak memiliki izin ke halaman ini
    </h2>
    <p style="margin:0 0 22px;font-size:13.5px;color:#64748b;line-height:1.6">
        Peran aktif Anda saat ini adalah <strong>{{ $u ? $u->roleLabel() : 'Pengguna' }}</strong>. Hubungi <strong>Administrator</strong> apabila Anda membutuhkan pembukaan hak akses untuk fitur ini.
    </p>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : $homeUrl }}" class="btn btn-outline">
            <x-icon name="arrow-left" :size="15" />
            <span>Kembali</span>
        </a>
        <a href="{{ $homeUrl }}" class="btn">
            <x-icon name="dashboard" :size="15" />
            <span>Ke Halaman Utama</span>
        </a>
    </div>
</div>
@endsection
