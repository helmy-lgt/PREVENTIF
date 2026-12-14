<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — SIMAIT PT. Mada Wiki Tunggal</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-mwt-icon.png') }}?v=2">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/logo-mwt-icon.png') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-mwt-icon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    </noscript>
    <style>
        :root { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif; color: #0f1b2d; }
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100vh; background: #f3f5f9; -webkit-font-smoothing: antialiased; }
        .split { min-height: 100vh; display: grid; grid-template-columns: 1.05fr 1fr; }

        /* PANEL KIRI — brand */
        .brand-side {
            position: relative; overflow: hidden; color: #fff;
            padding: 48px 56px; display: flex; flex-direction: column; justify-content: space-between;
            background:
                radial-gradient(600px 400px at 15% 10%, rgba(99, 102, 241, .32), transparent 65%),
                radial-gradient(520px 380px at 90% 95%, rgba(13, 148, 136, .2), transparent 65%),
                linear-gradient(145deg, #131926 0%, #1d253d 55%, #242c52 100%);
        }
        .brand-side::before {
            content: ''; position: absolute; inset: 0; opacity: .5; pointer-events: none;
            background-image: radial-gradient(rgba(255, 255, 255, .1) 1px, transparent 1px); background-size: 24px 24px;
            mask-image: linear-gradient(180deg, transparent 5%, #000 70%); -webkit-mask-image: linear-gradient(180deg, transparent 5%, #000 70%);
        }
        .brand-side > * { position: relative; z-index: 1; }
        .brand { display: flex; align-items: center; gap: 14px; }
        .brand img { width: 48px; height: 48px; border-radius: 13px; background: #fff; padding: 3px; object-fit: contain; }
        .brand strong { display: block; font-size: 18px; font-weight: 800; letter-spacing: -.02em; }
        .brand span { font-size: 12.5px; color: #a5b4fc; font-weight: 600; }
        .headline h1 { font-size: 40px; line-height: 1.15; letter-spacing: -.035em; font-weight: 800; margin: 0 0 16px; }
        .headline h1 em { font-style: normal; background: linear-gradient(90deg, #a5b4fc, #5eead4); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
        .headline p { color: #b3c4db; font-size: 15px; line-height: 1.7; max-width: 480px; margin: 0; }
        .features { display: grid; gap: 14px; margin-top: 34px; max-width: 480px; }
        .feature { display: flex; gap: 14px; align-items: flex-start; }
        .feature i { width: 38px; height: 38px; border-radius: 11px; background: rgba(129, 140, 248, .15); border: 1px solid rgba(165, 180, 252, .25); color: #a5b4fc; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .feature strong { display: block; font-size: 14px; margin-bottom: 1px; }
        .feature small { color: #9fb2cb; font-size: 12.5px; }
        .foot { color: #7e93b0; font-size: 12.5px; }

        /* PANEL KANAN — form */
        .form-side { display: flex; align-items: center; justify-content: center; padding: 40px 32px; background: #f6f5f0; }
        .form-box { width: 100%; max-width: 430px; background: #ffffff; padding: 36px 34px; border-radius: 20px; border: 1px solid #e6e3dc; box-shadow: 0 16px 36px -14px rgba(17, 24, 39, .1); }
        .form-box .tag { display: inline-flex; align-items: center; gap: 7px; padding: 5px 12px; border-radius: 999px; background: #eef2ff; color: #4338ca; font-size: 12px; font-weight: 700; }
        .form-box .tag::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: #6366f1; }
        .form-box h2 { font-size: 28px; font-weight: 800; letter-spacing: -.03em; color: #0b1f3a; margin: 16px 0 6px; }
        .sub { color: #6b7a90; font-size: 14px; margin: 0 0 28px; }

        .notice { display: flex; gap: 10px; align-items: center; padding: 12px 14px; border-radius: 12px; margin-bottom: 20px; font-size: 13px; font-weight: 600; background: #e8f8f1; border: 1px solid #b7ebd3; color: #046c4e; }
        .notice.err { background: #fff0f3; border-color: #fbc3cf; color: #9f1239; }

        .field { margin-bottom: 18px; }
        .field label { display: block; font-size: 12.5px; font-weight: 650; color: #364559; margin-bottom: 7px; }
        .input { position: relative; }
        .input svg { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #98a4b6; }
        .input input {
            width: 100%; height: 48px; padding: 0 14px 0 44px; font: inherit; font-size: 14px; color: #0f1b2d;
            border: 1px solid #d3dbe7; border-radius: 12px; background: #fff; outline: none; transition: border-color .15s, box-shadow .15s;
        }
        .input input::placeholder { color: #a3aebf; }
        .input input:focus { border-color: #6366f1; box-shadow: 0 0 0 4px rgba(79, 70, 229, .16); }
        .row { display: flex; align-items: center; justify-content: space-between; margin: 4px 0 22px; }
        .check { display: flex; align-items: center; gap: 9px; font-size: 13px; color: #4a5a70; cursor: pointer; margin: 0; font-weight: 500; }
        .check input { width: 17px; height: 17px; accent-color: #4f46e5; margin: 0; }
        .submit {
            width: 100%; height: 50px; border: 0; border-radius: 12px; cursor: pointer; font: inherit; font-size: 15px; font-weight: 700; color: #fff;
            background: linear-gradient(180deg, #4f46e5, #4338ca); box-shadow: 0 10px 22px -8px rgba(79, 70, 229, .5);
            display: flex; align-items: center; justify-content: center; gap: 9px; transition: transform .15s, box-shadow .15s;
        }
        .submit:hover { transform: translateY(-1px); box-shadow: 0 14px 26px -8px rgba(79, 70, 229, .58); }

        .demo { margin-top: 28px; padding-top: 22px; border-top: 1px dashed #e6e3dc; }
        .demo small { display: block; color: #8b98ac; font-size: 11.5px; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; margin-bottom: 10px; }
        .chips { display: flex; gap: 8px; flex-wrap: wrap; }
        .chip { border: 1px solid #d6dde8; background: #fff; color: #364559; font: inherit; font-size: 12.5px; font-weight: 600; padding: 8px 13px; border-radius: 10px; cursor: pointer; transition: all .15s; }
        .chip:hover { border-color: #6366f1; color: #4338ca; background: #eef2ff; }

        @media (max-width: 960px) {
            .split { grid-template-columns: 1fr; }
            .brand-side { padding: 32px 26px; gap: 28px; }
            .headline h1 { font-size: 30px; }
            .features { display: none; }
        }
    </style>
</head>
<body>
<div class="split">
    <section class="brand-side">
        <div class="brand">
            <img src="{{ asset('images/mada-wikri-tunggal-logo.jpg') }}" alt="Logo PT. Mada Wiki Tunggal">
            <div><strong>SIMAIT</strong><span>PT. Mada Wiki Tunggal</span></div>
        </div>

        <div class="headline">
            <h1>Kelola aset IT &amp; <em>pemeliharaan preventif</em> dalam satu platform.</h1>
            <p>Inventarisasi perangkat, penjadwalan pemeliharaan tahunan, checksheet terstandar, dan validasi digital berbasis QR Code — rapi, terukur, dan terdokumentasi.</p>
            <div class="features">
                <div class="feature"><i><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2.5"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg></i><div><strong>Inventaris &amp; label QR</strong><small>Spesifikasi PC, PIC karyawan, dan pelacakan QR</small></div></div>
                <div class="feature"><i><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg></i><div><strong>Checksheet 21 butir pemeriksaan</strong><small>Hardware &amp; software lengkap dengan foto bukti</small></div></div>
                <div class="feature"><i><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg></i><div><strong>Validasi berjenjang</strong><small>Karyawan &amp; Kepala Bagian IT dengan jejak audit pemindaian</small></div></div>
            </div>
        </div>

        <div class="foot">© {{ date('Y') }} PT. Mada Wiki Tunggal — Sistem Informasi Manajemen Aset IT</div>
    </section>

    <section class="form-side">
        <div class="form-box">
            <span class="tag">Portal internal IT</span>
            <h2>Masuk ke SIMAIT</h2>
            <p class="sub">Gunakan akun Administrator, Koor IT, atau Teknisi IT untuk melanjutkan.</p>

            @if(session('success'))<div class="notice">✓ {{ session('success') }}</div>@endif
            @if($errors->any())<div class="notice err">⚠ {{ $errors->first() }}</div>@endif

            <form method="post" action="{{ route('login.process') }}">
                @csrf
                <div class="field">
                    <label for="username">Username</label>
                    <div class="input">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <input id="username" name="username" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" required>
                    </div>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <div class="input">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <input id="password" type="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>
                    </div>
                </div>
                <div class="row">
                    <label class="check"><input type="checkbox" name="remember"> Ingat saya di perangkat ini</label>
                </div>
                <button class="submit" type="submit">Masuk ke dashboard <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></button>
            </form>

            <div class="demo">
                <small>Akses cepat akun demo</small>
                <div class="chips">
                    <button type="button" class="chip" onclick="fill('admin','admin123')">Admin</button>
                    <button type="button" class="chip" onclick="fill('ketua_it','ketua123')">Koor IT</button>
                    <button type="button" class="chip" onclick="fill('teknisi1','teknisi123')">Teknisi IT</button>
                </div>
            </div>
        </div>
    </section>
</div>
<script>
function fill(u, p) { document.getElementById('username').value = u; document.getElementById('password').value = p; }
window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
        window.location.reload();
    }
});
</script>
</body>
</html>
