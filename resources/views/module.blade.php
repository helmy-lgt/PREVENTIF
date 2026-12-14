@extends('layouts.app')
@section('content')
<div class="card" style="min-height:420px"><div style="display:flex;justify-content:space-between;align-items:flex-start;gap:20px"><div><p class="muted">SIMAIT / Modul</p><h1 style="font-size:28px;margin-bottom:8px">{{ $title }}</h1><p class="muted">{{ $description }}</p></div><a class="btn" href="{{ route('dashboard') }}">← Kembali ke Dashboard</a></div><div style="margin-top:38px;border:1px dashed #cbd8e5;border-radius:12px;padding:34px;text-align:center;color:#8191a5"><div style="font-size:35px;margin-bottom:12px">◈</div><h3 style="color:#273b55">Halaman {{ $title }}</h3><p>Modul ini sudah terhubung ke navigasi SIMAIT dan siap dikembangkan dengan data database.</p></div></div>
@endsection
