{{-- HRZPLAY • navigasi toko. Satu partial untuk desktop dan HP. --}}
@php
    $hmHome = route('home');
    $hmCatalog = route('games.index');
    $hmNews = route('news.index');
    $hmActive = match (true) {
        request()->routeIs('home') => 'home',
        request()->routeIs('games.index', 'games.show') => 'games',
        request()->routeIs('news.index', 'news.show') => 'news',
        request()->is('orders/*') => 'order',
        default => '',
    };
    $hmAssets = 'assets/images/hrz-menu/';
    $hmLogo = 'assets/images/HRZPLAY LOGO.webp';
    $hmGames = [
        'roblox' => ['Roblox', 'R', 'rbx robux'],
        'mobile-legends' => ['Mobile Legends', 'ML', 'mlbb bang bang diamond'],
        'free-fire' => ['Free Fire', 'FF', 'garena diamond'],
        'pubg-mobile' => ['PUBG Mobile', 'PUBG', 'pubgm uc'],
        'genshin-impact' => ['Genshin Impact', 'GI', 'hoyoverse genesis crystal'],
        'honor-of-kings' => ['Honor of Kings', 'HOK', 'token'],
        'valorant' => ['Valorant', 'V', 'valo vp riot points'],
        'call-of-duty-mobile' => ['Call of Duty Mobile', 'COD', 'codm cp'],
    ];
@endphp

<style>
/* Navigasi HRZPLAY. Tidak menggunakan kelas drawer lama. */
.hm {
    --hm-ink: var(--off-white,#e8edf2);
    --hm-ice: var(--ice-blue,#35b9d6);
    --hm-muted: #a7b8c8;
    --hm-edge: rgba(167,187,204,.16);
    --hm-bg: #0d151f;
    font: 500 14px/1.45 var(--font-sans,Arial,sans-serif);
    color: var(--hm-ink);
    background: var(--hm-bg);
    color-scheme: dark;
    box-sizing: border-box;
    text-align: left;
}
.hm *, .hm *::after { box-sizing: border-box; }
.hm [hidden], #hmFallback[hidden], .hm-panel:not([open]) { display: none !important; }
.hm :is(button,input,a,p,form) { margin: 0; padding: 0; border: 0; background: none; color: inherit; font: inherit; text-decoration: none; }
.hm :is(a,button), #hmFallback { -webkit-tap-highlight-color: transparent; cursor: pointer; }
.hm :focus-visible, #hmFallback:focus-visible { outline: 2px solid var(--hm-ice); outline-offset: -2px; }
.hm svg { width: 21px; height: 21px; flex: none; display: block; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linejoin: round; stroke-linecap: round; }
.hm-panel[open] {
    display: flex; flex-direction: column; position: fixed;
    inset: 0 auto 0 0; width: min(352px, 100vw - 26px); max-width: none;
    height: 100vh; height: 100dvh; max-height: none; z-index: 1250;
    margin: 0; padding: 0; border: 0; border-right: 1px solid var(--hm-edge);
    overflow: hidden; box-shadow: 10px 0 32px #0003;
}
.hm-panel::backdrop { background: rgba(2,7,13,.72); backdrop-filter: blur(3px); }
html.hm-locked, body.hm-locked { overflow: hidden; overscroll-behavior: none; }
.hm .hm-head {
    display: flex; align-items: center; flex: none; gap: 2px;
    padding: calc(14px + env(safe-area-inset-top,0px)) 12px 14px 21px;
    border-bottom: 1px solid var(--hm-edge);
}
.hm .hm-brand { display: inline-flex; gap: 9px; align-items: center; margin-right: auto; font: italic 900 23px/1 Arial,sans-serif; letter-spacing: -.055em; }
.hm .hm-brand img { width: 51px; height: 30px; object-fit: contain; }
.hm .hm-brand b { color: var(--hm-ice); }
.hm .hm-square, .hm .hm-search button { flex: none; width: 42px; height: 42px; display: grid; place-items: center; color: var(--hm-muted); border-radius: 10px; }
.hm .hm-square[aria-pressed=true] { color: var(--hm-ice); }
.hm .hm-scroll {
    flex: 1; min-height: 0; overflow-y: auto; overflow-x: hidden;
    scrollbar-width: thin; scrollbar-color: #364859 transparent;
    overscroll-behavior: contain; display: flex; flex-direction: column;
    padding: 18px 16px 0;
}
.hm .hm-scroll > * { flex: none; }
.hm .hm-search {
    display: flex; align-items: center; border-radius: 10px;
    border: 1px solid var(--hm-edge); background: #080f17; min-height: 46px;
}
.hm .hm-search:focus-within, .hm #hmOrder input:focus { border-color: var(--hm-ice); }
.hm .hm-search input { flex: 1; min-width: 0; outline: 0; height: 42px; }
.hm input::placeholder { color: var(--hm-muted); opacity: 1; }
.hm kbd { font: 11px/1.4 Arial,sans-serif; border: 1px solid var(--hm-edge); border-radius: 5px; padding: 2px 6px; margin-inline: 6px 10px; color: var(--hm-muted); }
.hm .hm-primary { display: grid; gap: 3px; margin-block: 16px; }
.hm .hm-primary :is(a,button:where(#hmCheck)), .hm .hm-help a {
    display: flex; align-items: center; gap: 13px; border-radius: 10px;
    padding: 0 13px; min-height: 45px; font-weight: 650; color: #ccd6e1;
}
.hm .hm-primary svg, .hm .hm-help svg { color: var(--hm-muted); }
.hm .hm-primary a[aria-current], .hm .hm-primary [aria-current] svg,
.hm .hm-help a[aria-current], .hm .hm-help [aria-current] svg, .hm #hmCheck[aria-current] {
    color: var(--hm-ice); background: rgba(53,185,214,.115);
}
.hm .hm-primary [aria-current] svg, .hm .hm-help [aria-current] svg { background: none; }
.hm #hmCheck span { margin-left: auto; }
.hm #hmCheck span::after { content: "+"; font: 20px/1 Arial,sans-serif; color: var(--hm-muted); }
.hm #hmCheck[aria-expanded=true] span::after { content: "−"; }
.hm #hmOrder { padding: 8px 10px 10px; }
.hm #hmOrder label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 7px; }
.hm #hmOrder div { display: flex; gap: 7px; }
.hm #hmOrder input { width: 100%; min-width: 0; padding: 0 10px; min-height: 44px; border: 1px solid var(--hm-edge); border-radius: 8px; background: #080f17; }
.hm #hmOrder button { border-radius: 8px; padding-inline: 16px; font-weight: 800; background: var(--hm-ice); color: #08161c; }
.hm #hmOrder p, .hm #hmLocal, .hm #hmMessage { font-size: 12px; color: var(--hm-muted); margin-block: 8px; line-height: 1.6; }
.hm .hm-library { border-block: 1px solid var(--hm-edge); padding-bottom: 10px; }
.hm .hm-tabs { display: flex; align-items: center; justify-content: space-between; gap: 6px; margin: 5px 5px 9px; }
.hm .hm-tabs button { position: relative; color: var(--hm-muted); font-weight: 700; font-size: 13px; min-height: 44px; }
.hm #hmCount { color: var(--hm-ice); font-size: 11px; }
.hm .hm-tabs button[aria-pressed=true] { color: white; }
.hm .hm-tabs button[aria-pressed=true]::after { content: ""; position: absolute; inset: auto 0 0; height: 2px; background: var(--hm-ice); }
.hm .hm-row { display: flex; align-items: center; min-width: 0; padding: 2px; border-radius: 10px; }
.hm .hm-row a { display: flex; flex: 1; min-width: 0; align-items: center; padding: 5px; gap: 12px; border-radius: 9px; }
.hm .hm-icon { position: relative; display: grid; place-items: center; width: 40px; height: 40px; flex: none; overflow: hidden; border-radius: 10px; background: #243847; color: var(--hm-ice); font: italic 800 12px Arial; }
.hm .hm-icon img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: 50% 35%; }
.hm .hm-name { min-width: 0; overflow-wrap: anywhere; font-size: 14px; font-weight: 700; letter-spacing: -.015em; }
.hm .hm-name small { display: block; color: var(--hm-muted); font-size: 11px; font-weight: 500; margin-top: 2px; }
.hm [data-ready="1"] small { color: #8cd9ba; }
.hm .hm-row svg { width: 18px; height: 18px; }
.hm .hm-row [aria-pressed=true] svg { fill: currentColor; }
.hm .hm-more { display: block; width: 100%; color: var(--hm-ice); min-height: 42px; font-weight: 700; font-size: 13px; border-radius: 8px; }
.hm .hm-help { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; padding-block: 10px; }
.hm .hm-help a { padding: 0 7px; gap: 8px; font-size: 13px; }
.hm .hm-help svg { width: 18px; height: 18px; }
.hm .hm-night { display: block; width: calc(100% + 32px); max-width: none; height: 96px; object-fit: cover; object-position: 85% bottom; margin: auto -16px 0; mask-image: linear-gradient(transparent,#000 42%); }
.hm-dock, #hmPin { display: none; }
#hmFallback:not([hidden]) { position: fixed; left: 12px; top: 12px; z-index: 1190; display: grid; place-items: center; border-radius: 10px; border: 1px solid var(--hm-edge); width: 46px; height: 46px; }
@media (min-width: 1200px) {
    .hm #hmPin { display: grid; }
    body.hm-pinned .hm-panel[open] { width: 320px; box-shadow: none; }
    body.hm-pinned .storefront-main { width: calc(100% - 320px) !important; margin-left: 320px !important; min-width: 0; }
}
@media (max-width: 960px) {
    .hm-panel[open] { width: min(352px,100vw - 20px); }
    .hm .hm-scroll { padding-bottom: env(safe-area-inset-bottom,0px); }
    .hm .hm-search input, .hm #hmOrder input { font-size: 16px; }
    .hm kbd { display: none; }
    .hm-dock {
        position: fixed; z-index: 1100; display: grid; grid-template-columns: repeat(5,minmax(0,1fr));
        width: min(540px,100% - 20px); left: 50%; transform: translateX(-50%);
        bottom: calc(10px + env(safe-area-inset-bottom,0px)); padding: 5px;
        border: 1px solid var(--hm-edge); border-radius: 17px; box-shadow: 0 10px 28px #0006;
    }
    .hm-dock :is(a,button) { display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 55px; color: var(--hm-muted); font-size: 11px; font-weight: 700; gap: 4px; border-radius: 12px; }
    .hm-dock [aria-current] { color: var(--hm-ice); background: rgba(53,185,214,.12); }
    body.hm-locked .hm-dock, body:has(input:focus,textarea:focus,select:focus,dialog[open]) .hm-dock { visibility: hidden; }
    .storefront-main:has(.hm-panel), body:has(.hm-panel) .storefront-main { padding-bottom: calc(92px + env(safe-area-inset-bottom,0px)); }
}
@media (max-width: 360px) {
    .hm .hm-tabs button, .hm .hm-help a { font-size: 12px; }
    .hm .hm-scroll { padding-inline: 12px; }
    .hm .hm-night { width: calc(100% + 24px); margin-inline: -12px; }
    .hm-dock :is(a,button) { font-size: 10px; }
}
@media (hover:hover) {
    .hm .hm-primary :is(a,button):not([aria-current]):hover, .hm .hm-square:hover,
    .hm .hm-help a:hover, .hm .hm-more:hover, .hm .hm-row:hover { background: #ffffff0b; color: white; }
}

/* =========================================================
   HRZPLAY — SIDEBAR MOTION
========================================================= */

.hm-panel {
    transform: translateX(0);
    backface-visibility: hidden;
}

.hm-panel[open]:modal {
    animation: hmEnter 460ms cubic-bezier(.22, 1, .36, 1) both;
}

.hm-panel[open]:modal::backdrop {
    animation: hmBackdropEnter 320ms ease both;
}

.hm-panel[open].hm-closing {
    animation: hmExit 320ms cubic-bezier(.4, 0, .2, 1) both;
    pointer-events: none;
}

.hm-panel[open].hm-closing::backdrop {
    animation: hmBackdropExit 300ms ease both;
}

@keyframes hmEnter {
    from {
        transform: translateX(-101%);
    }

    to {
        transform: translateX(0);
    }
}

@keyframes hmExit {
    from {
        transform: translateX(0);
    }

    to {
        transform: translateX(-101%);
    }
}

@keyframes hmBackdropEnter {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes hmBackdropExit {
    from { opacity: 1; }
    to { opacity: 0; }
}

/* Micro-interactions */

.hm :is(a, button) {
    transition:
        background-color 180ms ease,
        color 180ms ease,
        border-color 180ms ease;
}

.hm .hm-scroll {
    overscroll-behavior: contain;
    -webkit-overflow-scrolling: touch;
}

@media (prefers-reduced-motion: reduce) {
    .hm-panel,
    .hm-panel::backdrop {
        animation: none !important;
        transition: none !important;
    }
}

</style>
<svg width="0" height="0" aria-hidden="true" style="position:absolute;overflow:hidden" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <symbol id="hm-home" viewBox="0 0 24 24"><path d="M3 10 12 3l9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1Z"/></symbol>
        <symbol id="hm-games" viewBox="0 0 24 24"><path d="M8 6h8c3 0 4 2 5 6l1 5c0 3-3 4-5 2l-2-2H9l-2 2c-2 2-5 1-5-2l1-5c1-4 2-6 5-6Z"/><path d="M6 12h4m-2-2v4m7-3h.1m2.4 2h.1"/></symbol>
        <symbol id="hm-news" viewBox="0 0 24 24"><path d="M3 4h14v14a2 2 0 0 0 4 0V8h-4m2 12H6a3 3 0 0 1-3-3Z"/><path d="M7 8h6M7 12h6m-6 4h3"/></symbol>
        <symbol id="hm-save" viewBox="0 0 24 24"><path d="M5 4a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v17l-7-5-7 5z"/></symbol>
        <symbol id="hm-list" viewBox="0 0 24 24"><path d="M5 3h14v18l-3.5-2-3.5 2-3.5-2L5 21zM9 8h6m-6 4h4"/></symbol>
        <symbol id="hm-find" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="7"/><path d="m16 16 5 5"/></symbol>
        <symbol id="hm-menu" viewBox="0 0 24 24"><path d="M3 5h18M3 12h18M3 19h12"/></symbol>
        <symbol id="hm-close" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></symbol>
        <symbol id="hm-pin" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M10 4v16M6.5 8v3"/></symbol>
        <symbol id="hm-category" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></symbol>
        <symbol id="hm-help" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M9 9a3 3 0 1 1 4.4 2.7Q12 12.5 12 14m0 3h.01"/></symbol>
        <symbol id="hm-guide" viewBox="0 0 24 24"><path d="M12 6Q8 3 2 5v14q6-2 10 1 4-3 10-1V5q-6-2-10 1v14"/></symbol>
    </defs>
</svg>

<dialog class="hm hm-panel" id="hrzMenu" aria-label="Menu HRZPLAY" lang="id"
    data-current="{{ $hmActive }}" data-orders="{{ url('/orders') }}">
    <div class="hm-head">
        <a href="{{ $hmHome }}" class="hm-brand" aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'HRZPLAY home' : 'HRZPLAY, beranda' }}">
            @if (is_file(public_path($hmLogo)))
            @endif
            <span>HRZ<b>PLAY</b></span>
        </a>
        <button class="hm-square" id="hmPin" type="button" aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'Pin sidebar' : 'Sematkan sidebar' }}" title="{{ request()->cookie('hrz_locale') === 'en' ? 'Pin sidebar' : 'Sematkan sidebar' }}" aria-pressed="false">
            <svg aria-hidden="true"><use href="#hm-pin"/></svg>
        </button>
        <button class="hm-square" id="hmClose" type="button" aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'Close menu' : 'Tutup menu' }}" title="{{ request()->cookie('hrz_locale') === 'en' ? 'Close menu' : 'Tutup menu' }}" autofocus>
            <svg aria-hidden="true"><use href="#hm-close"/></svg>
        </button>
    </div>
    <div class="hm-scroll" data-lenis-prevent>
        <form class="hm-search" action="{{ $hmCatalog }}" method="get" role="search">
            <button type="submit" aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'Search catalog' : 'Cari di katalog' }}"><svg aria-hidden="true"><use href="#hm-find"/></svg></button>
            <input type="search" name="search" id="hmQuery" placeholder="{{ request()->cookie('hrz_locale') === 'en' ? 'Search games or items' : 'Cari game atau item' }}" aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'Search games or items' : 'Cari game atau item' }}" autocomplete="off" maxlength="90" enterkeyhint="search">
            <kbd aria-hidden="true">Ctrl K</kbd>
        </form>

        <nav class="hm-primary" aria-label="Menu utama">
            <a data-page="home" href="{{ $hmHome }}"><svg aria-hidden="true"><use href="#hm-home"/></svg>{{ request()->cookie('hrz_locale') === 'en' ? 'Home' : 'Beranda' }}</a>
            <a data-page="games" href="{{ $hmCatalog }}"><svg aria-hidden="true"><use href="#hm-games"/></svg>{{ request()->cookie('hrz_locale') === 'en' ? 'Game top-ups' : 'Top up game' }}</a>
            <a data-page="kategori" href="{{ $hmHome }}#kategori"><svg aria-hidden="true"><use href="#hm-category"/></svg>{{ request()->cookie('hrz_locale') === 'en' ? 'Categories' : 'Kategori' }}</a>
            <a data-page="news" href="{{ $hmNews }}"><svg aria-hidden="true"><use href="#hm-news"/></svg>Berita &amp; info</a>
            <a data-page="api-docs" href="{{ route('developer.docs.index') }}"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="m8 6-6 6 6 6m8-12 6 6-6 6m-3-14-2 16"/></svg>API Documentation</a>
            <button type="button" id="hmCheck" data-page="order" aria-expanded="false" aria-controls="hmOrder">
                <svg aria-hidden="true"><use href="#hm-list"/></svg>{{ request()->cookie('hrz_locale') === 'en' ? 'Track order' : 'Cek pesanan' }}<span aria-hidden="true"></span>
            </button>
            <form id="hmOrder" autocomplete="off" hidden>
                <label for="hmCode">{{ request()->cookie('hrz_locale') === 'en' ? 'Order code' : 'Kode pesanan' }}</label>
                <div><input id="hmCode" placeholder="Kode HRZPLAY" autocomplete="off" spellcheck="false" required maxlength="64" pattern="[A-Za-z0-9][A-Za-z0-9_\-]{2,63}" title="Gunakan 3–64 huruf, angka, tanda hubung, atau garis bawah."><button type="submit">{{ request()->cookie('hrz_locale') === 'en' ? 'Check' : 'Cek' }}</button></div>
                <p>{{ request()->cookie('hrz_locale') === 'en' ? 'Find your code on the order details page.' : 'Kode ada di halaman detail pesanan.' }}</p>
            </form>
        </nav>

        <section class="hm-library" aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'Game collection' : 'Koleksi game' }}">
            <div class="hm-tabs" role="group" aria-label="Tampilkan game">
                <button type="button" data-view="all" aria-pressed="true">{{ request()->cookie('hrz_locale') === 'en' ? 'Games' : 'Game' }}</button>
                <button type="button" data-view="saved" aria-pressed="false">{{ request()->cookie('hrz_locale') === 'en' ? 'Saved' : 'Favorit' }}<span id="hmCount">0</span></button>
                <button type="button" data-view="recent" aria-pressed="false">{{ request()->cookie('hrz_locale') === 'en' ? 'Recent' : 'Terakhir dilihat' }}</button>
            </div>
            <p id="hmMessage" role="status" hidden></p>
            <div id="hmRows">
                @foreach ($hmGames as $hmSlug => [$hmTitle, $hmMark, $hmTerms])
                    @php
                        $hmIcon = 'assets/icon/' . ($hmSlug === 'call-of-duty-mobile' ? 'call-of-duty' : $hmSlug) . '.webp';
                        $hmImage = is_file(public_path($hmIcon)) ? $hmIcon : $hmAssets . $hmSlug . '.webp';
                        $hmLive = filter_var(config('games.availability.' . $hmSlug, false), FILTER_VALIDATE_BOOLEAN);
                    @endphp
                    <div class="hm-row" data-slug="{{ $hmSlug }}" data-terms="{{ $hmTitle }} {{ $hmMark }} {{ $hmTerms }}" data-ready="{{ $hmLive ? '1' : '0' }}">
                        <a href="{{ route('games.show', $hmSlug) }}">
                            <span class="hm-icon" aria-hidden="true">{{ $hmMark }}
                                @if (is_file(public_path($hmImage)))
                                    <img src="{{ asset($hmImage) }}" alt="" width="40" height="40" loading="lazy">
                                @endif
                            </span>
                            <span class="hm-name">{{ $hmTitle }}<small>{{ $hmLive ? 'Tersedia' : 'Belum tersedia' }}</small></span>
                        </a>
                        <button class="hm-square" type="button" aria-label="Favorit {{ $hmTitle }}" aria-pressed="false">
                            <svg aria-hidden="true"><use href="#hm-save"/></svg>
                        </button>
                    </div>
                @endforeach
            </div>
            <button type="button" class="hm-more" id="hmMore" hidden>Tampilkan semua</button>
            <p id="hmLocal" hidden>{{ request()->cookie('hrz_locale') === 'en' ? 'Browser storage is unavailable. Changes only last while this page is open.' : 'Penyimpanan browser tidak tersedia. Perubahan hanya berlaku selama halaman ini terbuka.' }}</p>
        </section>

        <nav class="hm-help" aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'Help' : 'Bantuan' }}">
            <a data-page="cara-topup" href="{{ $hmHome }}#cara-topup"><svg aria-hidden="true"><use href="#hm-guide"/></svg>{{ request()->cookie('hrz_locale') === 'en' ? 'How to order' : 'Cara pesan' }}</a>
            <a data-page="faq" href="{{ $hmHome }}#faq"><svg aria-hidden="true"><use href="#hm-help"/></svg>{{ request()->cookie('hrz_locale') === 'en' ? 'Help' : 'Bantuan' }}</a>
        </nav>
        @if (is_file(public_path($hmAssets . 'waru-night.webp')))
            <img class="hm-night" src="{{ asset($hmAssets . 'waru-night.webp') }}" alt="" loading="lazy">
        @endif
    </div>
</dialog>

<nav class="hm hm-dock" id="hrzDock" aria-label="Navigasi cepat" lang="id">
    <a data-page="home" href="{{ $hmHome }}"><svg aria-hidden="true"><use href="#hm-home"/></svg>{{ request()->cookie('hrz_locale') === 'en' ? 'Home' : 'Beranda' }}</a>
    <a data-page="games" href="{{ $hmCatalog }}"><svg aria-hidden="true"><use href="#hm-games"/></svg>{{ request()->cookie('hrz_locale') === 'en' ? 'Top up' : 'Top up' }}</a>
    <button type="button" id="hmSaved" aria-controls="hrzMenu" aria-haspopup="dialog"><svg aria-hidden="true"><use href="#hm-save"/></svg>{{ request()->cookie('hrz_locale') === 'en' ? 'Saved' : 'Favorit' }}</button>
    <a data-page="news" href="{{ $hmNews }}"><svg aria-hidden="true"><use href="#hm-news"/></svg>{{ request()->cookie('hrz_locale') === 'en' ? 'News' : 'Berita' }}</a>
    <button type="button" data-hm-toggle aria-controls="hrzMenu" aria-haspopup="dialog" aria-expanded="false"><svg aria-hidden="true"><use href="#hm-menu"/></svg>Menu</button>
</nav>
<button id="hmFallback" class="hm" type="button" data-hm-toggle hidden aria-label="{{ request()->cookie('hrz_locale') === 'en' ? 'Open menu' : 'Buka menu' }}" aria-controls="hrzMenu" aria-expanded="false">
    <svg aria-hidden="true"><use href="#hm-menu"/></svg>
</button>
<script>
(() => {
    function setupMenu() {
        const panel = document.getElementById('hrzMenu');
        if (!panel || panel.dataset.mounted) return;
        panel.dataset.mounted = '1';
        const el = id => document.getElementById(id);
        const dock = el('hrzDock');
        const fallback = el('hmFallback');
        const main = document.querySelector('.storefront-main');
        const canPin = matchMedia('(min-width: 1200px)');
        const mobile = matchMedia('(max-width: 960px)');
        const triggers = [...new Set(document.querySelectorAll(
            '#storefrontSidebarToggle,#storefrontDesktopToggle,#storefrontDesktopSidebarToggle,.storefront-mobile-toggle,.storefront-desktop-toggle,[aria-controls="storefrontSidebar"],[data-hm-toggle]'
        ))];
        const pin = el('hmPin');
        const search = el('hmQuery');
        const scroll = panel.querySelector('.hm-scroll');
        const order = el('hmOrder');
        const code = el('hmCode');
        const check = el('hmCheck');
        const tabs = [...panel.querySelectorAll('[data-view]')];
        const rows = [...panel.querySelectorAll('[data-slug]')];
        const lookup = new Map(rows.map(row => [row.dataset.slug,row]));
        const prefix = 'hrzplay.home.v1.';
        const pref = 'hrzplay.menu.pinned';
        const storage = {
            get(key) {
                try { return localStorage.getItem(key); }
                catch { el('hmLocal').hidden = false; return null; }
            },
            put(key,value) {
                try { localStorage.setItem(key,value); }
                catch { el('hmLocal').hidden = false; }
            }
        };
        function read(key) {
            try {
                const list = JSON.parse(storage.get(prefix + key) || '[]');
                return Array.isArray(list) ? [...new Set(list.filter(id => typeof id === 'string'))] : [];
            } catch { return []; }
        }
        let saved = new Set(read('saved'));
        let recent = read('recent');
        let group = 'all', expanded = false;
        let state = 'closed', returnTo = null;
        let pinned = storage.get(pref) === 'yes';
        if (!main) pin.hidden = true;
        document.body.append(panel, dock, fallback);

        const normalize = value => value.toLowerCase().replace(/[^a-z0-9]+/g,' ').trim();
        // Utamakan Mobile Legends dan Roblox, kemudian game lain yang tersedia.
        const rank = row => {
            if (row.dataset.slug === 'mobile-legends') return 0;
            if (row.dataset.slug === 'roblox') return 1;
            return row.dataset.ready === '1' ? 2 : 3;
        };
        const defaultRows = [...rows].sort((a,b) => rank(a) - rank(b));
        function render() {
            const q = normalize(search.value);
            const tokens = q.split(' ').filter(Boolean);
            let entries = defaultRows;
            if (q) {
                entries = entries.filter(row => {
                    const terms = normalize(row.dataset.terms);
                    return tokens.every(token => token.length < 3
                        ? terms.split(' ').some(word => word.startsWith(token))
                        : terms.replaceAll(' ','').includes(token));
                });
            } else if (group === 'saved') entries = entries.filter(row => saved.has(row.dataset.slug));
            else if (group === 'recent') entries = recent.map(id => lookup.get(id)).filter(Boolean);
            const visible = new Set(expanded || q ? entries : entries.slice(0,3));
            const list = el('hmRows');
            const ordered = [...entries,...rows.filter(row => !entries.includes(row))];
            if (ordered.some((row,i) => list.children[i] !== row)) list.append(...ordered);
            rows.forEach(row => {
                row.hidden = !visible.has(row);
                row.querySelector('button').setAttribute('aria-pressed', String(saved.has(row.dataset.slug)));
            });
            tabs.forEach(tab => tab.setAttribute('aria-pressed',String(tab.dataset.view === group)));
            el('hmCount').textContent = rows.filter(row => saved.has(row.dataset.slug)).length;
            el('hmMore').hidden = Boolean(q) || entries.length <= 3;
            el('hmMore').textContent = expanded ? 'Lebih sedikit' : 'Tampilkan semua (' + entries.length + ')';
            el('hmMore').setAttribute('aria-expanded',String(expanded));
            const message = el('hmMessage');
            message.hidden = entries.length > 0;
            message.textContent = q ? 'Tidak ada hasil di sini. Tekan Enter untuk mencari di katalog.' :
                group === 'saved' ? 'Tekan ikon penanda di samping game untuk menyimpannya.' :
                'Game yang kamu buka akan muncul di sini.';
        }
        function sync() {
            if (el('hmLocal').hidden) {
                saved = new Set(read('saved'));
                recent = read('recent');
            }
            render();
        }
        function changeGroup(value) {
            group = value;
            search.value = '';
            expanded = false;
            sync();
        }
        tabs.forEach(tab => tab.addEventListener('click', () => changeGroup(tab.dataset.view)));
        search.addEventListener('input', () => {
            group = 'all';
            expanded = false;
            scroll.scrollTop = 0;
            render();
        });
        el('hmMore').addEventListener('click', () => { expanded = !expanded; render(); });
        rows.forEach(row => {
            const id = row.dataset.slug;
            const save = row.querySelector('button');
            const visit = row.querySelector('a');
            save.addEventListener('click', () => {
                if (el('hmLocal').hidden) saved = new Set(read('saved'));
                if (saved.has(id)) saved.delete(id);
                else saved.add(id);
                storage.put(prefix + 'saved', JSON.stringify([...saved]));
                render();
                if (row.hidden) tabs[1].focus({preventScroll:true});
                else save.focus({preventScroll:true});
                // Sinkronkan koleksi homepage atau katalog pada tab browser yang sama.
                window.dispatchEvent(new StorageEvent('storage', {key: prefix + 'saved',newValue:JSON.stringify([...saved])}));
            });
            function remember() {
                if (el('hmLocal').hidden) recent = read('recent');
                recent = [id,...recent.filter(item => item !== id)].slice(0,40);
                storage.put(prefix + 'recent',JSON.stringify(recent));
                window.dispatchEvent(new StorageEvent('storage',{key:prefix+'recent',newValue:JSON.stringify(recent)}));
            }
            visit.addEventListener('click',remember);
            visit.addEventListener('auxclick',e => { if (e.button === 1) remember(); });
        });

        function updateCurrent() {
            const section = location.hash.slice(1);
            const anchor = panel.dataset.current === 'home' && ['kategori','cara-topup','faq'].includes(section);
            [panel,dock].forEach(root => {
                const key = root === panel && anchor ? section : panel.dataset.current;
                root.querySelectorAll('[data-page]').forEach(node => {
                    if (node.dataset.page === key) node.setAttribute('aria-current',anchor && root === panel ? 'location' : 'page');
                    else node.removeAttribute('aria-current');
                });
            });
        }
        function setOrder(open) {
            order.hidden = !open;
            check.setAttribute('aria-expanded',String(open));
            if (open) code.focus();
            else code.value = '';
        }
        check.addEventListener('click', () => setOrder(order.hidden));
        code.addEventListener('input', () => {
            code.value = code.value.trim();
            code.setCustomValidity('');
        });
        order.addEventListener('submit', e => {
            e.preventDefault();
            const id = code.value.trim();
            if (!/^[a-zA-Z0-9][a-zA-Z0-9_-]{2,63}$/.test(id)) {
                code.setCustomValidity('Periksa kembali format kode pesanan.');
                code.reportValidity();
                return;
            }
            const destination = panel.dataset.orders + '/' + encodeURIComponent(id);
            code.value = '';
            window.location.assign(destination);
        });

        function buttonState() {
            const open = state !== 'closed';
            const fixed = state === 'pinned';
            document.body.classList.toggle('hm-pinned',fixed);
            document.body.classList.toggle('hm-locked',state === 'modal');
            document.documentElement.classList.toggle('hm-locked',state === 'modal');
            if (state === 'modal') {
    window.hrzLenis?.stop();
} else {
    window.hrzLenis?.start();
}
            pin.setAttribute('aria-pressed',String(fixed));
            pin.title = fixed ? 'Lepas sematan' : 'Sematkan sidebar';
            pin.setAttribute('aria-label',pin.title);
            triggers.forEach(button => {
                button.setAttribute('aria-expanded',String(open));
                button.setAttribute('aria-controls','hrzMenu');
                button.setAttribute('aria-label',open ? 'Tutup menu' : 'Buka menu');
            });
            fallback.hidden = mobile.matches || open || triggers.some(button =>
                button !== fallback && !dock.contains(button) && button.getClientRects().length > 0
            );
        }
        function setState(next,restore = false) {
            if (next === state) { buttonState(); return; }
            if (panel.open) panel.close();
            state = next;
            if (next === 'pinned') {
                panel.setAttribute('open','');
                panel.setAttribute('role','complementary');
            } else {
                panel.removeAttribute('role');
                if (next === 'modal') panel.showModal();
            }
            buttonState();
            if (next === 'closed') {
                setOrder(false);
                search.value = '';
                group = 'all';
                expanded = false;
                if (restore && returnTo?.isConnected) returnTo.focus({preventScroll:true});
            } else {
                sync();
                scroll.scrollTop = 0;
            }
        }

let closing = false;

function close(restore = true) {
    if (state === 'closed' || closing) return;

    if (state === 'pinned') {
        pinned = false;
        storage.put(pref, 'no');

        setState('closed', restore);
        return;
    }

    const reducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    ).matches;

    if (reducedMotion || !restore) {
        setState('closed', restore);
        return;
    }

    closing = true;

    panel.classList.add('hm-closing');

    let fallbackTimer;

    const finishClose = () => {
        if (!closing) return;

        clearTimeout(fallbackTimer);

        panel.removeEventListener(
            'animationend',
            onAnimationEnd
        );

        panel.classList.remove('hm-closing');

        closing = false;

        if (state === 'modal') {
            setState('closed', restore);
        }
    };

    const onAnimationEnd = (event) => {
        if (
            event.target === panel &&
            event.animationName === 'hmExit'
        ) {
            finishClose();
        }
    };

    panel.addEventListener(
        'animationend',
        onAnimationEnd
    );

    fallbackTimer = setTimeout(finishClose, 380);
}

        function open(button) {
            returnTo = button || document.activeElement;
            setState('modal');
        }
        triggers.forEach(button => button.addEventListener('click', e => {
            e.preventDefault();
            if (state !== 'closed') close();
            else open(button);
        }));
        el('hmClose').addEventListener('click', () => close());
        el('hmSaved').addEventListener('click', e => {
            open(e.currentTarget);
            changeGroup('saved');
            tabs[1].focus();
            tabs[1].scrollIntoView({block:'center'});
        });
        pin.addEventListener('click', () => {
            if (!canPin.matches || !main) return;
            pinned = state !== 'pinned';
            storage.put(pref,pinned ? 'yes' : 'no');
            setState(pinned ? 'pinned' : 'modal');
            pin.focus({preventScroll:true});
        });
        panel.addEventListener('cancel', e => { e.preventDefault(); close(); });
        panel.addEventListener('click', e => {
            if (state !== 'modal') return;
            if (e.target.closest('a[href]')) close(false);
            else if (e.target === panel && e.clientX >= panel.getBoundingClientRect().right) close();
        });
        document.addEventListener('keydown', e => {
            if (!(e.ctrlKey || e.metaKey) || e.key.toLowerCase() !== 'k' || e.altKey || e.defaultPrevented) return;
            if (document.querySelector('dialog[open]:not(#hrzMenu)')) return;
            e.preventDefault();
            if (state === 'closed') open(document.activeElement);
            search.focus();
            search.select();
        });
        function adapt() {
            setState(pinned && canPin.matches && main ? 'pinned' : 'closed');
        }
        canPin.addEventListener('change',adapt);
        mobile.addEventListener('change',adapt);
        window.addEventListener('hashchange',updateCurrent);
        window.addEventListener('storage',e => { if (!e.key || e.key.startsWith(prefix)) sync(); });
        window.addEventListener('pageshow',e => { if (e.persisted) { adapt(); sync(); updateCurrent(); } });
        document.addEventListener('click',e => {
            if (state === 'pinned' && e.target.closest('.hp-save,.cg-save,[data-visit],.cg-open,#hpClear,#cgClear')) sync();
        });
        updateCurrent();
        render();
        adapt();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',setupMenu,{once:true});
    else setupMenu();
})();

</script>
