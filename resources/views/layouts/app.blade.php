<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $pageTitle ?? 'SIMAIT' }} — PT. Mada Wiki Tunggal</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-mwt-icon.png') }}?v=2">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/logo-mwt-icon.png') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-mwt-icon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    </noscript>
    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem('simaitTheme');
                document.documentElement.setAttribute('data-theme', savedTheme === 'dark' ? 'dark' : 'light');
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('css/simait.css') }}?v={{ @filemtime(public_path('css/simait.css')) }}">
</head>
<body>
@php
    $u = auth()->user();
    $isActive = fn (string ...$patterns) => request()->is(...$patterns) ? 'active' : '';
@endphp
<div class="app" id="appShell">
    @auth
    <div class="sidebar-overlay" onclick="toggleSidebar()"></div>

    <aside class="sidebar">
        <a class="sidebar-brand" href="{{ route('dashboard') }}">
            <img src="{{ asset('images/mada-wikri-tunggal-logo.jpg') }}" alt="Logo">
            <div class="brand-text"><strong>SIMAIT</strong><span>PT. Mada Wiki Tunggal</span></div>
        </a>

        <div class="sidebar-scroll">
            @if($u && $u->canAccess('dashboard.view'))
                <div class="nav-label">Utama</div>
                <a class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" title="Dashboard">
                    <x-icon name="dashboard" /><span>Dashboard</span>
                </a>
            @endif

            @php
                $canAssetView = $u && $u->canAccess('assets.view');
                $canKerusakanView = $u && $u->canAccess('kerusakan.view');
                $canPrevJadwal = $u && $u->canAccess('preventive.jadwal');
                $canPrevCheck = $u && $u->canAccess('preventive.checklist');
                $canPrevMenu = $canPrevJadwal || $canPrevCheck;
                $canValKoor = $u && $u->canAccess('validasi.ketua');
                $canQrScan = $u && $u->canAccess('qr.scan');
                $canValidasiMenu = $canValKoor || $canQrScan;
                $canOperationalMenu = $canAssetView || $canKerusakanView || $canPrevMenu || $canValidasiMenu;

                $canMasterKaryawan = $u && $u->canAccess('master.karyawan');
                $canMasterDept = $u && $u->canAccess('master.departemen');
                $canTemplatePm = $u && ($u->canAccess('preventive.jadwal') || $u->canAccess('settings.manage'));
                $canMasterMenu = $canMasterKaryawan || $canMasterDept || $canTemplatePm;

                $canSettings = $u && $u->canAccess('settings.manage');

                $sidebarAssetKategori = $activeKategori
                    ?? (isset($asset) && $asset instanceof \App\Models\DataPc ? ($asset->kategori ?: 'PC') : null)
                    ?? request('kategori');
                $isAssetsMenu = request()->routeIs('assets.*');
                $isPcNav = $isAssetsMenu && strcasecmp((string) $sidebarAssetKategori, 'PC') === 0;
                $isLaptopNav = $isAssetsMenu && strcasecmp((string) $sidebarAssetKategori, 'Laptop') === 0;
            @endphp

            @if($canOperationalMenu)
                <div class="nav-label">Operasional</div>

                @if($canAssetView)
                    <details class="nav-group" {{ $isAssetsMenu ? 'open' : '' }}>
                        <summary title="Data Aset">
                            <x-icon name="monitor" /><span>Data Aset</span>
                            <x-icon name="chevron-right" :size="15" class="chev" />
                        </summary>
                        <div class="nav-sub">
                            <a class="nav-item {{ $isPcNav ? 'active' : '' }}" href="{{ route('assets.index', ['kategori' => 'PC']) }}"><i class="nav-dot"></i><span>PC</span></a>
                            <a class="nav-item {{ $isLaptopNav ? 'active' : '' }}" href="{{ route('assets.index', ['kategori' => 'Laptop']) }}"><i class="nav-dot"></i><span>Laptop</span></a>
                        </div>
                    </details>
                @endif

                @if($canKerusakanView)
                    <a class="nav-item {{ request()->routeIs('kerusakan.*') ? 'active' : '' }}" href="{{ route('kerusakan.index') }}" title="Data Kerusakan">
                        <x-icon name="alert-circle" /><span>Data Kerusakan</span>
                    </a>
                @endif

                @if($canPrevMenu)
                    <details class="nav-group" {{ request()->is('preventive/*') ? 'open' : '' }}>
                        <summary title="Pemeliharaan Preventif">
                            <x-icon name="calendar-check" /><span>Pemeliharaan Preventif</span>
                            <x-icon name="chevron-right" :size="15" class="chev" />
                        </summary>
                        <div class="nav-sub">
                            @if($canPrevJadwal)
                                <a class="nav-item {{ $isActive('preventive/jadwal*') }}" href="{{ route('preventive.page', ['page' => 'jadwal']) }}"><i class="nav-dot"></i><span>Jadwal Preventif</span></a>
                            @endif
                            @if($canPrevCheck)
                                <a class="nav-item {{ $isActive('preventive/checklist*', 'preventive/formulir*') }}" href="{{ route('preventive.page', ['page' => 'checklist']) }}"><i class="nav-dot"></i><span>Checklist Pemeriksaan</span></a>
                            @endif
                            @if($canPrevJadwal)
                                <a class="nav-item {{ $isActive('preventive/reschedule*') }}" href="{{ route('preventive.page', ['page' => 'reschedule']) }}"><i class="nav-dot"></i><span>Riwayat Penjadwalan</span></a>
                            @endif
                        </div>
                    </details>
                @endif

                @if($canValidasiMenu)
                    <details class="nav-group" {{ request()->is('validasi/*', 'qr/*') ? 'open' : '' }}>
                        <summary title="Validasi Preventif">
                            <x-icon name="shield-check" /><span>Validasi Preventif</span>
                            <x-icon name="chevron-right" :size="15" class="chev" />
                        </summary>
                        <div class="nav-sub">
                            @if($canValKoor)
                                <a class="nav-item {{ $isActive('validasi/validasi-ketua*') }}" href="{{ route('validation.page', ['page' => 'validasi-ketua']) }}"><i class="nav-dot"></i><span>Validasi Koor IT</span></a>
                            @endif
                            @if($canQrScan)
                                <a class="nav-item {{ $isActive('validasi/pemindaian-qr*', 'qr/*') }}" href="{{ route('validation.page', ['page' => 'pemindaian-qr']) }}"><i class="nav-dot"></i><span>Riwayat Pemindaian QR</span></a>
                            @endif
                        </div>
                    </details>
                @endif
            @endif

            @if($canMasterMenu)
                <div class="nav-label">Master Data</div>
                <details class="nav-group" {{ request()->routeIs('karyawan.*', 'departemen.*', 'template-pm.*') ? 'open' : '' }}>
                    <summary title="Master">
                        <x-icon name="layers" /><span>Master</span>
                        <x-icon name="chevron-right" :size="15" class="chev" />
                    </summary>
                    <div class="nav-sub">
                        @if($canMasterKaryawan)
                            <a class="nav-item {{ request()->routeIs('karyawan.*') ? 'active' : '' }}" href="{{ route('karyawan.index') }}"><i class="nav-dot"></i><span>Karyawan</span></a>
                        @endif
                        @if($canMasterDept)
                            <a class="nav-item {{ request()->routeIs('departemen.*') ? 'active' : '' }}" href="{{ route('departemen.index') }}"><i class="nav-dot"></i><span>Departemen</span></a>
                        @endif
                        @if($canTemplatePm)
                            <a class="nav-item {{ request()->routeIs('template-pm.*') ? 'active' : '' }}" href="{{ route('template-pm.index') }}"><i class="nav-dot"></i><span>Template PM</span></a>
                        @endif
                    </div>
                </details>
            @endif

            @if($canSettings)
                <div class="nav-label">Sistem</div>
                <a class="nav-item {{ request()->routeIs('settings*') ? 'active' : '' }}" href="{{ route('settings') }}" title="Pengaturan">
                    <x-icon name="settings" /><span>Pengaturan</span>
                </a>
            @endif
        </div>

        <div class="sidebar-foot">
            <div class="user-card-wrap" id="userCardWrap">
                <div class="user-popover" id="userPopover">
                    <div class="up-head">
                        <div class="up-head-name">{{ $u->name ?? 'Tamu Verifikasi QR' }}</div>
                        <div class="up-head-meta">{{ $u ? ('@' . $u->username . ' · ' . $u->email) : 'Akses Publik Pemindaian QR' }}</div>
                        <div class="up-head-badges">
                            <span class="uc-role-pill">
                                <span style="width:6px;height:6px;border-radius:50%;background:var(--brand-500);display:inline-block"></span>
                                {{ $u ? $u->roleLabel() : 'Tamu QR' }}
                            </span>
                            <span class="badge badge-neutral plain" style="font-size:10px;padding:2px 7px">Sesi Aktif</span>
                        </div>
                    </div>
                    @auth
                        @if($u && $u->canAccess('settings.manage'))
                            <a class="up-item" href="{{ route('settings') }}">
                                <x-icon name="settings" :size="16" />
                                <span>Pengaturan &amp; Hak Akses</span>
                            </a>
                        @endif
                        @if($u && $u->canAccess('qr.scan'))
                            <a class="up-item" href="{{ route('validation.page', ['page' => 'pemindaian-qr']) }}">
                                <x-icon name="shield-check" :size="16" />
                                <span>Log Pemindaian QR</span>
                            </a>
                        @endif
                        @if(($u && $u->canAccess('settings.manage')) || ($u && $u->canAccess('qr.scan')))
                            <div class="up-divider"></div>
                        @endif
                        <form method="post" action="{{ route('logout') }}" style="margin:0">
                            @csrf
                            <button class="up-item danger" type="submit">
                                <x-icon name="log-out" :size="16" />
                                <span>Keluar dari Sistem</span>
                            </button>
                        </form>
                    @else
                        <a class="up-item" href="{{ route('login') }}">
                            <x-icon name="user" :size="16" />
                            <span>Masuk ke Sistem</span>
                        </a>
                    @endauth
                </div>

                <button type="button" class="user-card" onclick="toggleUserMenu()" title="Profil & Menu Akun">
                    <span class="uc-avatar-box">
                        <x-avatar :name="$u->name ?? 'Tamu QR'" :size="40" />
                        <span class="uc-status-dot"></span>
                    </span>
                    <div class="uc-text">
                        <strong>{{ $u->name ?? 'Tamu Verifikasi QR' }}</strong>
                        <span class="uc-role-pill">{{ $u ? $u->roleLabel() : 'Akses Publik QR' }}</span>
                    </div>
                    <x-icon name="chevron-right" :size="16" class="uc-chev" />
                </button>
            </div>
        </div>
    </aside>
    @endauth

    <section class="main" style="{{ !auth()->check() ? 'margin-left:0;max-width:920px;margin:0 auto;width:100%;padding:20px 16px' : '' }}">
        <header class="topbar">
            @auth
                <div class="topbar-left">
                    <button class="icon-btn" type="button" onclick="toggleSidebar()" title="Buka / tutup menu" style="width:40px;height:40px;border-radius:11px"><x-icon name="menu" /></button>
                    @if($u && $u->canAccess('assets.view'))
                        <form class="search-box" action="{{ route('assets.index') }}" method="get">
                            <x-icon name="search" :size="16" />
                            <input id="globalSearchInput" type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode aset, perangkat, PIC, atau departemen…" autocomplete="off">
                            <span class="kbd">/</span>
                        </form>
                    @endif
                </div>
            @else
                <div class="topbar-left" style="display:flex;align-items:center;gap:12px">
                    <img src="{{ asset('images/mada-wikri-tunggal-logo.jpg') }}" alt="Logo" style="height:34px;border-radius:6px">
                    <div>
                        <strong style="font-size:14px;color:#0f172a;display:block;line-height:1.2">PT. Mada Wiki Tunggal</strong>
                        <small style="color:#64748b;font-size:11.5px">SIMAIT &middot; Konfirmasi &amp; Verifikasi QR</small>
                    </div>
                </div>
            @endauth
            <div class="topbar-right">
                <span class="date-chip"><x-icon name="calendar" :size="15" />{{ now()->translatedFormat('l, d F Y') }}</span>
                @auth
                    @php
                        $notifs = \App\Support\NotificationService::getNotifications();
                        $unreadCount = count($notifs);
                    @endphp
                    <div class="notif-wrap" id="notifWrap">
                        <button type="button" class="notif-bell-btn" onclick="toggleNotifDropdown()" title="Notifikasi Sistem">
                            <x-icon name="bell" :size="18" />
                            @if($unreadCount > 0)
                                <span class="notif-badge-count">{{ $unreadCount }}</span>
                            @endif
                        </button>
                        <div class="notif-dropdown" id="notifDropdown">
                            <div class="notif-head">
                                <h4>Notifikasi Sistem</h4>
                                @if($unreadCount > 0)
                                    <span class="badge badge-danger plain">{{ $unreadCount }} Perhatian</span>
                                @else
                                    <span class="badge badge-success plain">Semua Beres</span>
                                @endif
                            </div>
                            <div class="notif-body">
                                @forelse($notifs as $n)
                                    <a class="notif-item" href="{{ $n['link'] }}">
                                        <div class="notif-icon {{ $n['type'] }}">
                                            <x-icon :name="$n['icon']" :size="16" />
                                        </div>
                                        <div class="notif-item-text">
                                            <div class="notif-item-title">{{ $n['title'] }}</div>
                                            <div class="notif-item-sub">{{ $n['desc'] }}</div>
                                        </div>
                                    </a>
                                @empty
                                    <div class="notif-empty">
                                        <x-icon name="check-circle" :size="24" style="color:#059669;margin-bottom:6px" />
                                        <div>Tidak ada notifikasi mendesak saat ini.</div>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endauth
                <button type="button" id="themeToggleBtn" class="theme-toggle-btn" onclick="toggleTheme()" title="Ganti ke Tema Gelap" aria-label="Ganti Tema Terang atau Gelap" aria-pressed="false">
                    <span class="theme-ico-moon"><x-icon name="moon" :size="18" /></span>
                    <span class="theme-ico-sun"><x-icon name="sun" :size="18" /></span>
                </button>
                @guest
                    <a class="btn btn-sm" href="{{ route('login') }}">Masuk</a>
                @endguest
            </div>
        </header>

        <main class="content">
            @if(session('success'))
                <div class="alert"><x-icon name="check-circle" /><span>{{ session('success') }}</span></div>
            @endif
            @if(session('info'))
                <div class="alert alert-info"><x-icon name="info" /><span>{{ session('info') }}</span></div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning"><x-icon name="alert-circle" /><span>{{ session('warning') }}</span></div>
            @endif
            @if(session('error'))
                <div class="alert alert-error"><x-icon name="alert-circle" /><span>{{ session('error') }}</span></div>
            @endif
            @if($errors->any())
                <div class="alert alert-error"><x-icon name="alert-circle" /><span>{{ $errors->first() }}</span></div>
            @endif
            @yield('content')
        </main>
    </section>
</div>

{{-- Global Custom Confirm & Alert Modal Pop-up --}}
<div id="simaitConfirmModal" class="confirm-modal-backdrop" onclick="if(event.target === this) closeSimaitConfirm()">
    <div class="confirm-modal-box">
        <div id="simaitConfirmIcon" class="confirm-modal-icon">
            <x-icon name="trash" :size="24" />
        </div>
        <h3 id="simaitConfirmTitle" class="confirm-modal-title">Konfirmasi Tindakan</h3>
        <p id="simaitConfirmMsg" class="confirm-modal-msg">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
        <div id="simaitConfirmActions" class="confirm-modal-actions">
            <button type="button" id="simaitCancelBtn" class="btn btn-outline" onclick="closeSimaitConfirm()">Batal</button>
            <button type="button" id="simaitConfirmBtn" class="btn btn-danger">Ya, Lanjutkan</button>
        </div>
    </div>
</div>

<script>
const shell = document.getElementById('appShell');
const isMobile = () => window.matchMedia('(max-width: 900px)').matches;
function toggleSidebar() {
    if (isMobile()) { shell.classList.toggle('sidebar-open'); return; }
    shell.classList.toggle('sidebar-collapsed');
    localStorage.setItem('simaitSidebar', shell.classList.contains('sidebar-collapsed') ? 'hidden' : 'shown');
}
if (!isMobile() && localStorage.getItem('simaitSidebar') === 'hidden') shell.classList.add('sidebar-collapsed');
const themeToggleBtn = document.getElementById('themeToggleBtn');
function syncThemeToggleUi(theme) {
    if (!themeToggleBtn) return;
    const isDark = theme === 'dark';
    themeToggleBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    themeToggleBtn.setAttribute('title', isDark ? 'Ganti ke Tema Terang' : 'Ganti ke Tema Gelap');
}
let _themeSwitchTimer = null;
let _themeBusy = false;
function applyThemeState(next) {
    document.documentElement.setAttribute('data-theme', next);
    try { localStorage.setItem('simaitTheme', next); } catch (e) {}
    syncThemeToggleUi(next);
}
function toggleTheme() {
    if (_themeBusy) return;
    const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    const next = current === 'dark' ? 'light' : 'dark';
    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!reduceMotion && typeof document.startViewTransition === 'function') {
        _themeBusy = true;
        document.documentElement.classList.add('theme-vt-active');
        try {
            const vt = document.startViewTransition(() => {
                applyThemeState(next);
            });
            const cleanup = () => {
                document.documentElement.classList.remove('theme-vt-active');
                _themeBusy = false;
            };
            vt.finished.then(cleanup, cleanup);
            return;
        } catch (err) {
            document.documentElement.classList.remove('theme-vt-active');
            _themeBusy = false;
        }
    }

    document.documentElement.classList.add('theme-switching');
    applyThemeState(next);
    clearTimeout(_themeSwitchTimer);
    _themeSwitchTimer = setTimeout(() => {
        document.documentElement.classList.remove('theme-switching');
    }, 300);
}
syncThemeToggleUi(document.documentElement.getAttribute('data-theme') || 'light');
function toggleNotifDropdown() {
    document.getElementById('notifDropdown')?.classList.toggle('open');
}
function toggleUserMenu() {
    document.getElementById('userCardWrap')?.classList.toggle('open');
}
document.addEventListener('click', e => {
    const wrap = document.getElementById('notifWrap');
    if (wrap && !wrap.contains(e.target)) {
        document.getElementById('notifDropdown')?.classList.remove('open');
    }
    const uWrap = document.getElementById('userCardWrap');
    if (uWrap && !uWrap.contains(e.target)) {
        uWrap.classList.remove('open');
    }
});

let _simaitConfirmCallback = null;
function simaitConfirm({ 
    title = 'Konfirmasi Tindakan', 
    message = 'Apakah Anda yakin ingin melanjutkan tindakan ini?', 
    confirmText = 'Ya, Lanjutkan', 
    cancelText = 'Batal',
    variant = 'danger', 
    onConfirm = null 
}) {
    const modal = document.getElementById('simaitConfirmModal');
    const titleEl = document.getElementById('simaitConfirmTitle');
    const msgEl = document.getElementById('simaitConfirmMsg');
    const btnEl = document.getElementById('simaitConfirmBtn');
    const cancelBtn = document.getElementById('simaitCancelBtn');
    const actionsEl = document.getElementById('simaitConfirmActions');
    const iconEl = document.getElementById('simaitConfirmIcon');

    if (!modal) return;

    titleEl.textContent = title;
    msgEl.textContent = message;
    btnEl.textContent = confirmText;
    
    if (cancelBtn) {
        cancelBtn.textContent = cancelText;
        cancelBtn.style.display = 'inline-flex';
    }
    if (actionsEl) {
        actionsEl.classList.remove('single-btn');
    }

    btnEl.className = 'btn ' + (
        variant === 'warning' ? 'btn-warning' :
        variant === 'success' ? 'btn-success' :
        variant === 'info' ? 'btn-navy' : 'btn-danger'
    );
    iconEl.className = 'confirm-modal-icon' + (variant ? ' ' + variant : '');

    if (variant === 'warning') {
        iconEl.innerHTML = `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>`;
    } else if (variant === 'success') {
        iconEl.innerHTML = `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>`;
    } else if (variant === 'info') {
        iconEl.innerHTML = `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>`;
    } else {
        iconEl.innerHTML = `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>`;
    }

    _simaitConfirmCallback = onConfirm;
    modal.classList.add('open');
}

function simaitAlert({ 
    title = 'Pemberitahuan', 
    message = '', 
    variant = 'warning', 
    buttonText = 'Mengerti',
    onClose = null 
}) {
    simaitConfirm({
        title,
        message,
        confirmText: buttonText,
        variant,
        onConfirm: onClose
    });
    const cancelBtn = document.getElementById('simaitCancelBtn');
    const actionsEl = document.getElementById('simaitConfirmActions');
    if (cancelBtn) cancelBtn.style.display = 'none';
    if (actionsEl) actionsEl.classList.add('single-btn');
}

// Override native window.alert agar seluruh notifikasi alert menjadi modal estetik modern
window.alert = function(message) {
    simaitAlert({
        title: 'Pemberitahuan',
        message: String(message),
        variant: 'warning',
        buttonText: 'Mengerti'
    });
};

function closeSimaitConfirm() {
    const modal = document.getElementById('simaitConfirmModal');
    modal?.classList.remove('open');
    _simaitConfirmCallback = null;
}

document.getElementById('simaitConfirmBtn')?.addEventListener('click', () => {
    const cb = _simaitConfirmCallback;
    closeSimaitConfirm();
    if (typeof cb === 'function') cb();
});

function simaitConfirmForm(event, message, title = 'Konfirmasi Tindakan', confirmText = 'Ya, Lanjutkan', variant = 'danger') {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    const target = event ? (event.currentTarget || event.target) : null;
    const form = target ? target.closest('form') : null;
    if (!form) return false;
    simaitConfirm({
        title,
        message,
        confirmText,
        variant,
        onConfirm: () => form.submit()
    });
    return false;
}

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        closeSimaitConfirm();
    }
    if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
        e.preventDefault();
        document.getElementById('globalSearchInput')?.focus();
    }
});
</script>
</body>
</html>
