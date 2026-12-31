<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#101820">
    <title>@yield('title', 'Admin') — HRZPLAY Control Center</title>

    <!-- HRZPLAY Admin Design System: Manrope for headings, DM Sans for interface/body text -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
:root {
            --bg: #101820;
            --bg-soft: #131e27;
            --sidebar: #121c25;
            --surface: #192630;
            --surface-raised: #1d2c37;
            --surface-hover: #223440;
            --line: rgba(159, 185, 199, .12);
            --line-strong: rgba(159, 185, 199, .2);
            --text: #edf4f7;
            --muted: #91a5b2;
            --muted-2: #6f8492;
            --cyan: #35b9d6;
            --cyan-bright: #62d4eb;
            --cyan-soft: rgba(53, 185, 214, .12);
            --green: #48c99a;
            --green-soft: rgba(72, 201, 154, .12);
            --amber: #e9b65a;
            --amber-soft: rgba(233, 182, 90, .13);
            --red: #e47c83;
            --red-soft: rgba(228, 124, 131, .12);
            --violet: #ab9bf0;
            --violet-soft: rgba(171, 155, 240, .13);
            --sidebar-width: 258px;
            --radius-lg: 20px;
            --radius-md: 15px;
            --shadow-card: 0 16px 40px rgba(0, 0, 0, .15);
        }

* { box-sizing: border-box; }

html { scroll-behavior: smooth; }

body {
            margin: 0;
            min-height: 100vh;
            color: var(--text);
            background:
                radial-gradient(ellipse at 78% 0%, rgba(31, 87, 105, .13), transparent 34%),
                radial-gradient(ellipse at 10% 85%, rgba(25, 77, 91, .08), transparent 30%),
                var(--bg);
            font-family: "DM Sans", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 14px;
            -webkit-font-smoothing: antialiased;
        }

a { color: inherit; text-decoration: none; }

button { font: inherit; }

button,
a { -webkit-tap-highlight-color: transparent; }

.sidebar {
            position: fixed;
            inset: 14px auto 14px 14px;
            z-index: 60;
            display: flex;
            flex-direction: column;
            width: calc(var(--sidebar-width) - 14px);
            padding: 20px 14px 14px;
            overflow-y: auto;
            border: 1px solid var(--line);
            border-radius: 23px;
            background: linear-gradient(180deg, rgba(24, 37, 47, .98), rgba(17, 28, 37, .98));
            box-shadow: 0 18px 48px rgba(0, 0, 0, .22);
            transition: transform .28s ease;
            scrollbar-width: thin;
            scrollbar-color: #344c5b transparent;
        }

.brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 3px 8px 22px;
            border-bottom: 1px solid var(--line);
        }

.brand-mark {
            display: block;
            flex: 0 0 64px;
            width: 64px;
            height: 38px;
            object-fit: contain;
            object-position: left center;
            filter: drop-shadow(0 4px 12px rgba(53, 185, 214, .12));
        }

.brand-name {
            font-size: 19px;
            font-weight: 850;
            letter-spacing: -1px;
        }

.brand-name span { color: var(--cyan); }

.brand-caption {
            margin-top: 4px;
            color: var(--muted-2);
            font-size: 9px;
            font-weight: 750;
            letter-spacing: 1.65px;
        }

.nav-group { margin-top: 21px; }

.nav-heading {
            padding: 0 11px 9px;
            color: #718795;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 1.45px;
            text-transform: uppercase;
        }

.nav-list { display: grid; gap: 5px; }

.nav-item {
            position: relative;
            display: flex;
            align-items: center;
            gap: 11px;
            min-height: 43px;
            padding: 0 11px;
            border: 1px solid transparent;
            border-radius: 12px;
            color: #9eb0bc;
            font-size: 12px;
            font-weight: 620;
            transition: color .2s, background .2s, border-color .2s, transform .2s;
        }

.nav-item:hover:not(.is-disabled) {
            color: var(--text);
            background: rgba(255, 255, 255, .045);
            transform: translateX(2px);
        }

.nav-item.active {
            color: #67d9ed;
            background: linear-gradient(100deg, rgba(53, 185, 214, .18), rgba(53, 185, 214, .07));
            border-color: rgba(53, 185, 214, .2);
            box-shadow: inset 3px 0 0 var(--cyan);
        }

.nav-icon {
            display: grid;
            place-items: center;
            flex: 0 0 20px;
            width: 20px;
            height: 20px;
            color: currentColor;
        }

.nav-icon svg { width: 17px; height: 17px; stroke: currentColor; }

.nav-soon {
            margin-left: auto;
            padding: 4px 6px;
            border: 1px solid rgba(159, 185, 199, .09);
            border-radius: 6px;
            color: #8094a1;
            background: rgba(255, 255, 255, .045);
            font-size: 8px;
            font-weight: 800;
            letter-spacing: .45px;
        }

.nav-item.is-disabled {
            cursor: default;
            color: #71838f;
        }

.sidebar-bottom { margin-top: auto; padding-top: 22px; }

.store-card {
            position: relative;
            padding: 14px;
            overflow: hidden;
            border: 1px solid rgba(53, 185, 214, .15);
            border-radius: 15px;
            background: linear-gradient(145deg, rgba(37, 71, 84, .55), rgba(28, 43, 53, .9));
        }

.store-card::after {
            position: absolute;
            top: -28px;
            right: -25px;
            width: 82px;
            height: 82px;
            border: 1px solid rgba(98, 212, 235, .15);
            border-radius: 50%;
            content: "";
        }

.store-card-title { position: relative; z-index: 1; font-size: 11px; font-weight: 800; }

.store-card-description { position: relative; z-index: 1; margin-top: 6px; color: #9bb0bd; font-size: 10px; line-height: 1.6; }

.store-card-link { position: relative; z-index: 1; display: inline-flex; align-items: center; gap: 6px; margin-top: 12px; color: var(--cyan-bright); font-size: 10px; font-weight: 750; }

.main-panel { min-height: 100vh; margin-left: var(--sidebar-width); }

.topbar {
            position: sticky;
            top: 0;
            z-index: 40;
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 75px;
            padding: 0 34px;
            border-bottom: 1px solid rgba(159, 185, 199, .09);
            background: rgba(16, 24, 32, .78);
            backdrop-filter: blur(18px);
        }

.topbar-left,
.topbar-actions { display: flex; align-items: center; gap: 14px; }

.breadcrumb { color: var(--muted-2); font-size: 11px; }

.breadcrumb strong { color: #dce7ed; font-weight: 700; }

.breadcrumb-separator { padding: 0 9px; color: #526875; }

.mobile-toggle {
            display: none;
            place-items: center;
            width: 38px;
            height: 38px;
            border: 1px solid var(--line-strong);
            border-radius: 11px;
            color: var(--text);
            background: var(--surface);
            cursor: pointer;
        }

.top-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 39px;
            padding: 0 13px;
            border: 1px solid var(--line-strong);
            border-radius: 11px;
            color: #b9c9d2;
            background: rgba(28, 43, 53, .78);
            font-size: 10px;
            font-weight: 750;
            transition: .2s;
        }

.top-button:hover { color: var(--cyan-bright); border-color: rgba(53, 185, 214, .45); background: var(--cyan-soft); }

.top-button svg { width: 15px; height: 15px; stroke: currentColor; }

.top-button.logout-button { color: #e3a0a4; }

.top-button.logout-button:hover { color: #ffb7bb; border-color: rgba(228, 124, 131, .4); background: var(--red-soft); }

.profile {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 4px 10px 4px 14px;
            border-left: 1px solid var(--line);
        }

.profile-avatar {
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            border: 1px solid rgba(53, 185, 214, .3);
            border-radius: 13px;
            color: var(--cyan-bright);
            background: linear-gradient(145deg, rgba(53, 185, 214, .2), rgba(53, 185, 214, .06));
            font-size: 13px;
            font-weight: 850;
        }

.profile-name { max-width: 145px; overflow: hidden; color: #e6eef2; font-size: 10px; font-weight: 750; text-overflow: ellipsis; white-space: nowrap; }

.profile-role { margin-top: 3px; color: var(--muted-2); font-size: 9px; }

.content { width: 100%; max-width: 1640px; margin: 0 auto; padding: 32px 34px 42px; }

.footer { padding: 22px 0 0; color: #647987; text-align: center; font-size: 9px; }

.mobile-overlay { display: none; }

@media (max-width: 1050px) {
:root { --sidebar-width: 0px; }
.sidebar { transform: translateX(calc(-100% - 20px)); width: 244px; }
.sidebar.open { transform: translateX(0); }
.main-panel { margin-left: 0; }
.mobile-toggle { display: grid; }
.mobile-overlay.show { display: block; position: fixed; inset: 0; z-index: 55; background: rgba(3, 9, 13, .62); backdrop-filter: blur(3px); }
}

@media (max-width: 820px) {
.content { padding: 27px 22px 35px; }
.topbar { padding: 0 22px; }
}

@media (max-width: 620px) {
.topbar { min-height: 66px; padding: 0 15px; }
.topbar-left,
.topbar-actions { gap: 8px; }
.profile { padding-left: 9px; padding-right: 0; }
.profile-text,
.website-text,
.breadcrumb { display: none; }
.top-button { width: 38px; min-width: 38px; min-height: 38px; padding: 0; }
.content { padding: 22px 14px 30px; }
}

body {
            font-family: "DM Sans", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            line-height: 1.55;
            font-optical-sizing: auto;
        }

.brand-name {
            font-family: "Manrope", ui-sans-serif, system-ui, sans-serif;
            font-optical-sizing: auto;
        }

.brand-name {
            font-family: "Manrope", ui-sans-serif, system-ui, sans-serif;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -.85px;
            line-height: 1;
            text-transform: uppercase;
        }

.nav-item { font-size: 13px; }

.nav-heading { font-size: 10px; }

.breadcrumb { font-size: 12px; }

.top-button { font-size: 11px; }

.profile-name { font-size: 11px; }

.profile-role { font-size: 10px; }


/* Shared live digital clock — Asia/Jakarta (WIB) */
.brand-copy { display: block; min-width: 0; }
button, input, select, textarea { font: inherit; }
.admin-live-clock {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    justify-content: center;
    gap: 3px;
    min-width: 104px;
    padding: 2px 14px 2px 2px;
    border-right: 1px solid var(--line);
}
.admin-live-clock-time {
    color: #edf8fb;
    font-family: "Manrope", ui-sans-serif, system-ui, sans-serif;
    font-size: 16px;
    font-weight: 800;
    line-height: 1;
    letter-spacing: .3px;
    font-variant-numeric: tabular-nums;
}
.admin-live-clock-meta {
    display: flex;
    align-items: center;
    gap: 5px;
    color: #91aab7;
    font-size: 9px;
    line-height: 1.2;
    white-space: nowrap;
}
.admin-live-clock-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: var(--green);
    box-shadow: 0 0 0 3px rgba(72,201,154,.10);
}
.admin-live-clock-zone {
    color: var(--cyan-bright);
    font-size: 9px;
    font-weight: 800;
    letter-spacing: .55px;
}
@media (max-width: 1050px) {
    .admin-live-clock { min-width: 96px; }
}
@media (max-width: 620px) {
    .admin-live-clock { min-width: auto; padding: 0 8px 0 0; }
    .admin-live-clock-time { font-size: 13px; }
    .admin-live-clock-meta { display: none; }
}

    </style>
    @stack('styles')
    @stack('head')
</head>
<body>
@php
    $adminUser = auth()->user();
    $adminInitial = strtoupper(substr($adminUser?->name ?? 'A', 0, 1));
@endphp

<div class="mobile-overlay" id="mobileOverlay"></div>

<aside class="sidebar" id="sidebar" aria-label="Navigasi administrator">
    <a href="{{ route('admin.dashboard') }}" class="brand" aria-label="HRZPLAY Admin Dashboard">
        <img
            class="brand-mark"
            src="{{ asset('assets/images/HRZPLAY LOGO.webp') }}"
            alt="Logo HRZPLAY"
            width="64"
            height="38"
        >
        <div class="brand-copy">
            <div class="brand-name">HRZ<span>PLAY</span></div>
            <div class="brand-caption">ADMIN CONTROL CENTER</div>
        </div>
    </a>

    <div class="nav-group">
        <div class="nav-heading">Workspace</div>
        <nav class="nav-list">
            <a href="{{ route('admin.dashboard') }}"
               class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
               @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                <span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg></span>
                <span>Dashboard</span>
            </a>
        </nav>
    </div>

    <div class="nav-group">
        <div class="nav-heading">Operasional toko</div>
        <nav class="nav-list">
            <a href="{{ route('admin.orders.index') }}"
               class="nav-item {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}"
               @if(request()->routeIs('admin.orders.*')) aria-current="page" @endif>
                <span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16M4 10h16M4 15h10M4 20h10"/><circle cx="18" cy="17" r="3"/></svg></span>
                <span>Pesanan</span>
            </a>
            <a href="{{ route('admin.news.index') }}"
               class="nav-item {{ request()->routeIs('admin.news.*') ? 'active' : '' }}"
               @if(request()->routeIs('admin.news.*')) aria-current="page" @endif>
                <span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4.5h11a2 2 0 0 1 2 2v13H7a2 2 0 0 1-2-2v-13Z"/><path d="M8 8h6M8 11.5h7M8 15h5M18 8h1a2 2 0 0 1 2 2v7.5a2 2 0 0 1-2 2h-1"/></svg></span>
                <span>Berita & Info</span>
            </a>
            <span class="nav-item is-disabled" aria-disabled="true">
                <span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 8 5v8l-8 5-8-5V8l8-5Z"/><path d="m4.5 8.2 7.5 4.5 7.5-4.5M12 12.7V21"/></svg></span>
                <span>Game</span><span class="nav-soon">SEGERA</span>
            </span>
            <span class="nav-item is-disabled" aria-disabled="true">
                <span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M8 8h8v8H8z"/></svg></span>
                <span>Produk</span><span class="nav-soon">SEGERA</span>
            </span>
        </nav>
    </div>

    <div class="nav-group">
        <div class="nav-heading">Pengelolaan akun</div>
        <nav class="nav-list">
            <span class="nav-item is-disabled" aria-disabled="true">
                <span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/></svg></span>
                <span>Pelanggan</span><span class="nav-soon">SEGERA</span>
            </span>
            <span class="nav-item is-disabled" aria-disabled="true">
                <span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3.5 20a5.5 5.5 0 0 1 11 0M14 15a4.5 4.5 0 0 1 6.5 4"/></svg></span>
                <span>Administrator</span><span class="nav-soon">SEGERA</span>
            </span>
        </nav>
    </div>

    <div class="nav-group">
        <div class="nav-heading">Analisis & sistem</div>
        <nav class="nav-list">
            <span class="nav-item is-disabled" aria-disabled="true">
                <span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19V5M4 19h17"/><path d="m7 15 4-4 3 2 6-7"/></svg></span>
                <span>Laporan</span><span class="nav-soon">SEGERA</span>
            </span>
            <span class="nav-item is-disabled" aria-disabled="true">
                <span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.2 1-1.4 2.4-1.5-.6a8 8 0 0 1-1.5.9l-.3 1.6h-2.8l-.3-1.6a8 8 0 0 1-1.5-.9l-1.5.6-1.4-2.4 1.2-1a8 8 0 0 1 0-1.8l-1.2-1 1.4-2.4 1.5.6a8 8 0 0 1 1.5-.9l.3-1.6h2.8l.3 1.6a8 8 0 0 1 1.5.9l1.5-.6 1.4 2.4-1.2 1a8 8 0 0 1 0 1.7Z"/></svg></span>
                <span>Pengaturan</span><span class="nav-soon">SEGERA</span>
            </span>
        </nav>
    </div>

    <div class="sidebar-bottom">
        <div class="store-card">
            <div class="store-card-title">HRZPLAY Store</div>
            <div class="store-card-description">Gaming & Digital Store.<br>Power Up Your Play.</div>
            <a href="{{ route('home') }}" class="store-card-link">Kunjungi website <span>↗</span></a>
        </div>
    </div>
</aside>

<div class="main-panel">
    <header class="topbar">
        <div class="topbar-left">
            <button type="button" class="mobile-toggle" id="sidebarToggle" aria-label="Buka navigasi" aria-expanded="false">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div class="breadcrumb">@yield('breadcrumb')</div>
        </div>

        <div class="topbar-actions">
            <div class="admin-live-clock" aria-label="Jam digital waktu Indonesia Barat">
                <div class="admin-live-clock-time" id="adminClock" role="timer">--:--:--</div>
                <div class="admin-live-clock-meta">
                    <span class="admin-live-clock-dot" aria-hidden="true"></span>
                    <span id="adminDate">Memuat tanggal...</span>
                    <span class="admin-live-clock-zone">WIB</span>
                </div>
            </div>

            <a href="{{ route('home') }}" class="top-button">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 4h6v6M20 4l-9 9"/><path d="M18 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h5"/></svg>
                <span class="website-text">Lihat Website</span>
            </a>

            <div class="profile">
                <div class="profile-avatar">{{ $adminInitial }}</div>
                <div class="profile-text">
                    <div class="profile-name">{{ $adminUser?->name ?? 'Administrator' }}</div>
                    <div class="profile-role">Administrator</div>
                </div>
            </div>

            <form id="adminLogoutForm" action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="top-button logout-button" title="Logout">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                    <span class="website-text">Logout</span>
                </button>
            </form>
        </div>
    </header>

    <main class="content">
        @yield('content')
        <footer class="footer">© {{ date('Y') }} HRZPLAY Control Center · Power Up Your Play.</footer>
    </main>
</div>

@stack('modals')

<script>
    // Prevent repeated administrator logout submissions.
(function initAdminLogoutGuard() {
    const form = document.getElementById('adminLogoutForm');

    if (!form) return;

    const button = form.querySelector('button[type="submit"]');

    let submitting = false;

    form.addEventListener('submit', (event) => {
        if (submitting) {
            event.preventDefault();
            return;
        }

        submitting = true;

        if (button) {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        }
    });

    window.addEventListener('pageshow', () => {
        submitting = false;

        if (button) {
            button.disabled = false;
            button.removeAttribute('aria-busy');
        }
    });
})();
    // Shared responsive sidebar for every admin page.
    (function initAdminSidebar() {
        const sidebar = document.getElementById('sidebar');
        const toggle = document.getElementById('sidebarToggle');
        const overlay = document.getElementById('mobileOverlay');

        function openSidebar() {
            sidebar?.classList.add('open');
            overlay?.classList.add('show');
            toggle?.setAttribute('aria-expanded', 'true');
        }

        function closeSidebar() {
            sidebar?.classList.remove('open');
            overlay?.classList.remove('show');
            toggle?.setAttribute('aria-expanded', 'false');
        }

        toggle?.addEventListener('click', () => {
            if (sidebar?.classList.contains('open')) closeSidebar();
            else openSidebar();
        });
        overlay?.addEventListener('click', closeSidebar);
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closeSidebar();
        });
    })();

    // Shared live clock for all administrator pages. Always displays WIB.
    (function initAdminLiveClock() {
        const clockElement = document.getElementById('adminClock');
        const dateElement = document.getElementById('adminDate');
        if (!clockElement || !dateElement) return;

        const timeFormatter = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23'
        });
        const dateFormatter = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
        });

        function updateClock() {
            const now = new Date();
            const parts = timeFormatter.formatToParts(now);
            const values = {};
            parts.forEach((part) => {
                if (part.type !== 'literal') values[part.type] = part.value;
            });
            clockElement.textContent = `${values.hour}:${values.minute}:${values.second}`;
            dateElement.textContent = dateFormatter.format(now);
        }

        updateClock();
        window.setInterval(updateClock, 1000);
    })();
</script>

@stack('scripts')
</body>
</html>
