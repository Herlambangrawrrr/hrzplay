<!DOCTYPE html>
<html lang="{{ request()->cookie('hrz_locale') === 'en' ? 'en' : 'id' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'HRZPLAY — Gaming Store')</title>
    <meta name="description" content="@yield('description', 'HRZPLAY — Gaming & Digital Store. Power Up Your Play.')">
    <meta name="theme-color" content="#151A20">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&amp;family=Manrope:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
    @vite(['resources/css/storefront.css', 'resources/js/app.js'])
    <style>
/* HRZPLAY – topbar dan dialog. */
.ht, .ht-box, #htToast {
    --ht-accent: var(--ice-blue, #35b9d6);
    --ht-line: rgba(169,193,211,.18);
    --ht-mute: #aabac9;
    --ht-bg: #101923;
    color-scheme: dark;
    color: var(--off-white,#e8edf2);
    font: 600 14px/1.5 var(--font-sans,'DM Sans',Arial,sans-serif);
    box-sizing: border-box;
}
:is(.ht,.ht-box) * { box-sizing: border-box; }
:is(.ht,.ht-box) :is(a,button,input,form,p,h2,fieldset,legend) {
    margin: 0; padding: 0; border: 0; background: none; font: inherit; color: inherit; text-decoration: none;
}
:is(.ht,.ht-box) :is(button,label) { cursor: pointer; }
:is(.ht,.ht-box) :focus-visible { outline: 2px solid var(--ht-accent); outline-offset: 2px; }
:is(.ht,.ht-box) svg { width: 20px; height: 20px; flex: none; fill: none; stroke: currentColor; stroke-width: 1.85; stroke-linejoin: round; stroke-linecap: round; }
.ht [hidden], #htToast[hidden], .ht-box:not([open]) { display: none !important; }
.ht {
    position: sticky; top: 0; z-index: 1000; width: 100%; flex: none;
    background: #0c131cf7; border-bottom: 1px solid var(--ht-line);
}
.ht .ht-inner {
    width: min(1200px, 100% - 2 * clamp(16px,4vw,48px)); margin-inline: auto;
    min-height: 76px; display: flex; align-items: center; gap: clamp(12px,1.55vw,24px);
}
:is(.ht,.ht-box) .ht-icon {
    width: 42px; height: 42px; flex: none; display: grid;
    place-items: center; color: #c4d2df; border-radius: 10px;
}
.ht #storefrontDesktopSidebarToggle { margin-left: -10px; }
.ht #storefrontDesktopSidebarToggle svg { width: 23px; height: 23px; }
.ht .ht-logo { width: 78px; height: 46px; flex: none; display: grid; place-items: center; }
.ht .ht-logo img { width: 100%; height: 42px; object-fit: contain; }
.ht .ht-lookup { position: relative; min-width: 0; flex: 1; max-width: 500px; margin-inline: clamp(0px,1vw,18px) auto; }
.ht .ht-field { display: flex; align-items: center; height: 44px; border: 1px solid var(--ht-line); background: #17212d; border-radius: 11px; }
.ht .ht-field:focus-within { border-color: var(--ht-accent); }
.ht #htQuery { width: 100%; height: 42px; min-width: 0; font-weight: 500; outline: none; }
.ht input::placeholder, .ht-box input::placeholder { color: var(--ht-mute); opacity: 1; }
.ht .ht-field kbd { border: 1px solid #ffffff29; padding: 1px 7px; font: 13px/1.45 monospace; border-radius: 5px; margin: 0 12px; color: var(--ht-mute); }
.ht #htDismiss, .ht #htFind { display: none; }
.ht .ht-actions, .ht .ht-action, .ht .ht-account { display: flex; align-items: center; }
.ht .ht-actions { flex: none; gap: clamp(6px,1vw,16px); }
.ht .ht-action, .ht .ht-account { min-height: 42px; justify-content: center; white-space: nowrap; gap: 9px; border-radius: 10px; font-weight: 700; font-size: 14px; padding: 0 10px; }
.ht #htLocale { border: 1px solid var(--ht-line); font-size: 13px; padding: 0 12px; }
:is(.ht,.ht-box) .ht-flag { display: block; width: 22px; height: 15px; border-radius: 3px; background: linear-gradient(#ed3647 50%,white 50%); box-shadow: 0 0 0 1px #ffffff21; }
.ht .ht-account, .ht-box .ht-primary { color: #061820; background: var(--ht-accent); font-weight: 800; padding-inline: 18px; }
.ht #htResults {
    position: absolute; top: calc(100% + 10px); left: 0; right: 0; padding: 10px;
    background: var(--ht-bg); border: 1px solid var(--ht-line); border-radius: 14px;
    box-shadow: 0 16px 46px #01040975; max-height: min(420px,60dvh); overflow-y: auto; overscroll-behavior: contain;
}
.ht #htHint { padding: 7px 10px; color: var(--ht-mute); font-size: 13px; }
.ht #htChoices a { display: flex; align-items: center; gap: 12px; min-height: 54px; padding: 7px 10px; border-radius: 9px; }
.ht #htChoices img { width: 38px; height: 38px; border-radius: 9px; object-fit: cover; object-position: 50% 35%; }
.ht #htChoices small { font-size: 11px; margin-left: auto; font-weight: 500; color: var(--ht-mute); }
.ht #htChoices [data-ready="1"] small { color: #91debf; }
.ht .ht-all { display: block; width: 100%; margin-top: 5px; min-height: 46px; color: var(--ht-accent); border-top: 1px solid var(--ht-line); font-weight: 700; }
.ht-box {
    position: fixed; inset: 0; margin: auto; background: var(--ht-bg); width: min(420px, 100% - 28px);
    max-width: none; max-height: 90dvh; padding: clamp(18px, 4vw, 28px); border: 1px solid var(--ht-line);
    border-radius: 18px; overflow-y: auto; overscroll-behavior: contain; box-shadow: 0 30px 80px #0006;
}
.ht-box::backdrop { background: rgba(1,7,14,.75); backdrop-filter: blur(3px); }
body:has(.ht-box[open]) { overflow: hidden; }
.ht-box .ht-heading { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin: -6px -8px 18px 0; }
.ht-box h2 { font: 800 22px/1.2 Manrope,Arial,sans-serif; letter-spacing: -.04em; }
.ht-box .ht-label { display: block; color: #bdcbd8; font-size: 13px; margin: 0 0 8px; }
.ht-box .ht-region, .ht-box fieldset label { display: flex; gap: 12px; align-items: center; min-height: 48px; }
.ht-box .ht-region { padding: 0 0 16px; margin-bottom: 20px; border-bottom: 1px solid var(--ht-line); }
.ht-box .ht-region b { margin-left: auto; color: var(--ht-mute); font-size: 13px; }
.ht-box fieldset { display: grid; gap: 8px; min-width: 0; }
.ht-box fieldset label, .ht-box #htCode { padding: 0 14px; border: 1px solid var(--ht-line); border-radius: 10px; }
.ht-box fieldset label:has(:checked) { background: #35b9d614; border-color: var(--ht-accent); }
.ht-box input[type=radio] { width: 17px; height: 17px; appearance: auto; accent-color: var(--ht-accent); }
.ht-box #htCode { width: 100%; min-height: 48px; font-size: 16px; }
.ht-box .ht-note { font-size: 13px; color: var(--ht-mute); margin: 12px 0 20px; font-weight: 500; }
.ht-box .ht-primary { width: 100%; min-height: 46px; border-radius: 10px; }
#htToast { position: fixed; top: 90px; left: 50%; transform: translateX(-50%); z-index: 1240; width: max-content; max-width: 90%; color: #081720; background: #dffaff; border-radius: 10px; padding: 12px 18px; box-shadow: 0 6px 24px #0004; }
@media (hover:hover) {
    .ht .ht-account:hover,.ht-box .ht-primary:hover { background: #86ebf5; }
    :is(.ht,.ht-box) .ht-icon:hover,.ht .ht-action:hover,.ht #htChoices a:hover { background: #ffffff0c; color: var(--ht-accent); }
}
@media(max-width:1020px) {
    .ht #htTrack span { display: none; }
    .ht #htTrack { min-width: 42px; }
    .ht .ht-lookup { margin-left: 0; }
}
@media(max-width:760px) {
    .ht .ht-inner { width: calc(100% - 28px); min-height: 64px; gap: 6px; }
    .ht .ht-logo { width: 60px; }
    .ht .ht-actions { gap: 6px; }
    .ht .ht-lookup { position: static; display: flex; justify-content: end; margin: 0 0 0 auto; flex: none; }
    .ht #htFind, .ht #htDismiss { display: grid; }
    .ht #htForm { display: none; position: absolute; inset: 100% 0 auto; background: var(--ht-bg); padding: 10px 14px 14px; border-bottom: 1px solid var(--ht-line); }
    .ht.ht-open #htForm { display: block; }
    .ht #htResults { position: static; padding: 5px 0 0; border: none; box-shadow: none; max-height: min(360px, 48dvh); }
    .ht .ht-field kbd { display: none; }
    .ht #htQuery { font-size: 16px; }
    .ht .ht-account { padding: 0 12px; }
}
@media(max-width:540px) {
    .ht .ht-account span { display: none; }
    .ht .ht-account { width: 42px; padding: 0; }
    .ht #htLocale { padding: 0 9px; gap: 6px; }
}
@media(max-width:370px) {
    .ht .ht-inner { width: calc(100% - 20px); gap: 2px; }
    .ht .ht-logo { width: 48px; }
    .ht .ht-actions { gap: 2px; }
    .ht #htLocale { padding: 0 6px; }
    .ht #htLocale .ht-flag { width: 18px; height: 12px; }
}

    </style>
    @stack('styles')
</head>
<body class="storefront-shell">
    @php
        $htUser = auth()->user();
        [$htAccount, $htLabel] = match (true) {
            !$htUser => [route('login'), 'Masuk'],
            $htUser->role === 'admin' => [route('admin.dashboard'), 'Panel Admin'],
            default => [route('account.index'), 'Akun Saya'],
        };
    @endphp
    @include('partials.storefront-sidebar')

    <div class="storefront-main">
        <header class="ht" id="hrzBar">
            <div class="ht-inner">
                <button type="button" class="ht-icon" data-hm-toggle id="storefrontDesktopSidebarToggle" aria-controls="hrzMenu" aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'Open menu' : 'Buka menu' }}" aria-expanded="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5.5h18M3 12h18M3 18.5h12"/></svg>
                </button>
                <a href="{{ route('home') }}" class="ht-logo" aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'HRZPLAY home' : 'HRZPLAY, beranda' }}">
                    <img src="{{ asset('assets/images/HRZPLAY LOGO.webp') }}" alt="HRZPLAY" width="82" height="42">
                </a>

                <div class="ht-lookup">
                    <button type="button" class="ht-icon" id="htFind" aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'Search games' : 'Cari game' }}" aria-expanded="false" aria-controls="htForm">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="7"/><path d="m16 16 5 5"/></svg>
                    </button>
                    <form id="htForm" action="{{ route('games.index') }}" method="get" role="search">
                        <div class="ht-field">
                            <button class="ht-icon" type="submit" aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'Search catalog' : 'Cari di katalog' }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="7"/><path d="m16 16 5 5"/></svg>
                            </button>
                            <input id="htQuery" type="search" name="search" maxlength="90" autocomplete="off" placeholder="{{ request()->cookie('hrz_locale') === 'en' ? 'Search games or items...' : 'Cari game atau item...' }}" aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'Search games or items' : 'Cari game atau item' }}" enterkeyhint="search" aria-controls="htResults">
                            <kbd aria-hidden="true">/</kbd>
                            <button type="button" class="ht-icon" id="htDismiss" aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'Close search' : 'Tutup pencarian' }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                            </button>
                        </div>
                        <div id="htResults" hidden>
                            <p id="htHint" role="status">{{ request()->cookie('hrz_locale') === 'en' ? 'Featured games' : 'Pilihan game' }}</p>
                            <div id="htChoices"></div>
                            <button type="submit" class="ht-all">{{ request()->cookie('hrz_locale') === 'en' ? 'View full catalog' : 'Lihat katalog lengkap' }}</button>
                        </div>
                    </form>
                </div>

                <div class="ht-actions">
                    <button type="button" class="ht-action" id="htTrack" aria-haspopup="dialog" aria-controls="htOrder" aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'Track order' : 'Cek pesanan' }}" title="{{ request()->cookie('hrz_locale') === 'en' ? 'Track order' : 'Cek pesanan' }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18l-3.5-2-3.5 2-3.5-2L5 21zM9 8h6m-6 4h4"/></svg>
                        <span>{{ request()->cookie('hrz_locale') === 'en' ? 'Track order' : 'Cek pesanan' }}</span>
                    </button>
                    <button type="button" class="ht-action" id="htLocale" aria-controls="htSettings" aria-haspopup="dialog" aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'Region & Language' : 'Wilayah dan bahasa' }}" title="{{ request()->cookie('hrz_locale') === 'en' ? 'Region & Language' : 'Wilayah dan bahasa' }}">
                        <i class="ht-flag" aria-hidden="true"></i>
                        <span id="htLang">{{ request()->cookie('hrz_locale') === 'en' ? 'EN' : 'ID' }}</span>
                    </button>
                    <a class="ht-account" href="{{ $htAccount }}" aria-label="{{ $htLabel }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
                        <span>{{ $htLabel }}</span>
                    </a>
                </div>
            </div>
        </header>

        <dialog class="ht-box" id="htSettings" aria-labelledby="htTitle">
            <form method="dialog" id="htPreferences">
                <div class="ht-heading">
                    <h2 id="htTitle">{{ request()->cookie('hrz_locale') === 'en' ? 'Region & Language' : 'Wilayah dan bahasa' }}</h2>
                    <button type="button" class="ht-icon" data-dismiss aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'Close' : 'Tutup' }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                    </button>
                </div>
                <p class="ht-label">{{ request()->cookie('hrz_locale') === 'en' ? 'Store region' : 'Wilayah toko' }}</p>
                <div class="ht-region"><i class="ht-flag" aria-hidden="true"></i>Indonesia <b>IDR</b></div>
                <fieldset>
                    <legend class="ht-label">{{ request()->cookie('hrz_locale') === 'en' ? 'Display language' : 'Bahasa tampilan' }}</legend>
                    <label><input type="radio" name="locale" value="id" checked><span lang="id">Bahasa Indonesia</span></label>
                    <label><input type="radio" name="locale" value="en"><span lang="en">English</span></label>
                </fieldset>
                <p class="ht-note">{{ request()->cookie('hrz_locale') === 'en' ? 'Prices and payments remain in Indonesian rupiah.' : 'Harga dan pembayaran tetap dalam rupiah.' }}</p>
                <button class="ht-primary" type="submit">{{ request()->cookie('hrz_locale') === 'en' ? 'Save preferences' : 'Simpan pilihan' }}</button>
            </form>
        </dialog>
        <dialog class="ht-box" id="htOrder" aria-labelledby="htOrderTitle">
            <form id="htCheck" data-url="{{ url('/orders') }}" autocomplete="off">
                <div class="ht-heading">
                    <h2 id="htOrderTitle">{{ request()->cookie('hrz_locale') === 'en' ? 'Track order' : 'Cek pesanan' }}</h2>
                    <button type="button" class="ht-icon" data-dismiss aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'Close' : 'Tutup' }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                    </button>
                </div>
                <label for="htCode" class="ht-label">{{ request()->cookie('hrz_locale') === 'en' ? 'Order code' : 'Kode pesanan' }}</label>
                <input id="htCode" required maxlength="64" placeholder="{{ request()->cookie('hrz_locale') === 'en' ? 'Enter your HRZPLAY code' : 'Masukkan kode HRZPLAY' }}" spellcheck="false" autocapitalize="off" aria-describedby="htInfo" autofocus>
                <p id="htInfo" class="ht-note">{{ request()->cookie('hrz_locale') === 'en' ? 'Find your code on the order details page.' : 'Kode ada di halaman detail pesanan.' }}</p>
                <button class="ht-primary" type="submit">{{ request()->cookie('hrz_locale') === 'en' ? 'View order' : 'Lihat pesanan' }}</button>
            </form>
        </dialog>
        <div id="htToast" role="status" hidden></div>

        <div class="storefront-content">
            @yield('content')
        </div>
        @include('partials.storefront-footer')
    </div>
    <script>
(() => {
    'use strict';
    const get = id => document.getElementById(id);
    const bar = get('hrzBar');
    if (!bar || bar.dataset.ready) return;
    bar.dataset.ready = 'true';
    const prefKey = 'hrzplay.storefront.language';
    let language = document.documentElement.lang === 'en' ? 'en' : 'id';
    function persistLocale(value) {
        document.cookie = 'hrz_locale=' + value + '; Path=/; Max-Age=31536000; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
    }
    if (!/(?:^|;\s*)hrz_locale=(?:id|en)(?:;|$)/.test(document.cookie)) {
        try { if (localStorage.getItem(prefKey) === 'en') {
            persistLocale('en');
            if (/(?:^|;\s*)hrz_locale=en(?:;|$)/.test(document.cookie)) location.reload();
            language = 'en';
        } } catch {}
    }
    const copy = {
    "Masuk": "Sign in",
    "Akun Saya": "My account",
    "Panel Admin": "Admin panel",
    "Buka menu": "Open menu",
    "Tutup menu": "Close menu",
    "HRZPLAY, beranda": "HRZPLAY home",
    "Cek pesanan": "Track order",
    "Wilayah dan bahasa": "Region & Language",
    "Wilayah toko": "Store region",
    "Bahasa tampilan": "Display language",
    "Harga dan pembayaran tetap dalam rupiah.": "Prices and payments remain in Indonesian rupiah.",
    "Simpan pilihan": "Save preferences",
    "Tutup": "Close",
    "Kode pesanan": "Order code",
    "Kode ada di halaman detail pesanan.": "Find your code on the order details page.",
    "Masukkan kode HRZPLAY": "Enter your HRZPLAY code",
    "Lihat pesanan": "View order",
    "Cari game": "Search games",
    "Cari game atau item": "Search games or items",
    "Cari game atau item...": "Search games or items...",
    "Cari nama game atau item": "Search game names or items",
    "Cari di katalog": "Search catalog",
    "Pilihan game": "Featured games",
    "Hasil pencarian": "Search results",
    "Cari judul lain atau buka katalog.": "Try another title or open the catalog.",
    "Tutup pencarian": "Close search",
    "Lihat katalog lengkap": "View full catalog",
    "Beranda": "Home",
    "Top up game": "Game top-ups",
    "Top up": "Top up",
    "Kategori": "Categories",
    "Berita & info": "News & updates",
    "Berita": "News",
    "Favorit": "Saved",
    "Terakhir dilihat": "Recent",
    "Game": "Games",
    "Koleksi game": "Game collection",
    "Cek": "Check",
    "Sematkan sidebar": "Pin sidebar",
    "Lepas sematan": "Unpin sidebar",
    "Bantuan": "Help",
    "Cara pesan": "How to order",
    "Tersedia": "Available",
    "Belum tersedia": "Unavailable",
    "Lebih sedikit": "Show less",
    "Tekan ikon penanda di samping game untuk menyimpannya.": "Use the bookmark beside a game to save it.",
    "Game yang kamu buka akan muncul di sini.": "Games you open will appear here.",
    "Tidak ada hasil di sini. Tekan Enter untuk mencari di katalog.": "No matches here. Press Enter to search the catalog.",
    "Pilihan HRZPLAY": "HRZPLAY picks",
    "Top up game di HRZPLAY": "Game top-ups at HRZPLAY",
    "Pilih paket": "Choose a pack",
    "Buka katalog": "Open catalog",
    "Paket belum tersedia. Jelajahi pilihan lain di katalog.": "No packs available yet. Explore other games in the catalog.",
    "Cek layanan dan ketentuan pembuatan avatar di katalog.": "See avatar services and terms in the catalog.",
    "Katalog lengkap": "Full catalog",
    "Semua": "All",
    "Semua genre": "All genres",
    "Tersedia saja": "Available only",
    "Reset filter": "Reset filters",
    "Hapus riwayat": "Clear history",
    "Jelajahi katalog": "Browse catalog",
    "Berita & update": "News & updates",
    "Semua berita": "All news",
    "Belum ada berita terbaru.": "No news yet.",
    "Buka game berstatus tersedia dan pilih nominal yang kamu butuhkan.": "Open an available game and select the amount you need.",
    "Isi data akun": "Enter account details",
    "Salin ID pemain dari profil game. Isi zona atau server jika diminta.": "Copy your player ID from your profile. Add your zone or server if requested.",
    "Simpan kode": "Save your code",
    "Periksa ID dan harga, tekan Buat Pesanan, lalu simpan tautan detail pesanan.": "Check your ID and price, place your order and save the order details link.",
    "Tentang HRZPLAY": "About HRZPLAY",
    "HRZPLAY adalah toko game digital tempat kamu bisa membandingkan paket top up dan membuat pesanan tanpa login.": "HRZPLAY is a digital game store where you can compare top-up packs and order without signing in.",
    "Jangan bagikan kata sandi atau kode OTP kepada siapa pun.": "Never share your password or one-time code.",
    "Pertanyaan umum": "FAQ",
    "Apakah saya perlu login?": "Do I need to sign in?",
    "Tidak. Gunakan email aktif saat memesan agar kamu bisa dihubungi jika diperlukan.": "No. Use an active email so we can contact you about your order.",
    "Bagaimana cara mengecek pesanan?": "How do I check my order?",
    "Buka kembali tautan detail yang muncul setelah pesanan dibuat. Di sana kamu bisa melihat kode, paket, dan status pesanan.": "Open the order details link you received after placing your order to see your code, pack and status.",
    "Apakah pembayaran online sudah aktif?": "Are online payments available?",
    "Belum. HRZPLAY saat ini mencatat pesanan. Pembayaran online dan pengiriman otomatis belum tersedia. Jangan transfer ke rekening atau nomor pribadi.": "Not yet. HRZPLAY currently records orders. Online payments and automatic delivery are unavailable. Do not transfer money to personal accounts or numbers.",
    "Di mana favorit saya disimpan?": "Where are my saved games stored?",
    "Favorit dan game terakhir yang kamu buka tersimpan di browser ini. Riwayat game tidak memuat ID pemain atau data pesanan.": "Saved and recent games are stored in this browser. Game history excludes player IDs and order details.",
    "Belum ada favorit": "No saved games",
    "Belum ada game yang dilihat": "No recent games",
    "Tidak ada game yang cocok": "No matching games",
    "Tekan ikon penanda di sudut kartu untuk menyimpan game.": "Select the bookmark on a game card to save it.",
    "Game yang kamu buka dari beranda akan tampil di sini.": "Games you open from the homepage will appear here.",
    "Coba kata kunci lain atau reset filter.": "Try another keyword or reset the filters.",
    "Katalog": "Catalog",
    "Semua game": "All games",
    "Tampilan kartu": "Grid view",
    "Tampilan daftar": "List view",
    "Kartu": "Grid",
    "Daftar": "List",
    "Semua kategori": "All categories",
    "Urutkan": "Sort by",
    "Bawaan": "Default",
    "Nama A–Z": "Name A–Z",
    "Tersedia dulu": "Available first",
    "Game tidak ditemukan": "No matching games",
    "Gunakan ikon penanda pada kartu game untuk menyimpannya.": "Use the bookmark on a game card to save it.",
    "Coba judul lain atau hapus filter aktif.": "Try another title or clear the filters.",
    "Lihat semua game": "View all games",
    "Cara top up di HRZPLAY": "How to top up on HRZPLAY",
    "Pilih game": "Choose a game",
    "Buka game berstatus tersedia untuk melihat paket dan harga.": "Open an available game to see packs and prices.",
    "Cek nominal": "Review amount",
    "Pilih jumlah item yang ingin kamu beli. Periksa kembali total harganya.": "Choose an amount and review the total price.",
    "Periksa akun": "Check account details",
    "Pastikan ID pemain dan server sesuai sebelum membuat pesanan. Simpan kode pesananmu.": "Verify your player ID and server before placing your order. Save your order code.",
    "Lihat di Google Maps": "View on Google Maps",
    "Jelajahi": "Explore",
    "Tentang kami": "About us",
    "Cara top up": "How to top up",
    "Cara cek pesanan": "Order tracking",
    "Keamanan akun": "Account safety",
    "Buka kembali tautan detail yang muncul setelah kamu membuat pesanan. Kode dan status pesanan ada di halaman tersebut.": "Reopen the details link shown after placing your order. It contains your order code and status.",
    "Cek ID pemain dan server sebelum memesan. Jangan berikan kata sandi atau kode OTP kepada siapa pun.": "Check your player ID and server before ordering. Never share your password or one-time code.",
    "Kembali ke atas": "Back to top",
    "Jeda pergantian banner": "Pause banner rotation",
    "Putar banner otomatis": "Play banner rotation",
    "Penyimpanan browser tidak tersedia. Perubahan hanya berlaku selama halaman ini terbuka.": "Browser storage is unavailable. Changes only last while this page is open.",
    "Penyimpanan browser tidak tersedia. Favorit dan riwayat hanya aktif selama halaman terbuka.": "Browser storage is unavailable. Saved and recent games only last while this page is open."
};
    const en = (id,english) => language === 'en' ? english : id;

    // Hanya label antarmuka pada komponen HRZPLAY yang dikenal.
    // Nilai input, harga, konten berita, URL dan judul produk tidak diubah.
    const roots = [...document.querySelectorAll('#hrzBar,.ht-box,#hrzMenu,#hrzDock,#hmFallback,#homepage.hp,#hrzCatalog,.hfp')];
    const original = new WeakMap();
    function translate(text) {
        if (Object.hasOwn(copy,text)) return copy[text];
        return text
            .replace(/^Pilih paket (.+) dan cek harganya\.$/, 'Choose a $1 pack and check the price.')
            .replace(/^Tampilkan semua \((\d+)\)$/, 'Show all ($1)')
            .replace(/^Favorit (.+)$/, 'Save $1')
            .replace(/^Tampilkan (.+)$/, 'Show $1')
            .replace(/^([0-9]+) game\b/, (_,n) => n + (n === '1' ? ' game' : ' games'))
            .replace(/ · Tersedia$/, ' · Available')
            .replace(/ · Lihat paket$/, ' · View packs')
            .replace(/ · Belum tersedia, buka katalog$/, ' · Unavailable, open catalog')
            .replace(/\. Tersedia, lihat paket$/, '. Available, view packs')
            .replace(/\. Belum tersedia, lihat detail$/, '. Unavailable, view details')
            .replace(/^(© \d+ HRZPLAY\.) Hak cipta dilindungi\.$/, '$1 All rights reserved.');
    }
    function localize(node,attr) {
        const current = attr ? node.getAttribute(attr) : node.nodeValue;
        if (!current || !current.trim()) return;
        const record = original.get(node) || new Map();
        const saved = record.get(attr);
        const source = saved && saved.last === current ? saved.source : current;
        const phrase = source.trim();
        const output = language === 'en' ? source.replace(phrase, () => translate(phrase)) : source;
        if (output === current) return;
        record.set(attr,{source,last:output});
        original.set(node,record);
        if (attr) node.setAttribute(attr,output);
        else node.nodeValue = output;
    }
    const attrs = ['aria-label','title','placeholder'];
    function visit(node) {
        if (node.nodeType === Node.TEXT_NODE) { localize(node); return; }
        if (node.nodeType !== Node.ELEMENT_NODE ||
            node.matches('svg,script,style,textarea,[translate=no],.hp-story,.cg-info,.hp-tile h3,.hp-copy h2,.hm-icon,.ht-region,#htChoices')) return;
        attrs.forEach(key => { if (node.hasAttribute(key)) localize(node,key); });
        for (const child of node.childNodes) visit(child);
    }
    const observer = new MutationObserver(records => {
        if (language !== 'en') return;
        for (const r of records) {
            if (r.type === 'attributes') localize(r.target,r.attributeName);
            else if (r.type === 'characterData') localize(r.target);
            else r.addedNodes.forEach(visit);
        }
    });
    function applyLocale(value) {
        language = value === 'en' ? 'en' : 'id';
        document.documentElement.lang = language;
        get('htLang').textContent = language.toUpperCase();
        observer.disconnect();
        roots.forEach(root => {
            root.lang = language;
            visit(root);
            if (language === 'en') observer.observe(root,{childList:true,subtree:true,characterData:true,attributes:true,attributeFilter:attrs});
        });
    }
    applyLocale(language);
    window.addEventListener('storage',e => { if (e.key === prefKey && e.newValue !== document.documentElement.lang) location.reload(); });

    window.addEventListener('pageshow', e => {
        if (!e.persisted) return;
        const match = document.cookie.match(/(?:^|;\s*)hrz_locale=(id|en)(?:;|$)/);
        if (match && match[1] !== document.documentElement.lang) location.reload();
    });

    const lookup = bar.querySelector('.ht-lookup');
    const search = get('htQuery');
    const results = get('htResults');
    const mobile = matchMedia('(max-width:760px)');
    const controls = get('htFind');
    const games = [...document.querySelectorAll('#hmRows [data-slug]')];
    if (!games.length) search.removeAttribute?.('aria-controls');
    const clean = s => s.toLowerCase().replace(/[^a-z0-9]+/g,' ').trim();
    function suggest() {
        if (!games.length) { results.hidden = true; return; }
        const words = clean(search.value).split(' ').filter(Boolean);
        const found = games.filter(row => {
            const terms = clean(row.dataset.terms);
            return words.every(w => w.length < 3 ? terms.split(' ').some(a => a.startsWith(w)) : terms.replaceAll(' ','').includes(w));
        }).sort((a,b) => Number(b.dataset.ready) - Number(a.dataset.ready)).slice(0,5);
        const choices = get('htChoices');
        choices.replaceChildren();
        get('htHint').textContent = !found.length ? en('Cari judul lain atau buka katalog.','Try another title or open the catalog.') :
            words.length ? en('Hasil pencarian','Search results') : en('Pilihan game','Featured games');
        for (const row of found) {
            const a = document.createElement('a');
            const img = row.querySelector('img');
            if (img) a.append(img.cloneNode(false));
            const status = document.createElement('small');
            a.dataset.ready = row.dataset.ready;
            status.textContent = row.dataset.ready === '1' ? en('Tersedia','Available') : en('Belum tersedia','Unavailable');
            a.href = row.querySelector('a').href;
            a.append(row.querySelector('.hm-name').firstChild.textContent.trim(),status);
            a.addEventListener('click', () => {
                try {
                    const key = 'hrzplay.home.v1.recent';
                    const list = JSON.parse(localStorage.getItem(key) || '[]');
                    const next = [row.dataset.slug,...list.filter(id => id !== row.dataset.slug)].slice(0,40);
                    localStorage.setItem(key,JSON.stringify(next));
                    window.dispatchEvent(new StorageEvent('storage',{key,newValue:JSON.stringify(next)}));
                } catch {}
                hideSearch();
            });
            choices.append(a);
        }
        results.hidden = false;
    }
    function showSearch() {
        bar.classList.add('ht-open');
        controls.setAttribute('aria-expanded','true');
        search.focus();
        suggest();
    }
    function hideSearch(restore=false) {
        results.hidden = true;
        controls.setAttribute('aria-expanded','false');
        bar.classList.remove('ht-open');
        if (restore && mobile.matches) controls.focus();
    }
    controls.onclick = () => bar.classList.contains('ht-open') ? hideSearch(true) : showSearch();
    get('htDismiss').onclick = () => hideSearch(true);
    search.addEventListener('focus',suggest);
    search.addEventListener('input',suggest);
    search.addEventListener('click',suggest);
    lookup.addEventListener('focusout', () => requestAnimationFrame(() => {
        if (!lookup.contains(document.activeElement)) hideSearch();
    }));
    document.addEventListener('pointerdown', e => { if (!lookup.contains(e.target)) hideSearch(); });
    mobile.addEventListener('change', () => hideSearch());
    document.addEventListener('keydown', e => {
        if (e.key === '/' && !e.altKey && !e.ctrlKey && !e.metaKey && !e.target.isContentEditable &&
            !e.target.closest('input,select,textarea') && !document.querySelector('dialog:modal')) {
            e.preventDefault();
            showSearch();
            search.select();
        }
    },true);
    lookup.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            e.preventDefault();
            if (!mobile.matches) search.focus();
            hideSearch(true);
        }
        if (!results.hidden && ['ArrowDown','ArrowUp'].includes(e.key)) {
            e.preventDefault();
            const items = [search,...results.querySelectorAll('a,button')];
            const i = items.indexOf(document.activeElement);
            items[(i + items.length + (e.key === 'ArrowDown' ? 1 : -1)) % items.length].focus();
        }
    });

    const preferences = get('htSettings');
    const order = get('htOrder');
    const code = get('htCode');
    let timer;
    get('htLocale').onclick = () => {
        hideSearch();
        get('htPreferences').elements.locale.value = language;
        preferences.showModal();
        preferences.querySelector(':checked').focus();
    };
    get('htPreferences').onsubmit = event => {
        event.preventDefault();
        const selected = event.currentTarget.elements.locale.value === 'en' ? 'en' : 'id';
        persistLocale(selected);
        try { localStorage.setItem(prefKey, selected); } catch {}
        if (selected !== language && document.cookie.split(';').some(part => part.trim() === 'hrz_locale=' + selected)) { location.reload(); return; }
        applyLocale(selected);
        preferences.close();
        let note = en('Pilihan bahasa disimpan.','Language preference saved.');
        try { localStorage.setItem(prefKey,language); }
        catch { note = en('Bahasa diubah untuk halaman ini saja.','Language changed for this page only.'); }
        clearTimeout(timer);
        get('htToast').textContent = note;
        get('htToast').hidden = false;
        timer = setTimeout(() => get('htToast').hidden = true,2400);
    };
    get('htTrack').onclick = () => { hideSearch(); order.showModal(); };
    order.onclose = () => { code.value = ''; code.setCustomValidity(''); };
    code.oninput = () => code.setCustomValidity('');
    get('htCheck').onsubmit = event => {
        event.preventDefault();
        const id = code.value.trim();
        if (!/^[a-zA-Z0-9][a-zA-Z0-9_-]{2,63}$/.test(id)) {
            code.setCustomValidity(en('Periksa kode pesananmu.','Check your order code.'));
            code.reportValidity();
            return;
        }
        const url = event.currentTarget.dataset.url + '/' + encodeURIComponent(id);
        order.close();
        window.location.assign(url);
    };
    for (const modal of [preferences,order]) {
        modal.querySelector('[data-dismiss]').onclick = () => modal.close();
        modal.addEventListener('click', e => {
            if (e.target !== modal) return;
            const box = modal.getBoundingClientRect();
            if (e.clientX < box.left || e.clientX > box.right || e.clientY < box.top || e.clientY > box.bottom) modal.close();
        });
    }
})();

    </script>
    @stack('scripts')
</body>
</html>
