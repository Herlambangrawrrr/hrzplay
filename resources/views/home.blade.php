@extends('layouts.storefront')

@section('title', __('browse.hrzplay_game_top_ups_digital'))
@section('description', __('browse.find_games_check_pack_availability'))

@section('content')
@php
    // Kunci berupa slug. Isi setiap baris berupa judul, kategori, jenis produk, kata kunci pencarian
    $hpTitles = [
        'roblox' => ['Roblox Robux by Username', 'Platform', 'Robux', 'rbx'],
        'mobile-legends' => ['Mobile Legends', 'MOBA', 'Diamond', 'ml mlbb bang bang'],
        'free-fire' => ['Free Fire', 'Battle Royale', 'Diamond', 'ff garena'],
        'pubg-mobile' => ['PUBG Mobile', 'Battle Royale', 'UC', 'pubgm battlegrounds'],
        'genshin-impact' => ['Genshin Impact', 'RPG', 'Genesis Crystal', 'gi hoyoverse'],
        'honor-of-kings' => ['Honor of Kings', 'MOBA', 'Token', 'hok'],
        'valorant' => ['Valorant', 'FPS', 'Valorant Points', 'valo vp riot'],
        'call-of-duty-mobile' => ['Call of Duty Mobile', 'FPS', 'CP', 'cod codm'],
    ];
    $hpGames = [];
    $hpCatalog = route('games.index');
    $hpPath = 'assets/images/games/';
    foreach ($hpTitles as $slug => [$name, $genre, $unit, $keywords]) {
        $available = filter_var(config('games.availability.' . $slug, false), FILTER_VALIDATE_BOOLEAN);
        $hpGames[$slug] = compact('slug', 'name', 'genre', 'unit', 'keywords', 'available') + [
            'image' => asset($hpPath . $slug . '.webp'),
            'url' => $available ? route('games.show', $slug) : $hpCatalog,
        ];
    }

    $hpFeatures = [];
    foreach (['roblox', 'joki-avatar', 'mobile-legends', 'pubg-mobile', 'valorant'] as $key) {
        $featured = $hpGames[$key] ?? [
            'name' => 'Joki Avatar Roblox', 'slug' => 'joki-avatar', 'genre' => 'Roblox',
            'unit' => 'Joki Avatar', 'image' => asset($hpPath . 'Joki-Ava-Roblox.webp'),
            'available' => false, 'url' => $hpCatalog,
        ];
        $featured['cover'] = $key === 'roblox' ? asset($hpPath . 'Roblox.webp') : $featured['image'];
        if ($key === "mobile-legends" && is_file(public_path("assets/images/home/hrz-spotlight.webp"))) {
            $featured["cover"] = asset("assets/images/home/hrz-spotlight.webp");
        }
        $featured['caption'] = $key === 'joki-avatar'
            ? __('browse.see_avatar_services_and_terms')
            : ($featured['available'] ? __('browse.choose_a_unit_pack_and', ['unit' => $featured['unit']]) : __('browse.no_packs_available_yet_explore'));
        $hpFeatures[] = $featured;
    }
    $hpNews = collect($latestNews ?? [])->take(3);

    // Gunakan kontak WhatsApp yang sama dengan footer.
    $hpWhatsApp = trim((string) config('hrzplay.social.whatsapp', ''));
    $hpHasWhatsApp = filter_var($hpWhatsApp, FILTER_VALIDATE_URL)
        && parse_url($hpWhatsApp, PHP_URL_SCHEME) === 'https'
        && trim((string) parse_url($hpWhatsApp, PHP_URL_PATH), '/') !== '';
@endphp

<style>
/* Identitas lokal. Seluruh aturan terbatas pada halaman beranda. */
#homepage.hp {
    --hp-ink: var(--off-white, #e8edf2);
    --hp-brand: var(--ice-blue, #35b9d6);
    --hp-muted: #a7b7c5;
    --hp-line: rgba(162, 186, 206, .18);
    --hp-gap: clamp(12px, 1.5vw, 20px);
    width: min(1200px, 100% - 2 * clamp(16px, 4vw, 48px));
    min-width: 0;
    margin: clamp(18px, 2vw, 30px) auto 64px;
    color: var(--hp-ink);
    font: 500 14px/1.55 var(--font-sans, Arial, sans-serif);
}
.hp *, .hp *::before, .hp *::after { box-sizing: border-box; }
.hp [hidden] { display: none !important; }
.hp :is(h2,h3,p) { margin: 0; padding: 0; }
.hp :is(a,button,input,select,summary) { -webkit-tap-highlight-color: transparent; }
.hp :is(button,input,select) { font: inherit; color: inherit; margin: 0; padding: 0; border: 0; background: none; }
.hp :is(button,select,summary) { cursor: pointer; }
.hp a { text-decoration: none; color: inherit; }
.hp :focus-visible { outline: 3px solid var(--hp-brand); outline-offset: 3px; }
.hp svg { display: block; width: 19px; height: 19px; stroke: currentColor; stroke-width: 1.85; stroke-linecap: round; stroke-linejoin: round; fill: none; }
.hp h2 { font-size: clamp(24px, 2.35vw, 32px); letter-spacing: -.045em; font-weight: 800; line-height: 1.2; }
.hp h3 { font-size: 17px; font-weight: 750; line-height: 1.35; letter-spacing: -.025em; overflow-wrap: anywhere; }
.hp p { color: var(--hp-muted); line-height: 1.75; }
.hp .hp-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }
.hp :is(section,#kategori) { scroll-margin-top: 86px; }
.hp :is(#game,#info-terbaru) { margin-top: clamp(34px, 4vw, 56px); }
.hp .hp-row, .hp #kategori, .hp .hp-options, .hp .hp-tabs, .hp .hp-feedback {
    display: flex; align-items: center; flex-wrap: wrap; gap: 12px 22px;
}
.hp .hp-row { justify-content: space-between; }
.hp a.hp-link, .hp .hp-feedback button { color: var(--hp-brand); font-weight: 750; font-size: 13px; padding-block: 10px; }
.hp a.hp-link:hover, .hp .hp-feedback button:hover { text-decoration: underline; text-underline-offset: 4px; }

/* Panggung pilihan */
.hp #beranda {
    position: relative; isolation: isolate; overflow: hidden; border-radius: 20px;
    background: linear-gradient(118deg,#0a1622 34%, #264d60 100%);
    box-shadow: inset 0 0 0 1px var(--hp-line);
    touch-action: pan-y pinch-zoom;
}
.hp .hp-slide { display: flex; align-items: center; min-height: clamp(354px, 29vw, 390px); padding: 32px 5%; }
.hp .hp-cover, .hp .hp-slide::after { position: absolute; inset: 0; width: 100%; height: 100%; z-index: -2; }
.hp .hp-cover { object-fit: cover; object-position: 65% 26%; }
.hp .hp-cover.hp-portrait { left: auto; width: 61%; object-position: 50% 32%; mask-image: linear-gradient(90deg,transparent,black 36%); }
.hp .hp-slide::after {
    content: ""; z-index: -1;
    background: linear-gradient(90deg, #06101cf7 0%, #081626de 26%, #0a1a2b44 58%, transparent 78%),
                linear-gradient(0deg,#030c1abb,transparent 35%);
}
.hp .hp-copy { max-width: 55%; }
.hp .hp-label { display: flex; align-items: center; flex-wrap: wrap; gap: 9px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .12em; color: #91edf9; }
.hp .hp-label i { width: 17px; height: 13px; transform: skew(-18deg); background: repeating-linear-gradient(90deg, currentColor 0 4px, transparent 4px 7px); }
.hp .hp-label span { color: #90a4b9; }
.hp .hp-copy h2 { color: white; font-size: clamp(40px, 5vw, 70px); line-height: 1.04; margin: 16px 0 12px; letter-spacing: -.055em; text-wrap: balance; }
.hp .hp-copy p { color: #d7e3ee; font-size: 15px; max-width: 42ch; line-height: 1.55; }
.hp a.hp-cta { display: inline-flex; align-items: center; justify-content: center; padding: 0 24px; min-height: 46px; margin-top: 26px; border-radius: 9px; background: var(--hp-brand); color: #07171d; font-weight: 800; }
.hp a.hp-cta:hover { background: #88e6f2; }
.hp .hp-deck { display: flex; align-items: center; gap: 9px; position: absolute; bottom: 24px; right: 28px; }
.hp .hp-deck button { display: grid; place-items: center; width: clamp(45px, 4.6vw, 62px); aspect-ratio: 1; position: relative; background: #0e1926cc; border: 2px solid #ceddec4d; border-radius: 10px; }
.hp .hp-deck img { width: 100%; height: 100%; position: absolute; inset: 0; border-radius: 8px; object-fit: cover; opacity: .72; }
.hp .hp-deck button[aria-pressed=true] { border-color: #80efff; box-shadow: 0 0 0 2px #06121f; }
.hp .hp-deck :is(button[aria-pressed=true],button:hover) img { opacity: 1; }
.hp #hpPlay { width: 42px; border: 1px solid #ffffff59; border-radius: 50%; }
.hp #hpPlay span { width: 11px; height: 14px; border-inline: 4px solid white; }
.hp #hpPlay.hp-paused::after { content: "Putar"; position: absolute; font-size: 10px; font-weight: 800; }
.hp #hpPlay.hp-paused span { display: none; }

/* Temukan game */
.hp #game { margin-top: clamp(24px, 3vw, 40px); }
.hp .hp-search { display: flex; align-items: center; min-width: 0; width: min(36%, 380px); margin-left: auto; border-radius: 10px; border: 1px solid var(--hp-line); background: #0b121bab; color: var(--hp-muted); }
.hp .hp-search:focus-within { border-color: var(--hp-brand); }
.hp .hp-search button { display: grid; place-items: center; width: 46px; height: 44px; flex: none; }
.hp .hp-search input { width: 100%; min-width: 0; outline: none; color: var(--hp-ink); height: 44px; }
.hp .hp-search input::placeholder { color: var(--hp-muted); }
.hp kbd { font: 13px monospace; padding: 2px 7px; margin: 0 12px; border-radius: 5px; border: 1px solid var(--hp-line); }
.hp #kategori { justify-content: space-between; border-bottom: 1px solid var(--hp-line); margin: 14px 0 22px; }
.hp .hp-tabs { gap: clamp(12px, 2vw, 28px); }
.hp .hp-tabs button { font-size: 14px; padding: 15px 0; font-weight: 700; color: var(--hp-muted); position: relative; }
.hp .hp-tabs button[aria-pressed=true], .hp .hp-tabs button:hover { color: var(--hp-ink); }
.hp .hp-tabs button[aria-pressed=true]::after { content: ""; position: absolute; inset: auto 0 -1px; height: 3px; background: var(--hp-brand); }
.hp #hpCount { color: var(--hp-brand); font-size: 12px; margin-left: 3px; }
.hp .hp-options { font-size: 13px; color: var(--hp-muted); }
.hp .hp-options label, .hp .hp-options select { min-height: 42px; display: inline-flex; align-items: center; gap: 8px; cursor: pointer; }
.hp .hp-options select { appearance: none; font-weight: 700; color: var(--hp-ink); padding-inline: 4px; text-decoration: underline dotted #7d93a4; text-underline-offset: 5px; }
.hp option { background: #121c27; }
.hp .hp-options input { appearance: auto; accent-color: var(--hp-brand); width: 16px; height: 16px; }
.hp .hp-feedback { justify-content: end; color: var(--hp-muted); font-size: 13px; }
.hp .hp-feedback:has(button:not([hidden])) { margin: -12px 0 10px; }
.hp .hp-feedback span { margin-right: auto; }
.hp .hp-grid { display: grid; grid-template-columns: repeat(4,minmax(0,1fr)); gap: var(--hp-gap); }
.hp .hp-tile { position: relative; min-width: 0; }

.hp .hp-tile > a {
    display: block;
    height: 100%;
    border-radius: 14px;
    overflow: hidden;
    background: var(--surface, #1d242c);
    border: 1px solid var(--hp-line);
    transition: border-color 220ms ease;
}

.hp .hp-art { position: relative; isolation: isolate; overflow: hidden; display: grid; place-items: center; aspect-ratio: 1.48; background: linear-gradient(135deg,#263c50,#101f2a); }
.hp .hp-art b { color: #82dcea; font: italic 900 38px Arial,sans-serif; letter-spacing: -.06em; }
.hp .hp-art img { position: absolute; width: 100%; height: 100%; object-fit: cover; object-position: 50% 34%; inset: 0; }
.hp .hp-caption { padding: 15px 16px 16px; display: grid; grid-template-columns: minmax(0,1fr) auto; align-items: center; gap: 5px 6px; }
.hp .hp-caption h3 { grid-column: 1 / -1; }
.hp small, .hp time, .hp .hp-state { color: var(--hp-muted); font-size: 12px; line-height: 1.4; }
.hp .hp-state { display: inline-flex; gap: 6px; align-items: center; }
.hp .hp-state::before { width: 6px; height: 6px; border-radius: 50%; background: currentColor; content: ""; flex: none; }
.hp [data-ready="1"] .hp-state { color: #8fe1c2; }
.hp [data-ready="0"] .hp-art img { filter: saturate(.55) brightness(.8); }
.hp .hp-caption small { grid-row: 1; }
.hp .hp-state { grid-area: 1/2; }
.hp .hp-save { position: absolute; right: 10px; top: 10px; width: 40px; height: 40px; display: grid; place-items: center; border-radius: 10px; background: #06121dcc; color: white; }
.hp .hp-save[aria-pressed=true] svg { fill: var(--hp-brand); stroke: var(--hp-brand); }
.hp .hp-empty { padding: 36px 12px; text-align: center; }
.hp .hp-empty p, .hp .hp-local { margin: 10px 0; }

/* Redaksi dan bantuan */
.hp .hp-news { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%,270px),1fr)); gap: var(--hp-gap); margin-top: 22px; }
.hp .hp-story { display: grid; grid-template-columns: minmax(78px, 30%) 1fr; gap: 16px; align-items: center; max-width: 540px; }
.hp .hp-story .hp-art { aspect-ratio: 1; border-radius: 10px; }
.hp .hp-story .hp-art b { font-size: 24px; }
.hp .hp-story h3 { margin: 5px 0; font-size: 16px; }
.hp .hp-story small { color: var(--hp-brand); font-weight: 700; }
/* Kenapa HRZPLAY. Lebar mengikuti kolom konten, termasuk saat sidebar terbuka. */
.hp .hp-why {
    container: hpwhy / inline-size;
    position: relative;
    isolation: isolate;
    margin-top: clamp(54px, 6vw, 78px);
}
.hp .hp-why-sky {
    position: absolute; inset: 0; z-index: -1; overflow: hidden; pointer-events: none;
    border-radius: 20px;
    background:
        radial-gradient(ellipse 35% 130% at 77% 58%, #16788d 0%, #10485f 37%, transparent 80%),
        linear-gradient(111deg, #0b151f 0%, #11283b 60%, #0b2133 100%);
    box-shadow: inset 0 0 0 1px #91e9ff26;
}
.hp .hp-why-sky::before {
    content: ""; position: absolute; inset: -18px;
    background: radial-gradient(circle, #85f0ff38 1.1px, transparent 1.4px) 0 0 / 9px 9px;
    mask-image: linear-gradient(120deg, transparent 54%, #000 95%);
}
/* Lapisan cahaya dekoratif; tidak mengubah ukuran banner. */
.hp .hp-why-sky::after {
    content: ""; position: absolute; inset: -20% -15%;
    background:
        radial-gradient(ellipse at 72% 48%, #35b9d64d, transparent 43%),
        linear-gradient(115deg, transparent 40%, #a3edff12 49%, transparent 58%);
    opacity: .35;
    pointer-events: none;
}
.hp .hp-why-sky svg {
    position: absolute; right: 0; top: 0; width: 59%; height: 100%; stroke: none; fill: none;
}
.hp .hp-why-body {
    display: grid; grid-template-columns: minmax(0, 61fr) minmax(0, 39fr);
    padding-inline: 5%; min-height: 215px;
}
.hp #hpWhyTitle { grid-area: 1 / 1; align-self: end; padding-top: 32px; color: #f9fbff; }
.hp .hp-why-kicker {
    display: flex; align-items: center; gap: 10px; margin-bottom: 16px;
    font-size: 13px; font-weight: 800; line-height: 1.2; color: #91ebf9; letter-spacing: .135em;
}
.hp .hp-why-kicker svg { width: 34px; height: auto; stroke: none; }
.hp .hp-why-head {
    display: block; font-size: clamp(30px, 3.8vw, 46px); font-size: clamp(30px, 3.9cqi, 47px);
    line-height: 1.09; font-weight: 800; letter-spacing: -.047em; text-wrap: balance;
}
.hp .hp-why-head span { color: #72e3f5; }
.hp .hp-why-body > p {
    grid-area: 2 / 1; align-self: start; max-width: 49ch; margin-top: 14px; padding-bottom: 34px;
    color: #d2e1eb; font-size: 15px; font-size: clamp(14px, 1.42cqi, 17px); line-height: 1.65;
    text-wrap: pretty;
}
.hp .hp-hazu {
    position: relative; grid-area: 1 / 2 / 3 / 3; place-self: center;
    width: min(65%, 238px); aspect-ratio: 597 / 768; margin-block: -32px -9px;
    user-select: none; -webkit-user-select: none;
}
.hp .hp-hazu img { display: block; width: 100%; height: auto; pointer-events: none; }
.hp .hp-hazu-arm {
    display: none; position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible;
    fill: none; stroke: none; pointer-events: none;
}
.hp .hp-hazu::before {
    content: ""; position: absolute; z-index: -1; inset: 85% 4% 1% 10%;
    background: radial-gradient(ellipse, #0414218c, transparent 69%);
}
.hp .hp-hazu:has(img[hidden]) { visibility: hidden; }

@container hpwhy (max-width: 800px) {
    .hp .hp-hazu { width: min(79%, 180px); margin-block: -16px -4px; }
    .hp .hp-why-kicker { font-size: 11px; gap: 8px; margin-bottom: 12px; }
    .hp .hp-why-kicker svg { width: 28px; }
    .hp .hp-why-body > p { margin-top: 10px; }
}
@container hpwhy (max-width: 610px) {
    .hp .hp-why-sky { border-radius: 16px; }
    .hp .hp-why-sky svg { width: 72%; height: 80%; right: -13%; }
    .hp .hp-why-body { padding: 0 5.5% 22px; grid-template-columns: minmax(0, 61fr) minmax(0, 39fr); }
    .hp #hpWhyTitle { padding-top: 14px; align-self: center; }
    .hp .hp-why-kicker { font-size: clamp(9px, 2.72cqi, 12px); letter-spacing: .085em; gap: 6px; }
    .hp .hp-why-kicker svg { width: 6.6cqi; }
    .hp .hp-why-head { font-size: clamp(20px, 7.05cqi, 37px); }
    .hp .hp-why-head span { display: block; }
    .hp .hp-hazu { grid-area: 1 / 2; width: min(100%, 155px); margin-block: -11px 0; }
    .hp .hp-why-body > p { grid-area: 2 / 1 / 3 / -1; max-width: none; margin-top: 12px; padding: 0; line-height: 1.6; }
}

@media (prefers-reduced-motion: no-preference) {
    /* Ambient motion aktif hanya selama banner terlihat. */
    .hp .hp-why.hp-enter #hpWhyTitle { animation: hp-why-rise .85s cubic-bezier(.22,1,.36,1) backwards; }
    .hp .hp-why.hp-enter .hp-why-body > p { animation: hp-why-rise .8s .18s cubic-bezier(.22,1,.36,1) backwards; }
    .hp .hp-why.hp-enter .hp-why-sky::before { animation: hp-why-dots 6s ease-in-out infinite alternate; }
    .hp .hp-why.hp-enter .hp-why-sky::after { animation: hp-why-ambient 7s ease-in-out infinite alternate; }
    .hp .hp-why.hp-enter .hp-why-trail { animation: hp-why-orbit 4.5s linear infinite; }
    .hp .hp-why.hp-enter .hp-why-glint { animation: hp-why-spark 2.8s ease-in-out infinite; }
    .hp .hp-why.hp-enter .hp-why-glint:nth-child(3) { animation-delay: -.95s; }
    .hp .hp-why.hp-enter .hp-why-glint:nth-child(5) { animation-delay: -1.85s; }
    .hp .hp-hazu.hp-wave { animation: hp-hazu-hello 2.55s ease-in-out; }
    @supports (clip-path: polygon(0 0, 100% 0, 0 100%)) {
        /* Saat melambai, hanya lengan bawah dan telapak yang diganti. */
        .hp .hp-hazu.hp-wave img {
            clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%, 0 59.15%, 18.7% 59.15%,
                19.75% 59.7%, 19.75% 53.75%, 16% 52%, 12.9% 50.32%, 0 50.32%);
        }
        .hp .hp-hazu.hp-wave .hp-hazu-arm { display: block; }
        .hp .hp-wave :is(.hp-hazu-lift, .hp-hazu-palm) { transform-box: view-box; transform-origin: 0 0; }
        .hp .hp-wave .hp-hazu-lift { animation: hp-hazu-lift 2.55s ease-in-out both; }
        .hp .hp-wave .hp-hazu-palm { animation: hp-hazu-palm 2.55s ease-in-out both; }
        .hp .hp-wave .hp-hazu-marks { animation: hp-hazu-marks 2.55s ease-in-out both; }
    }
}
@keyframes hp-why-rise {
    from { opacity: .28; transform: translateY(18px); }
}
@keyframes hp-why-dots {
    from { transform: translate(-9px, -9px); opacity: .55; }
    to { transform: translate(9px, 9px); opacity: 1; }
}
@keyframes hp-why-ambient {
    from { transform: translate(-12%, 3%) scale(.96); opacity: .25; }
    to { transform: translate(12%, -3%) scale(1.08); opacity: .9; }
}
@keyframes hp-why-orbit {
    0% { stroke-dashoffset: 40; opacity: 0; }
    8%, 70% { opacity: 1; }
    85%, 100% { stroke-dashoffset: -1191; opacity: 0; }
}
@keyframes hp-why-spark { 0%, 100% { opacity: .25; } 45% { opacity: 1; } }
@keyframes hp-hazu-hello {
    0%, 100% { transform: translateY(0); }
    20%, 52% { transform: translateY(-2.4%); }
    37%, 72% { transform: translateY(-.5%); }
}
@keyframes hp-hazu-lift {
    0%, 100% { transform: rotate(10deg); }
    17%, 47%, 77% { transform: rotate(65deg); }
    32%, 62% { transform: rotate(50deg); }
}
@keyframes hp-hazu-palm {
    0%, 100% { transform: rotate(-97deg) scale(.61, .78); }
    19%, 49%, 79% { transform: rotate(-53deg); }
    34%, 64% { transform: rotate(-103deg); }
}
@keyframes hp-hazu-marks {
    0%, 23%, 44%, 54%, 76%, 100% { opacity: 0; }
    33%, 64% { opacity: .95; }
}

/* Bantuan dan FAQ sejajar. Di HP, FAQ mengikuti kartu bantuan. */
.hp .hp-support {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 32px clamp(24px, 3.2vw, 44px);
    align-items: start;
    margin-top: clamp(48px, 5.5vw, 72px);
}
.hp .hp-care {
    container: hpcare / inline-size;
    position: relative;
    isolation: isolate;
    overflow: hidden;
    min-width: 0;
    border: 1px solid #355365;
    border-radius: 19px;
    background:
        radial-gradient(ellipse 58% 72% at 84% 109%, #125373 0%, transparent 84%),
        linear-gradient(114deg, #0b2130 0%, #0b1823 54%, #0d2637 100%);
}
.hp .hp-care::before {
    content: "";
    position: absolute;
    inset: 0 0 auto auto;
    width: 32%;
    height: 54%;
    background: radial-gradient(circle, #3fbcde40 1.45px, transparent 1.75px) 0 0 / 11px 11px;
    mask-image: radial-gradient(ellipse at 100% 0, black, transparent 74%);
    pointer-events: none;
}
.hp .hp-care-ribbon {
    position: absolute; inset: 0; z-index: -1;
    width: 100%; height: 100%; stroke: none; pointer-events: none;
}
.hp .hp-care-inner {
    display: grid;
    grid-template-columns: minmax(0, 52fr) minmax(0, 48fr);
    grid-template-areas: "intro art" "actions art";
    align-content: center;
    gap: 12px 0;
    min-height: 240px;
    padding: 14px 2% 14px 4.8%;
}
.hp .hp-care-intro { grid-area: intro; }
.hp .hp-care-headset {
    display: grid; place-items: center;
    width: 39px; height: 39px; margin-bottom: 8px;
    color: #59e5fb;
    background: linear-gradient(145deg, #10516a, #0c3246);
    border: 1px solid #2e7087; border-radius: 12px;
}
.hp .hp-care-headset svg { width: 24px; height: 24px; }
.hp .hp-care h2 {
    position: relative; width: fit-content; max-width: 100%;
    font-size: 20px; font-size: clamp(18px, 4.2cqi, 22px);
    color: #f7fbff; letter-spacing: -.04em; line-height: 1.16;
}
.hp .hp-care h2::after {
    content: ""; position: absolute; left: 7%; bottom: -7px;
    width: 45%; height: 3px;
    background: linear-gradient(90deg, transparent, #2fd6ed 18%, #19b6d7 70%, transparent);
    border-radius: 70% 30% 45% 55%; transform: rotate(-1.5deg);
}
.hp .hp-care-intro p {
    max-width: 35ch; margin: 13px 0 0;
    font-size: 12px; line-height: 1.55; color: #d0e0eb;
    text-wrap: pretty;
}
.hp .hp-care-art {
    grid-area: art; align-self: stretch; position: relative;
    margin-block: -9px; pointer-events: none; user-select: none;
}
.hp .hp-care-art::before {
    content: ""; position: absolute; inset: 87% 2% 0;
    background: radial-gradient(ellipse, #030e1acf 0%, transparent 70%);
}
.hp .hp-care-art img {
    display: block; position: absolute; inset: 0;
    width: 100%; height: 100%; object-fit: contain;
}
.hp .hp-care-actions { grid-area: actions; display: grid; justify-items: start; gap: 8px; }
.hp a.hp-care-chat {
    display: inline-flex; align-items: center; justify-content: center;
    min-height: 46px; gap: 9px; max-width: 100%; padding: 10px 20px;
    color: #fff; font-weight: 800; line-height: 1.35; font-size: 13px; letter-spacing: -.015em;
    background: linear-gradient(115deg, #047d94, #016c89);
    border: 1px solid #35cfe6; border-radius: 999px;
    box-shadow: inset 0 1px 0 #aff8ff38, 0 5px 14px #00111b47;
}
.hp .hp-care-chat svg { flex: none; width: 22px; height: 22px; }
.hp .hp-care-hours {
    display: flex; align-items: center; gap: 8px; font-size: 11px;
    font-weight: 650; line-height: 1.45; color: #d5e5ed; font-variant-numeric: tabular-nums;
}
.hp .hp-care-hours svg { width: 17px; height: 17px; color: #53daef; flex: none; }
.hp .hp-care-unavailable { color: #bed2df; font-size: 12px; font-weight: 600; }
.hp .hp-care:has(.hp-care-art img[hidden]) .hp-care-inner {
    grid-template-columns: minmax(0, 1fr);
    grid-template-areas: "intro" "actions";
    padding-inline: 6%;
}
.hp .hp-care-art:has(img[hidden]) { display: none; }

@container hpcare (max-width: 414px) {
    .hp .hp-care-inner {
        grid-template-columns: minmax(0, 54fr) minmax(0, 46fr);
        grid-template-areas: "intro art" "actions actions";
        padding: 14px 5.5% 14px; row-gap: 12px;
    }
    .hp .hp-care-headset { width: 32px; height: 32px; border-radius: 10px; }
    .hp .hp-care-headset svg { width: 20px; height: 20px; }
    .hp .hp-care h2 { font-size: clamp(17px, 5cqi, 20px); }
    .hp .hp-care-intro p { font-size: 12px; line-height: 1.5; }
    .hp .hp-care-art { margin: -4px -8px -4px 0; }
    .hp .hp-care-actions { justify-items: center; gap: 8px; }
    .hp .hp-care-chat { width: 100%; }
}

@container hpcare (max-width: 325px) {
    .hp .hp-care-inner {
        grid-template-columns: minmax(0, 54fr) minmax(0, 46fr);
        grid-template-areas: "badge art" "title art" "desc desc" "actions actions";
        row-gap: 10px;
    }
    .hp .hp-care-intro { display: contents; }
    .hp .hp-care-headset { grid-area: badge; margin: 0; }
    .hp .hp-care h2 { grid-area: title; align-self: end; }
    .hp .hp-care-intro p { grid-area: desc; margin: 5px 0; }
    .hp .hp-care-art { min-height: 105px; }
}

/* Empat topik bantuan tetap memakai details dan summary bawaan browser. */
.hp .hp-faq { min-width: 0; container: hpfaq / inline-size; }
.hp .hp-faq h2 { font-size: clamp(23px, 2.1vw, 27px); line-height: 32px; margin-bottom: 0; }
.hp .hp-faq h2:empty { display: none; }
.hp .hp-questions { display: grid; gap: 6px; }
.hp .hp-questions details {
    border: 1px solid var(--hp-line); border-radius: 13px;
    background: var(--surface, #1d242c);
}
.hp .hp-questions summary {
    display: flex; align-items: center; gap: 12px; min-height: 46px;
    padding: 8px 16px; list-style: none;
    color: var(--hp-ink); font-size: 14px; font-weight: 700;
    letter-spacing: -.01em; line-height: 1.45; border-radius: 12px;
}
.hp .hp-questions summary::-webkit-details-marker { display: none; }
.hp .hp-questions summary svg { flex: none; color: #86bbc9; }
.hp .hp-faq-toggle {
    position: relative; flex: none; width: 18px; height: 18px;
    margin-left: auto; color: #b9cbd7;
}
.hp .hp-faq-toggle::before, .hp .hp-faq-toggle::after {
    content: ""; position: absolute; inset: 8px 2px;
    background: currentColor; border-radius: 2px;
}
.hp .hp-faq-toggle::after { transform: rotate(90deg); }
.hp .hp-questions details[open] {
    background: linear-gradient(110deg, #17313d, #192730);
    border-color: #377385;
}
.hp .hp-questions details[open] :is(summary svg, .hp-faq-toggle) { color: #6de2f4; }
.hp .hp-questions details[open] .hp-faq-toggle::after { transform: rotate(0); }
.hp .hp-questions p { color: #c3d4de; line-height: 1.68; padding: 0 25px 12px 47px; }
@container hpfaq (max-width: 400px) {
    .hp .hp-questions summary { padding-inline: 12px; gap: 10px; }
    .hp .hp-questions p { padding-inline: 12px 16px; }
}
@container hpfaq (max-width: 335px) {
    .hp .hp-questions summary svg { display: none; }
}
@media (max-width: 720px) {
    .hp .hp-support { grid-template-columns: minmax(0, 1fr); row-gap: 32px; margin-top: 46px; }
    .hp .hp-care-inner {
        min-height: 0;
        grid-template-columns: minmax(0, 58fr) minmax(0, 42fr);
        grid-template-areas: "intro art" "actions actions";
        align-items: center;
        padding: 14px 5.5% 12px;
        gap: 12px 4px;
    }
    .hp .hp-care-intro { display: block; min-width: 0; }
    .hp .hp-care-headset { display: none; }
    .hp .hp-care h2 { font-size: 20px; line-height: 1.25; letter-spacing: -.025em; }
    .hp .hp-care-intro p {
        margin: 12px 0 0; max-width: none;
        font-size: 13px; line-height: 1.55; letter-spacing: 0;
        text-wrap: wrap;
    }
    .hp .hp-care-art { min-height: 108px; margin: 0 -4px 0 0; }
    .hp .hp-care-actions { justify-items: center; gap: 7px; }
    .hp .hp-care-chat { width: 100%; }
    .hp .hp-care-hours { line-height: 1.4; }
    .hp .hp-care:has(.hp-care-art img[hidden]) .hp-care-inner {
        grid-template-columns: minmax(0, 1fr);
        grid-template-areas: "intro" "actions";
    }
}
@media (hover: hover) {
    .hp a.hp-care-chat:hover { background: linear-gradient(115deg, #036d86, #005b74); border-color: #77eafb; }
    .hp .hp-questions details:not([open]):hover { background: #202f3b; border-color: #426170; }
}
@media (prefers-reduced-motion: no-preference) {
    .hp .hp-care.hp-care-show { animation: hp-care-pop .62s cubic-bezier(.2,.8,.25,1) backwards; }
    .hp .hp-care.hp-care-show .hp-care-art { animation: hp-care-arrive .58s .1s cubic-bezier(.22,1,.36,1) backwards; }
    .hp a.hp-care-chat { transition: transform .2s ease, border-color .2s ease; }
    .hp a.hp-care-chat:hover { transform: translateY(-2px); }
    .hp a.hp-care-chat:active { transform: translateY(0); }
    .hp .hp-questions details { transition: border-color .2s ease, background-color .2s ease; }
    .hp .hp-faq-toggle::after { transition: transform .23s ease; }
    .hp .hp-questions details[open] p { animation: hp-faq-answer .22s ease-out; }
}
@keyframes hp-care-pop {
    from { opacity: .2; transform: translateY(22px) scale(.965); }
    72% { opacity: 1; transform: translateY(-3px) scale(1.005); }
    to { transform: none; }
}
@keyframes hp-care-arrive {
    from { opacity: 0; transform: translate(8px, 16px) scale(.94); }
}
@keyframes hp-faq-answer {
    from { opacity: .3; transform: translateY(-4px); }
}

@media (hover:hover) {
    .hp .hp-tile > a:hover { border-color: var(--hp-brand); }
    .hp .hp-save:hover { background: #071521; color: var(--hp-brand); }
    .hp .hp-story:hover h3 { color: var(--hp-brand); }
}

@media (prefers-reduced-motion: no-preference) {
    /* Fallback apabila Motion belum aktif */
    .hp .hp-tile:not([data-card-motion-mounted]) .hp-art img {
        transition: transform .35s ease;
    }

    .hp .hp-tile:not([data-card-motion-mounted]) > a:hover .hp-art img {
        transform: scale(1.035);
    }

    /* Hero carousel */
    .hp .hp-slide:not([hidden]) .hp-copy {
        animation: hp-copy-in .32s ease-out;
    }

    @keyframes hp-copy-in {
        from {
            opacity: .35;
            transform: translateY(6px);
        }
    }
}

@media (max-width:1080px) {
    .hp .hp-grid { grid-template-columns: repeat(3,minmax(0,1fr)); }
    .hp .hp-copy h2 { font-size: clamp(38px,5.4vw,56px); }
}
@media (max-width:860px) {
    .hp .hp-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
    .hp .hp-slide { padding: 36px 5% 100px; min-height: 360px; }
    .hp .hp-deck { left: 5%; right: auto; bottom: 20px; }
    .hp .hp-copy { max-width: 68%; }
    .hp .hp-search { width: 40%; }
    .hp .hp-tabs, .hp .hp-options { gap: 16px; }
    .hp .hp-search input { font-size: 16px; }
    .hp kbd { display: none; }
}
@media (max-width:720px) {
    .hp .hp-search { order: 3; width: 100%; }
    .hp #kategori { gap: 2px; margin: 4px 0 16px; border: 0; }
    .hp .hp-tabs, .hp .hp-options { width: 100%; border-bottom: 1px solid var(--hp-line); }
    .hp .hp-options { justify-content: space-between; }
    .hp .hp-caption { padding: 12px; grid-template-columns: 1fr; gap: 4px; }
    .hp .hp-state { grid-area: auto; margin-top: 4px; }
    .hp .hp-caption h3 { font-size: 15px; }
    .hp .hp-art { aspect-ratio: 1.1; }
    .hp .hp-save { right: 6px; top: 6px; width: 36px; height: 36px; }
    .hp .hp-row { gap: 10px; }
    .hp .hp-row h2 { font-size: 22px; }
    .hp a.hp-link { font-size: 12px; }
    .hp .hp-tabs button { font-size: 13px; }
}
@media (max-width:580px) {
    .hp #beranda { border-radius: 15px; }
    .hp .hp-slide { min-height: 406px; align-items: flex-end; padding: 140px 18px 82px; }
    .hp .hp-slide::after { background: linear-gradient(0deg,#06111f 8%,#071323ed 40%,#07132344 69%,transparent); }
    .hp .hp-cover, .hp .hp-cover.hp-portrait { width: 100%; height: 74%; mask-image: none; object-position: 70% 19%; }
    .hp .hp-cover.hp-portrait { object-position: 50% 26%; }
    .hp .hp-copy { max-width: 100%; }
    .hp .hp-copy h2 { font-size: clamp(29px, 8vw, 39px); margin: 10px 0 7px; }
    .hp .hp-copy p { font-size: 13px; min-height: 41px; }
    .hp .hp-label { font-size: 10px; gap: 6px; letter-spacing: .08em; }
    .hp a.hp-cta { margin-top: 12px; min-height: 42px; padding: 0 20px; }
    .hp .hp-deck { inset: auto 16px 16px; gap: 6px; }
    .hp .hp-deck button, .hp #hpPlay { width: min(44px, (100% - 30px) / 6); }
    .hp .hp-feedback { gap: 8px; }
}
@media (max-width:380px) {
    .hp .hp-caption { padding: 10px; }
    .hp .hp-caption h3 { font-size: 14px; }
    .hp .hp-tabs { justify-content: space-between; gap: 4px; }
    .hp .hp-tabs button, .hp .hp-options, .hp a.hp-link { font-size: 12px; }
    .hp .hp-row h2 { font-size: 20px; }
    .hp .hp-slide { min-height: 428px; }
}

</style>

<main id="homepage" class="hp" lang="{{ app()->getLocale() }}">
    <h1 class="hp-sr">{{ __('browse.game_top_ups_at_hrzplay') }}</h1>
    <section id="beranda" aria-label="{{ __('browse.hrzplay_picks') }}" aria-roledescription="{{ __('browse.carousel') }}">
        @foreach ($hpFeatures as $index => $feature)
            <article class="hp-slide" data-slide="{{ $index }}" @if ($index !== 0) hidden @endif>
                <img class="hp-cover" src="{{ $feature['cover'] }}" alt=""
                     data-backup="{{ $feature['image'] }}" fetchpriority="{{ $index === 0 ? 'high' : 'low' }}">
                <div class="hp-copy">
                    <div class="hp-label"><i></i>{{ __('browse.hrzplay_picks') }} <span>/</span> {{ $feature['genre'] }}</div>
                    <h2>{{ $feature['name'] }}</h2>
                    <p>{{ $feature['caption'] }}</p>
                    <a class="hp-cta" href="{{ $feature['url'] }}" data-visit="{{ $feature['available'] ? $feature['slug'] : '' }}">
                        {{ $feature['available'] ? __('browse.choose_a_pack') : __('browse.open_catalog') }}
                    </a>
                </div>
            </article>
        @endforeach
        <div class="hp-deck" data-tools hidden>
            <button type="button" id="hpPlay" aria-label="{{ __('browse.pause_banner_rotation') }}"><span></span></button>
            @foreach ($hpFeatures as $index => $feature)
                <button type="button" data-pick="{{ $index }}" aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                    aria-label="{{ __('browse.show_name', ['name' => $feature['name']]) }}" title="{{ $feature['name'] }}">
                    <img src="{{ $feature['image'] }}" alt="">
                </button>
            @endforeach
        </div>
    </section>

    <section id="game" aria-labelledby="hpTitle">
        <div class="hp-row">
            <h2 id="hpTitle">{{ __('browse.game_top_ups') }}</h2>
            <form class="hp-search" action="{{ $hpCatalog }}" role="search" method="get">
                <button type="submit" aria-label="{{ __('browse.search_games') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
                </button>
                <input type="search" id="hpQuery" name="search" placeholder="{{ __('browse.search_games_or_items') }}" aria-label="{{ __('browse.search_games_or_items') }}" autocomplete="off">
                <kbd aria-hidden="true">/</kbd>
            </form>
            <a class="hp-link" href="{{ $hpCatalog }}">{{ __('browse.full_catalog') }}</a>
        </div>
        <div id="kategori" data-tools hidden>
            <div class="hp-tabs" role="group" aria-label="{{ __('browse.game_collection') }}">
                <button type="button" data-tab="all" aria-pressed="true">{{ __('browse.all') }}</button>
                <button type="button" data-tab="saved" aria-pressed="false">{{ __('browse.saved') }} <span id="hpCount">0</span></button>
                <button type="button" data-tab="recent" aria-pressed="false">{{ __('browse.recent') }}</button>
            </div>
            <div class="hp-options">
                <select id="hpGenre" aria-label="{{ __('browse.game_genre') }}">
                    <option value="">{{ __('browse.all_genres') }}</option>
                    @foreach (array_unique(array_column($hpGames, 'genre')) as $genre)
                        <option>{{ $genre }}</option>
                    @endforeach
                </select>
                <label><input type="checkbox" id="hpReady"> {{ __('browse.available_only') }}</label>
            </div>
        </div>
        <div class="hp-feedback" role="status">
            <span id="hpStatus" class="hp-sr"></span>
            <button type="button" id="hpClear" hidden>{{ __('browse.clear_history') }}</button>
            <button type="button" id="hpReset" hidden>{{ __('browse.reset_filters') }}</button>
        </div>
        <div class="hp-grid">
            @foreach ($hpGames as $item)
                <article class="hp-tile" data-key="{{ $item['slug'] }}" data-genre="{{ $item['genre'] }}"
                         data-terms="{{ $item['name'] }} {{ $item['genre'] }} {{ $item['unit'] }} {{ $item['keywords'] }}"
                         data-ready="{{ $item['available'] ? '1' : '0' }}">
                    <a href="{{ $item['url'] }}" data-visit="{{ $item['available'] ? $item['slug'] : '' }}"
                       aria-label="{{ $item['name'] }} · {{ $item['available'] ? __('browse.view_packs') : __('browse.unavailable_open_catalog') }}">
                        <div class="hp-art">
                            <b aria-hidden="true">{{ strtoupper(substr($item['name'], 0, 2)) }}</b>
                            <img loading="lazy" decoding="async" src="{{ $item['image'] }}" alt="">
                        </div>
                        <div class="hp-caption">
                            <small>{{ $item['unit'] }}</small>
                            <h3>{{ $item['name'] }}</h3>
                            <span class="hp-state">{{ $item['available'] ? __('browse.available') : __('browse.unavailable') }}</span>
                        </div>
                    </a>
                    <button type="button" class="hp-save" data-tools hidden aria-label="{{ __('browse.save_name', ['name' => $item['name']]) }}" aria-pressed="false">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v17l-7-5-7 5z"/></svg>
                    </button>
                </article>
            @endforeach
        </div>
        <div class="hp-empty" hidden>
            <h3 id="hpEmpty"></h3>
            <p id="hpHint"></p>
            <a class="hp-link" href="{{ $hpCatalog }}">{{ __('browse.browse_catalog') }}</a>
        </div>
        <p class="hp-local" hidden>{{ __('browse.browser_storage_is_unavailable_saved') }}</p>
    </section>

    <section id="info-terbaru" aria-labelledby="homeNewsTitle">
        <div class="hp-row">
            <h2 id="homeNewsTitle">{{ __('browse.news_updates') }}</h2>
            <a class="hp-link" href="{{ route('news.index') }}">{{ __('browse.all_news') }}</a>
        </div>
        <div class="hp-news">
            @forelse ($hpNews as $story)
                <a class="hp-story" href="{{ route('news.show', $story->slug) }}">
                    <div class="hp-art"><b aria-hidden="true">HRZ</b>
                        @if ($story->thumbnail)
                            <img src="{{ asset('storage/' . $story->thumbnail) }}" alt="" loading="lazy" decoding="async">
                        @endif
                    </div>
                    <div>
                        <small>{{ $story->category_label }}</small>
                        <h3 lang="{{ $story->content_locale }}">{{ $story->localized_title }}</h3>
                        <time datetime="{{ $story->published_at?->toIso8601String() }}">{{ $story->published_at?->locale(app()->getLocale())->translatedFormat('d M Y') }}</time>
                    </div>
                </a>
            @empty
                <p>{{ __('browse.no_news_yet') }}</p>
            @endforelse
        </div>
    </section>

    <section class="hp-why" id="tentang" aria-labelledby="hpWhyTitle">
        <div class="hp-why-sky" aria-hidden="true">
            <svg viewBox="0 0 740 320" preserveAspectRatio="xMidYMid slice" focusable="false">
                <defs>
                    <linearGradient id="hpOrbit" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop stop-color="#63eaff" stop-opacity="0"/>
                        <stop offset=".44" stop-color="#75eaff" stop-opacity=".55"/>
                        <stop offset="1" stop-color="#53b3ee" stop-opacity=".1"/>
                    </linearGradient>
                    <path id="hpTwinkle" d="M0-11Q1-1 9 0Q1 1 0 11Q-1 1-9 0Q-1-1 0-11Z"/>
                </defs>
                <g fill="none" stroke="url(#hpOrbit)">
                    <path d="M-80 305 Q346 350 842 -28"/>
                    <path d="M-50 314 Q385 365 865 -35" stroke-width="7" opacity=".22"/>
                    <path d="M105 324 C-20 -2 730 -60 790 186" opacity=".44"/>
                    <path class="hp-why-trail" d="M-80 305 Q346 350 842 -28" stroke="#b5f9ff" stroke-linecap="round" stroke-width="2" stroke-dasharray="31 1200" stroke-dashoffset="40"/>
                </g>
                <g fill="#baf7ff">
                    <use class="hp-why-glint" href="#hpTwinkle" x="215" y="80"/>
                    <use href="#hpTwinkle" transform="translate(245 100) scale(.44)"/>
                    <use class="hp-why-glint" href="#hpTwinkle" transform="translate(620 215) scale(1.32)"/>
                    <use href="#hpTwinkle" transform="translate(594 235) scale(.48)"/>
                    <use class="hp-why-glint" href="#hpTwinkle" transform="translate(655 51) scale(.68)"/>
                    <use href="#hpTwinkle" transform="translate(156 238) scale(.68)"/>
                </g>
            </svg>
        </div>
        <div class="hp-why-body">
            <h2 id="hpWhyTitle">
                <span class="hp-why-kicker">
                    <svg viewBox="0 0 96 46" aria-hidden="true" focusable="false">
                        <path fill="#f1f8ff" d="M1 45 25 1H39L31 16H43L51 1H95L87 15 80 10H58L50 25H26L15 45Z"/>
                        <path fill="#28d5f3" d="M27 45 35 30H48L44 37 78 30 91 27 81 45ZM64 14 75 23 56 32Z"/>
                    </svg>
                    {{ __('browse.why_hrzplay') }}
                </span>
                <span class="hp-why-head">{{ __('browse.time_to_play') }} <span> {{ __('browse.without_limits') }}</span></span>
            </h2>
            <p>{{ __('browse.get_closer_to_your_favorite') }}</p>
            <div class="hp-hazu" aria-hidden="true">
                <img src="{{ asset('assets/images/home/hazu-sambutan.webp') }}" alt="" width="597" height="768" loading="lazy" decoding="async">
                {{-- Koordinat sendi mengikuti kanvas WebP 597 × 768. Saat diam, hanya WebP asli yang terlihat. --}}
                <svg class="hp-hazu-arm" viewBox="0 0 597 768" focusable="false">
                    <defs>
                        <linearGradient id="hpSkin" x2="0" y2="1">
                            <stop stop-color="#fff3ed"/><stop offset=".57" stop-color="#ffe1d8"/><stop offset="1" stop-color="#f8bfb8"/>
                        </linearGradient>
                        <radialGradient id="hpPalm" cx=".5" cy=".42" r=".68">
                            <stop stop-color="#fff6ef"/><stop offset=".72" stop-color="#ffe2d9"/><stop offset="1" stop-color="#fac9c1"/>
                        </radialGradient>
                    </defs>
                    <g stroke="#9f6256" stroke-width="2.8" stroke-linejoin="round" stroke-linecap="round" fill="url(#hpSkin)">
                        <path d="M128 421 Q115 411 106 421 C94 435 99 452 125 463"/>
                        <g transform="translate(120 437)">
                            <g class="hp-hazu-lift">
                                <path d="M2-18 Q-12-19-34-14 V14 Q-12 18-3 18 Q10 9 2-18" stroke="none"/>
                                <path d="M2-18 Q-12-19-34-14 M-34 14 Q-12 18-3 18" fill="none"/>
                                <g transform="translate(-32 0)">
                                    <g class="hp-hazu-palm">
                                        <path fill="url(#hpPalm)" d="M-14 5 Q-25-1-27-16 L-35-32 C-39-41-29-45-24-38 L-18-30 L-26-51 C-29-62-17-66-13-55 L-7-38 L-9-61 C-10-73 4-74 5-62 L7-39 L12-55 C16-66 29-62 26-50 L20-23 L30-31 C39-37 46-27 39-20 L27-6 Q23 0 14 4"/>
                                        <path fill="none" stroke="#eeaea4" stroke-width="2" d="M19-23Q9-21 7-12"/>
                                        <ellipse cx="-6" cy="-15" rx="10" ry="6" fill="#ffbcaf" opacity=".38" stroke="none"/>
                                    </g>
                                </g>
                            </g>
                        </g>
                    </g>
                    <g class="hp-hazu-marks" fill="none" stroke="#c2faff" stroke-width="5" stroke-linecap="round">
                        <path d="M21 351 Q23 326 43 315"/><path d="M8 340 Q12 318 28 308"/>
                    </g>
                </svg>
            </div>
        </div>
    </section>

    <div class="hp-support">
        <section id="bantuan" class="hp-care" aria-labelledby="hpCareTitle">
            <svg class="hp-care-ribbon" viewBox="0 0 600 292" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                <defs>
                    <linearGradient id="hpCareRibbon" x1="0%" y1="0%" x2="100%" y2="80%">
                        <stop stop-color="#0c4565" stop-opacity=".15"/>
                        <stop offset="1" stop-color="#07749c" stop-opacity=".68"/>
                    </linearGradient>
                </defs>
                <path d="M354 0H451L435 21C411 53 382 33 269 126Z" fill="url(#hpCareRibbon)"/>
                <path d="M269 126C382 33 411 53 435 21L451 0" stroke="#58d9f8" stroke-opacity=".24" stroke-width=".9"/>
                <path d="M600 155V208Q565 223 505 267Z" fill="url(#hpCareRibbon)"/>
                <path d="M505 267Q565 223 600 208" stroke="#37c8ef" stroke-opacity=".38" stroke-width=".9"/>
            </svg>
            <div class="hp-care-inner">
                <div class="hp-care-intro">
                    <span class="hp-care-headset" aria-hidden="true">
                        <svg viewBox="0 0 24 24" focusable="false">
                            <path d="M3 14v-3a9 9 0 0 1 18 0v5a5 5 0 0 1-5 5h-3"/>
                            <rect x="3" y="10.5" width="4.8" height="7.5" rx="2"/>
                            <rect x="16.2" y="10.5" width="4.8" height="7.5" rx="2"/>
                        </svg>
                    </span>
                    <h2 id="hpCareTitle">{{ __('browse.need_help') }}</h2>
                    <p>{{ __('browse.our_customer_care_team_is') }}</p>
                </div>
                <div class="hp-care-art" aria-hidden="true">
                    <img src="{{ asset('assets/images/home/hazu-customer-support.webp') }}" alt=""
                         width="1287" height="1222" loading="lazy" decoding="async">
                </div>
                <div class="hp-care-actions">
                    @if ($hpHasWhatsApp)
                        <a class="hp-care-chat" href="{{ $hpWhatsApp }}" target="_blank" rel="noopener noreferrer"
                           aria-label="{{ __('browse.chat_with_hrzplay_on_whatsapp') }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <path d="M21.6 11.7A9.5 9.5 0 0 1 7.4 20L2 21.5l1.5-5.2a9.5 9.5 0 1 1 18.1-4.6Z"/>
                                <path fill="currentColor" stroke="none" d="M8.5 6.8c.3 0 .6 0 .8.5l1 2.3c.1.3.1.5-.1.8l-.8 1c-.2.2-.2.3 0 .6a8 8 0 0 0 3.9 3c.3.1.5.1.7-.2l1-1.3c.2-.3.4-.3.8-.2l2.1 1c.4.2.5.3.5.6 0 1.8-1.7 2.8-3.2 2.7-2.4-.2-5.7-2.2-7.8-5.2-1.1-1.6-1.8-3.7-.2-5.2.4-.4.8-.4 1.3-.4Z"/>
                            </svg>
                            {{ __('browse.chat_on_whatsapp') }}
                        </a>
                    @else
                        <span class="hp-care-unavailable">{{ __('browse.whatsapp_is_unavailable') }}</span>
                    @endif
                    <div class="hp-care-hours">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <circle cx="12" cy="12" r="9.5"/><path d="M12 6.5V12l4 2"/>
                        </svg>
                        <span><span class="hp-sr">{{ __('browse.opening_hours') }} </span><time datetime="08:30">08.30</time>–<time datetime="22:00">22.00</time> WIB</span>
                    </div>
                </div>
            </div>
        </section>

        <section id="faq" class="hp-faq" aria-labelledby="homeFaqTitle">
            <h2 id="homeFaqTitle" class="hp-sr">{{ __('browse.faq') }}</h2>
            <div class="hp-questions">
                <details>
                    <summary>
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="7.5" r="4"/><path d="M4.5 21v-2.2a5 5 0 0 1 5-5h5a5 5 0 0 1 5 5V21"/></svg>
                        <span>{{ __('browse.do_i_need_to_sign') }}</span>
                        <span class="hp-faq-toggle" aria-hidden="true"></span>
                    </summary>
                    <p>{{ __('browse.no_use_an_active_email') }}</p>
                </details>
                <details>
                    <summary>
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="4.5" y="3" width="15" height="18" rx="2.5"/><path d="M8.5 8h7M8.5 12h7M8.5 16h4"/></svg>
                        <span>{{ __('browse.how_do_i_check_my') }}</span>
                        <span class="hp-faq-toggle" aria-hidden="true"></span>
                    </summary>
                    <p>{{ __('browse.open_the_order_details_link') }}</p>
                </details>
                <details>
                    <summary>
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="2" y="4.5" width="20" height="15" rx="3"/><path d="M2 9h20M6 15h4"/></svg>
                        <span>{{ __('browse.are_online_payments_available') }}</span>
                        <span class="hp-faq-toggle" aria-hidden="true"></span>
                    </summary>
                    <p>{{ __('browse.not_yet_hrzplay_currently_records') }}</p>
                </details>
                <details>
                    <summary>
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 3h12a1.5 1.5 0 0 1 1.5 1.5V21L12 16.5 4.5 21V4.5A1.5 1.5 0 0 1 6 3Z"/></svg>
                        <span>{{ __('browse.where_are_my_saved_games') }}</span>
                        <span class="hp-faq-toggle" aria-hidden="true"></span>
                    </summary>
                    <p>{{ __('browse.saved_and_recent_games_are') }}</p>
                </details>
            </div>
        </section>
    </div>
</main>
<script>
(() => {
    'use strict';
    const root = document.getElementById('homepage');
    if (!root || root.dataset.hpMounted) return;
    root.dataset.hpMounted = '1';
    const one = selector => root.querySelector(selector);
    const all = selector => Array.from(root.querySelectorAll(selector));

    // Gunakan artwork kartu bila versi banner tidak ada di server.
    all('img').forEach(img => {
        function fit() {
            if (img.classList.contains('hp-cover')) img.classList.toggle('hp-portrait', img.naturalWidth < img.naturalHeight * 1.55);
        }
        function fallback() {
            if (img.dataset.backup && img.getAttribute('src') !== img.dataset.backup) {
                img.src = img.dataset.backup;
            } else {
                img.hidden = true;
                const button = img.closest('[data-pick]');
                if (button) button.textContent = String(Number(button.dataset.pick) + 1).padStart(2, '0');
            }
        }
        img.addEventListener('error', fallback);
        img.addEventListener('load', fit);
        if (img.complete) img.naturalWidth ? fit() : fallback();
    });

    const stage = one('#beranda');
    const slides = all('[data-slide]');
    const picks = all('[data-pick]');
    const play = one('#hpPlay');
    const reduce = matchMedia('(prefers-reduced-motion: reduce)');

    // Salam saat masuk layar. Bisa diputar ulang dengan menyentuh atau menunjuk Hazu.
    function mountHazu() {
        const banner = one('.hp-why');
        const hazu = one('.hp-hazu');
        const image = hazu?.querySelector('img');
        if (!banner || !image) return;

        let visible = false;
        let greeted = false;
        let stopTimer;
        function rest() {
            clearTimeout(stopTimer);
            hazu.classList.remove('hp-wave');
        }
        function wave() {
            if (!visible || document.hidden || reduce.matches || !image.naturalWidth ||
                hazu.classList.contains('hp-wave')) return;
            greeted = true;
            hazu.classList.add('hp-wave');
            stopTimer = setTimeout(rest, 2650);
        }
        function update() {
            const active = visible && !document.hidden && !reduce.matches;
            banner.classList.toggle('hp-enter', active);
            if (!active) {
                rest();
                greeted = false;
            } else if (!greeted) {
                wave();
            }
        }
        function finish(event) {
            if (event.target === hazu && event.animationName === 'hp-hazu-hello') rest();
        }
        hazu.addEventListener('animationend', finish);
        hazu.addEventListener('pointerenter', wave);
        hazu.addEventListener('pointerdown', wave, { passive: true });
        image.addEventListener('load', update, { once: true });
        document.addEventListener('visibilitychange', update);
        reduce.addEventListener?.('change', update);
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(([entry]) => {
                if (entry.intersectionRatio >= .3) visible = true;
                else if (!entry.isIntersecting) visible = false;
                update();
            }, { threshold: [0, .3] }).observe(banner);
        } else {
            visible = true;
            update();
        }
    }
    mountHazu();

    // Kartu tetap terlihat jika JavaScript mati atau pengunjung mengurangi gerakan.
    const care = one('.hp-care');
    if (care && !reduce.matches && 'IntersectionObserver' in window) {
        const careObserver = new IntersectionObserver(([entry], observer) => {
            if (!entry.isIntersecting) return;
            observer.disconnect();
            if (!reduce.matches) care.classList.add('hp-care-show');
        }, { threshold: .15 });
        careObserver.observe(care);
    }

    let active = 0, paused = reduce.matches, hovered = false, inView = true, timer;
    function schedule() {
        clearTimeout(timer);
        play.classList.toggle('hp-paused', paused);
        play.setAttribute('aria-label', paused ? @json(__('browse.play_banner_rotation')) : @json(__('browse.pause_banner_rotation')));
        if (!paused && (!hovered || document.activeElement === play) && inView && !document.hidden && (!stage.contains(document.activeElement) || document.activeElement === play)) {
            timer = setTimeout(() => choose(active + 1, false), 8000);
        }
    }
    function choose(index, manual = true) {
        active = (index + slides.length) % slides.length;
        slides.forEach((slide, i) => {
            slide.hidden = i !== active;
            picks[i].setAttribute('aria-pressed', String(i === active));
        });
        if (manual) paused = true;
        schedule();
    }
    picks.forEach((pick, i) => pick.addEventListener('click', () => choose(i)));
    play.addEventListener('click', () => {
        paused = !paused;
        if (!paused) choose(active + 1, false);
        else schedule();
    });
    stage.addEventListener('mouseenter', () => { hovered = true; schedule(); });
    stage.addEventListener('mouseleave', () => { hovered = false; schedule(); });
    stage.addEventListener('focusin', schedule);
    stage.addEventListener('focusout', () => requestAnimationFrame(schedule));
    document.addEventListener('visibilitychange', schedule);
    reduce.addEventListener?.('change', () => { paused = reduce.matches; schedule(); });
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([entry]) => { inView = entry.isIntersecting; schedule(); }).observe(stage);
    }
    let start;
    stage.addEventListener('touchstart', e => {
        start = e.touches.length === 1 && !e.target.closest('button,a') ? e.touches[0] : null;
    }, { passive: true });
    stage.addEventListener('touchend', e => {
        if (!start) return;
        const dx = e.changedTouches[0].clientX - start.clientX;
        const dy = e.changedTouches[0].clientY - start.clientY;
        start = null;
        if (Math.abs(dx) > 48 && Math.abs(dx) > 1.6 * Math.abs(dy)) choose(active + (dx < 0 ? 1 : -1));
    }, { passive: true });
    schedule();

    // Hanya slug game yang disimpan, maksimum sebanyak game di beranda.
    const grid = one('.hp-grid');
    const cards = all('[data-key]');
    const keys = new Set(cards.map(card => card.dataset.key));
    const prefix = 'hrzplay.home.v1.';
    function read(key) {
        try {
            const values = JSON.parse(localStorage.getItem(prefix + key) || '[]');
            return Array.isArray(values) ? [...new Set(values.filter(id => keys.has(id)))] : [];
        } catch {
            one('.hp-local').hidden = false;
            return [];
        }
    }
    function write(key, values) {
        try { localStorage.setItem(prefix + key, JSON.stringify([...values])); }
        catch { one('.hp-local').hidden = false; }
    }
    const saved = new Set(read('saved'));
    let recent = read('recent');
    let tab = 'all';
    const query = one('#hpQuery');
    const genre = one('#hpGenre');
    const ready = one('#hpReady');
    const tabs = all('[data-tab]');
    const reset = one('#hpReset');
    const clear = one('#hpClear');
    const status = one('#hpStatus');
    const normalize = text => text.toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
    function matches(terms, search) {
        const words = normalize(terms).split(' ');
        const compact = words.join('');
        return normalize(search).split(' ').every(term =>
            term.length <= 2 ? words.some(word => word.startsWith(term)) : compact.includes(term)
        );
    }
    function render() {
        let count = 0;
        const filtered = Boolean(query.value.trim() || genre.value || ready.checked);
        tabs.forEach(b => b.setAttribute('aria-pressed', String(b.dataset.tab === tab)));
        one('#hpCount').textContent = saved.size;
        cards.forEach(card => {
            const { key, terms, genre: type, ready: live } = card.dataset;
            const inGroup = tab === 'all' || (tab === 'saved' ? saved.has(key) : recent.includes(key));
            const visible = inGroup && (!ready.checked || live === '1') &&
                (!genre.value || genre.value === type) && matches(terms, query.value);
            card.hidden = !visible;
            card.querySelector('.hp-save').setAttribute('aria-pressed', String(saved.has(key)));
            if (visible) count++;
        });
        const noSaved = tab === 'saved' && saved.size === 0;
        const noRecent = tab === 'recent' && recent.length === 0;
        one('.hp-empty').hidden = count > 0;
        one('#hpEmpty').textContent = noSaved ? @json(__('browse.no_saved_games')) : noRecent ? @json(__('browse.no_recent_games')) : @json(__('browse.no_matching_games'));
        one('#hpHint').textContent = noSaved ? @json(__('browse.select_the_bookmark_on_a')) :
            noRecent ? @json(__('browse.games_you_open_from_the')) : @json(__('browse.try_another_keyword_or_reset'));
        reset.hidden = !filtered;
        clear.hidden = tab !== 'recent' || !recent.length;
        status.classList.toggle('hp-sr', !filtered && clear.hidden);
        status.textContent = count + ' ' + (count === 1 ? @json(__('browse.game')) : @json(__('browse.games')));
    }
    function setTab(value) {
        tab = value;
        const ordered = tab === 'recent' ? [...cards].sort((a,b) =>
            recent.indexOf(a.dataset.key) - recent.indexOf(b.dataset.key)) : cards;
        grid.append(...ordered);
        render();
    }
    tabs.forEach(b => b.addEventListener('click', () => setTab(b.dataset.tab)));
    cards.forEach(card => {
        const button = card.querySelector('.hp-save');
        button.addEventListener('click', () => {
            const key = card.dataset.key;
            if (saved.has(key)) saved.delete(key);
            else saved.add(key);
            write('saved', saved);
            render();
            if (card.hidden) one('[data-tab="saved"]').focus({ preventScroll:true });
        });
    });
    all('[data-visit]').forEach(link => {
        const visit = () => {
            const id = link.dataset.visit;
            if (!keys.has(id)) return;
            recent = [id, ...recent.filter(v => v !== id)];
            write('recent', recent);
        };
        link.addEventListener('click', visit);
        link.addEventListener('auxclick', e => { if (e.button === 1) visit(); });
    });
    clear.addEventListener('click', () => {
        recent = [];
        write('recent', recent);
        render();
        one('[data-tab="recent"]').focus({preventScroll:true});
    });
    reset.addEventListener('click', () => {
        query.value = genre.value = '';
        ready.checked = false;
        render();
        query.focus({ preventScroll: true });
    });
    query.addEventListener('input', render);
    [ready,genre].forEach(el => el.addEventListener('change', render));
    one('.hp-search').addEventListener('submit', e => {
        e.preventDefault();
        render();
        query.blur();
        one('#game').scrollIntoView({block:'start'});
    });
    document.addEventListener('keydown', e => {
        if (e.key !== '/' || e.defaultPrevented || e.metaKey || e.ctrlKey || e.altKey ||
            e.target.isContentEditable || e.target.closest('input,select,textarea,dialog') ||
            document.querySelector('dialog[open],body.storefront-sidebar-open')) return;
        e.preventDefault();
        query.focus();
        query.select();
    });
    function sync() {
        if (!one('.hp-local').hidden) return;
        recent = read('recent');
        saved.clear();
        read('saved').forEach(id => saved.add(id));
        setTab(tab);
    }
    window.addEventListener('pageshow', e => { if (e.persisted) sync(); schedule(); });
    window.addEventListener('storage', e => { if (!e.key || e.key.startsWith(prefix)) sync(); });
    all('[data-tools]').forEach(el => el.hidden = false);
    render();
})();

</script>
@endsection
