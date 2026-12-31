@extends('layouts.storefront')

@section('title', 'Top Up Game — HRZPLAY')
@section('description', __('browse.explore_games_on_hrzplay_choose'))

@section('content')

@php
    // Mapping ikon aplikasi game pada public/assets/icon/.
    $gameIcons = [
        'mobile-legends' => 'mobile-legends.webp',
        'roblox' => 'roblox-blue.webp',
        'free-fire' => 'free-fire.webp',
        'pubg-mobile' => 'pubg-mobile.webp',
        'genshin-impact' => 'genshin-impact.webp',
        'honor-of-kings' => 'honor-of-kings.webp',
        'valorant' => 'valorant.webp',
        'call-of-duty-mobile' => 'call-of-duty.webp',
    ];

    // Istilah tambahan untuk pencarian. Data utama tetap berasal dari controller.
    $cgAliases = [
        'mobile-legends' => 'ml mlbb bang bang diamond diamonds',
        'roblox' => 'rbx robux',
        'free-fire' => 'ff garena diamond diamonds',
        'pubg-mobile' => 'pubgm uc battlegrounds',
        'genshin-impact' => 'gi hoyoverse genesis crystal',
        'honor-of-kings' => 'hok token',
        'valorant' => 'valo vp riot valorant points',
        'call-of-duty-mobile' => 'cod codm cp',
    ];
    $cgRows = [];
    $cgCategories = collect($categories ?? [])->filter()->values()->all();
    foreach ($games as $game) {
        $slug = (string) $game['slug'];
        $category = trim((string) ($game['category'] ?? ''));
        if ($category !== '') $cgCategories[] = $category;
        $art = 'assets/images/catalog/' . $slug . '.webp';
        $icon = isset($gameIcons[$slug]) ? asset('assets/icon/' . $gameIcons[$slug]) : '';
        $cgRows[] = [
            'slug' => $slug,
            'title' => $game['name'],
            'type' => $game['type'] ?? '',
            'category' => $category,
            'mark' => $game['initial'] ?? mb_strtoupper(mb_substr($game['name'], 0, 2)),
            'icon' => $icon,
            'art' => isset($gameIcons[$slug]) && is_file(public_path($art)) ? asset($art) : '',
            'ready' => filter_var(config('games.availability.' . $slug, false), FILTER_VALIDATE_BOOLEAN),
            'aliases' => $cgAliases[$slug] ?? '',
        ];
    }
    // Urutan awal katalog. Game lain tetap mengikuti urutan dari controller.
    $cgPriority = ['roblox' => 0, 'mobile-legends' => 1, 'free-fire' => 2, 'pubg-mobile' => 3, 'genshin-impact' => 4, 'honor-of-kings' => 5, 'valorant' => 6, 'call-of-duty-mobile' => 7];
    usort($cgRows, static fn (array $a, array $b): int =>
        ($cgPriority[$a['slug']] ?? 8) <=> ($cgPriority[$b['slug']] ?? 8)
    );

    $cgCategories = array_unique(array_map('trim', $cgCategories));
    $cgBanner = 'assets/images/catalog/lineup.webp';
    $cgBannerUrl = is_file(public_path($cgBanner)) ? asset($cgBanner) : asset('assets/images/games/mobile-legends.webp');
@endphp

<style>
/* Berbagi tipografi, warna, lebar konten, dan radius dengan beranda. */
#hrzCatalog {
    --cg-accent: var(--ice-blue, #35b9d6);
    --cg-line: rgba(162,186,206,.18);
    --cg-dim: #acbccb;
    --cg-panel: var(--surface, #1d242c);
    --cg-gap: clamp(12px,1.5vw,20px);
    width: min(1200px, 100% - 2 * clamp(16px,4vw,48px));
    min-width: 0;
    margin: clamp(18px,2vw,30px) auto 64px;
    color: var(--off-white, #e8edf2);
    font: 500 14px/1.55 var(--font-sans, Arial, sans-serif);
    color-scheme: dark;
}
.cg *, .cg *::before, .cg *::after { box-sizing: border-box; }
.cg [hidden] { display: none !important; }
.cg :is(h1,h2,p,ol,button,form,input,select) { margin: 0; padding: 0; }
.cg :is(button,input,select) { font: inherit; color: inherit; background: none; border: 0; }
.cg :is(button,summary,select,label) { cursor: pointer; }
.cg a { color: inherit; text-decoration: none; }
.cg :focus-visible { outline: 3px solid var(--cg-accent); outline-offset: 3px; }
.cg svg { width: 19px; height: 19px; display: block; fill: none; stroke: currentColor; stroke-width: 1.85; stroke-linecap: round; stroke-linejoin: round; }
.cg .cg-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }
.cg :is(.cg-kicker,.cg-search,.cg-actions,.cg-switch,.cg-tabs,.cg-filter,.cg-tools,.cg-categories,.cg-options,.cg-options label,.cg-meta,.cg-state) {
    display: flex; align-items: center;
}
.cg :is(.cg-search button,.cg-switch button,.cg-save,.cg-icon) { display: grid; place-items: center; flex: none; }

/* Banner */
.cg .cg-hero {
    position: relative; isolation: isolate; overflow: hidden; border-radius: 20px;
    background: linear-gradient(110deg,#0b192a,#102c40);
    box-shadow: inset 0 0 0 1px var(--cg-line);
}
.cg .cg-visual {
    position: absolute; inset: 0 0 0 auto; z-index: -2; width: 69%; height: 100%;
    object-fit: cover; object-position: 55% 42%;
    mask-image: linear-gradient(90deg, transparent, black 23%);
}
.cg .cg-hero::before {
    position: absolute; inset: 0; z-index: -1; content: "";
    background: linear-gradient(90deg,#081421 0%,#0a1827dc 29%,transparent 55%);
}
.cg .cg-copy { padding: clamp(32px,3.6vw,52px) 4.6%; }
.cg .cg-kicker { gap: 10px; font-size: 11px; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; color: #91edf9; }
.cg .cg-kicker span { color: #90a4b9; }
.cg .cg-kicker i { width: 17px; height: 13px; transform: skew(-18deg); background: repeating-linear-gradient(90deg,currentColor 0 4px,transparent 4px 7px); }
.cg h1 { font-size: clamp(44px,5vw,70px); font-weight: 800; letter-spacing: -.055em; line-height: 1.08; margin: 13px 0 24px; color: #fff; }
.cg .cg-search {
    width: min(45%,440px); height: 54px; background: #f4f7fa; color: #112230;
    border-radius: 10px; box-shadow: 0 6px 20px #0002;
}
.cg .cg-search:focus-within { outline: 3px solid var(--cg-accent); outline-offset: 3px; }
.cg .cg-search button { height: 100%; width: 50px; }
.cg .cg-search input { width: 100%; min-width: 0; height: 100%; font-size: 15px; outline: none; color-scheme: light; }
.cg .cg-search input::placeholder { color: #536373; opacity: 1; }
.cg .cg-search kbd { border: 1px solid #c9d1da; border-radius: 5px; margin: 0 14px 0 8px; font: 14px monospace; padding: 3px 7px; color: #516175; }

/* Koleksi dan filter */
.cg #catalogGrid { margin-top: 22px; scroll-margin-top: 84px; }
.cg .cg-tools { justify-content: space-between; flex-wrap: wrap; gap: 10px; border-bottom: 1px solid var(--cg-line); }
.cg .cg-tabs { gap: clamp(16px,2.3vw,32px); }
.cg .cg-tabs button { position: relative; min-height: 66px; color: var(--cg-dim); font-size: 15px; font-weight: 700; }
.cg .cg-tabs button[aria-pressed=true], .cg .cg-tabs button:hover { color: white; }
.cg .cg-tabs button[aria-pressed=true]::after { position: absolute; content: ""; inset: auto 0 -1px; height: 3px; background: var(--cg-accent); }
.cg .cg-tabs span { font-size: 12px; color: var(--cg-accent); margin-left: 3px; }
.cg .cg-actions { gap: 12px; }
.cg .cg-filter, .cg .cg-switch { border-radius: 9px; border: 1px solid var(--cg-line); height: 42px; }
.cg .cg-filter { gap: 9px; padding: 0 15px; font-size: 13px; font-weight: 700; }
.cg .cg-filter[aria-expanded=true], .cg .cg-filter:hover { border-color: var(--cg-accent); }
.cg #cgBadge { color: var(--cg-accent); }
.cg .cg-switch { padding: 3px; }
.cg .cg-switch button { width: 40px; height: 34px; color: var(--cg-dim); border-radius: 6px; }
.cg .cg-switch button[aria-pressed=true], .cg .cg-categories button[aria-pressed=true] { color: var(--cg-accent); background: rgba(53,185,214,.14); }
.cg #cgFilters { padding: 16px 0; border-bottom: 1px solid var(--cg-line); }
.cg .cg-categories, .cg .cg-options, .cg .cg-meta { gap: 8px; flex-wrap: wrap; }
.cg .cg-categories button, .cg .cg-options select { font-size: 13px; min-height: 40px; padding: 0 12px; border: 1px solid var(--cg-line); border-radius: 8px; overflow-wrap: anywhere; }
.cg .cg-options { margin-top: 12px; justify-content: space-between; font-size: 13px; }
.cg .cg-options label { gap: 10px; min-height: 40px; }
.cg .cg-options select { appearance: none; background: var(--cg-panel); color: var(--cg-accent); font-weight: 700; }
.cg .cg-options input { appearance: auto; width: 17px; height: 17px; accent-color: var(--cg-accent); }
.cg .cg-meta { font-size: 13px; color: var(--cg-dim); justify-content: end; column-gap: 16px; }
.cg .cg-meta span { margin-right: auto; }
.cg .cg-meta button, .cg #cgAll { min-height: 42px; font-weight: 700; color: var(--cg-accent); }
.cg .cg-meta:has(button:not([hidden])) { padding-top: 10px; }

/* Kartu. Sisi teks dibatasi oleh lapisan gelap agar tetap terbaca. */
.cg .cg-grid { display: grid; grid-template-columns: repeat(4,minmax(0,1fr)); gap: var(--cg-gap); margin-top: 24px; }
.cg .cg-card { position: relative; min-width: 0; }
.cg .cg-open {
    position: relative; display: flex; flex-direction: column; align-items: start;
    height: 100%; min-height: 202px; border: 1px solid var(--cg-line); background: var(--cg-panel);
    border-radius: 14px; padding: 18px; overflow: hidden; isolation: isolate;
}
.cg .cg-poster {
    position: absolute; z-index: -2; top: 0; right: 0; width: 68%; height: 100%;
    object-fit: cover; object-position: 50% 31%;
    mask-image: linear-gradient(90deg,transparent 0%,#000 52%);
}
.cg .cg-open::before {
    content: ""; position: absolute; inset: 0; z-index: -1;
    background: linear-gradient(0deg,#0d1621 0%,#0d1621de 27%,transparent 66%),
                linear-gradient(90deg,#0a16235c,transparent 80%);
}
.cg .cg-icon {
    isolation: isolate; position: relative; width: 64px; height: 64px; border-radius: 15px;
    overflow: hidden; background: #263c50; box-shadow: 0 3px 12px #0003,0 0 0 1px #ffffff26;
}
.cg .cg-icon b { text-align: center; color: #90ebf8; font: italic 900 21px Arial,sans-serif; letter-spacing: -.055em; max-width: 100%; overflow: hidden; }
.cg .cg-icon img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.cg .cg-info { min-width: 0; max-width: 100%; margin-top: auto; padding-top: 24px; overflow-wrap: anywhere; }
.cg .cg-info h2 { text-shadow: 0 1px 4px #07101b; font-size: 18px; color: #f7fbff; letter-spacing: -.03em; line-height: 1.28; font-weight: 800; }
.cg .cg-type:empty { display: none; }
.cg .cg-type { color: #bbc8d6; margin-top: 3px; font-size: 12px; }
.cg .cg-kind { display: none; font-size: 13px; color: var(--cg-dim); }
.cg .cg-state { gap: 7px; color: #b2bdca; font-size: 12px; margin-top: 12px; }
.cg .cg-state::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; flex: none; }
.cg [data-ready="1"] .cg-state { color: #8fe1c2; }
.cg [data-ready="0"] .cg-poster { filter: saturate(.52) brightness(.79); }
.cg .cg-save { position: absolute; right: 12px; top: 12px; border-radius: 10px; background: #06121dd9; color: #fff; width: 40px; height: 40px; }
.cg .cg-save[aria-pressed=true] svg { fill: var(--cg-accent); stroke: var(--cg-accent); }
.cg .cg-open:is(:hover,:focus-visible) { border-color: var(--cg-accent); }
.cg .cg-save:hover { color: var(--cg-accent); background: #071521; }
.cg .cg-empty { text-align: center; padding: 44px 12px; }
.cg .cg-empty h2 { font-size: 21px; font-weight: 800; }
.cg p { color: var(--cg-dim); margin-top: 8px; line-height: 1.7; }
.cg .cg-local { font-size: 13px; }

/* Tampilan daftar */
.cg .cg-grid.cg-list { grid-template-columns: minmax(0,1fr); gap: 9px; }
.cg .cg-list .cg-open { min-height: 0; flex-direction: row; gap: 18px; align-items: center; padding: 13px 80px 13px 16px; }
.cg .cg-list .cg-poster, .cg .cg-list .cg-open::before { display: none; }
.cg .cg-list .cg-info { flex: 1; padding: 0; margin: 0; display: grid; grid-template-columns: minmax(0,1fr) 34%; align-items: center; }
.cg .cg-list .cg-info h2 { font-size: 16px; }
.cg .cg-list .cg-type { grid-column: 1; }
.cg .cg-list .cg-kind { display: block; grid-area: 1/2/3; }
.cg .cg-list .cg-icon { width: 52px; height: 52px; border-radius: 12px; }
.cg .cg-list .cg-save { top: calc(50% - 20px); background: transparent; }
.cg .cg-list .cg-state { margin: 0; width: 120px; flex: none; }
.cg .cg-help { margin-top: 34px; border-block: 1px solid var(--cg-line); }
.cg summary { list-style: none; padding-block: 20px; font-size: 16px; font-weight: 750; display: flex; justify-content: space-between; align-items: center; }
.cg summary::-webkit-details-marker { display: none; }
.cg summary::after { content: "+"; font: 24px Arial; color: var(--cg-accent); }
.cg details[open] summary::after { content: "−"; }
.cg .cg-help ol { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 24px; padding-bottom: 24px; list-style: none; counter-reset: cg-step; }
.cg .cg-help li { padding-left: 40px; position: relative; counter-increment: cg-step; }
.cg .cg-help li::before { content: counter(cg-step, decimal-leading-zero); color: var(--cg-accent); position: absolute; left: 0; font: italic 800 20px Arial,sans-serif; }
@media (prefers-reduced-motion:no-preference) and (hover:hover) {
    .cg .cg-open {
        transition: border-color .18s; }
}
@media (max-width:1080px) {
    .cg .cg-grid { grid-template-columns: repeat(3,minmax(0,1fr)); }
}
@media (max-width:860px) {
    .cg .cg-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
    .cg .cg-search input { font-size: 16px; }
    .cg .cg-search { width: 52%; }
    .cg .cg-search kbd { display: none; }
    .cg .cg-tabs button { font-size: 14px; }
    .cg .cg-help ol { grid-template-columns: 1fr; }
}
@media (max-width:680px) {
    .cg .cg-hero { border-radius: 15px; }
    .cg .cg-visual { width: 100%; height: 75%; mask-image: none; object-position: 58% 40%; }
    .cg .cg-hero::before { background: linear-gradient(0deg,#0a1725 27%,#081522b8 50%,transparent 74%); }
    .cg .cg-copy { padding: clamp(132px,36vw,198px) 16px 16px; }
    .cg .cg-kicker { font-size: 10px; }
    .cg h1 { font-size: clamp(32px,8vw,44px); margin: 8px 0 16px; }
    .cg .cg-search { width: 100%; height: 48px; }
    .cg .cg-search button { width: 42px; }
    .cg #catalogGrid { margin-top: 8px; }
    .cg .cg-tools { border: 0; }
    .cg .cg-tabs,.cg .cg-actions { width: 100%; justify-content: space-between; }
    .cg .cg-tabs { gap: 5px; border-bottom: 1px solid var(--cg-line); }
    .cg .cg-tabs button { min-height: 52px; font-size: 13px; }
    .cg .cg-grid { margin-top: 14px; }
    .cg .cg-icon b { letter-spacing: -.08em; }
    .cg .cg-open { min-height: 183px; padding: 12px; }
    .cg .cg-poster { width: 76%; }
    .cg .cg-icon { width: 48px; height: 48px; border-radius: 11px; }
    .cg .cg-icon b { font-size: 16px; }
    .cg .cg-info { padding-top: 32px; }
    .cg .cg-info h2 { font-size: 15px; }
    .cg .cg-type,.cg .cg-state { font-size: 11px; }
    .cg .cg-state { margin-top: 8px; }
    .cg .cg-save { width: 36px; height: 36px; top: 7px; right: 7px; }
    .cg .cg-list .cg-open { display: grid; grid-template-columns: 48px minmax(0,1fr); gap: 4px 12px; padding: 12px 48px 12px 12px; }
    .cg .cg-list .cg-icon { grid-row: 1/3; width: 48px; height: 48px; }
    .cg .cg-list .cg-kind { display: none; }
    .cg .cg-list .cg-info { display: block; }
    .cg .cg-list .cg-info h2 { font-size: 14px; }
    .cg .cg-list .cg-state { width: auto; grid-column: 2; }
    .cg .cg-list .cg-save { top: calc(50% - 18px); }
}
@media (max-width:375px) {
    .cg .cg-tabs button { font-size: 12px; }
    .cg .cg-tabs span { margin-left: 0; font-size: 11px; }
    .cg .cg-open { padding: 10px; }
    .cg .cg-info h2 { font-size: 14px; }
    .cg .cg-meta { font-size: 12px; }
}

</style>

<main class="cg" id="hrzCatalog" lang="{{ app()->getLocale() }}">
    <header class="cg-hero">
        <img class="cg-visual" src="{{ $cgBannerUrl }}" alt="" fetchpriority="high" decoding="async">
        <div class="cg-copy">
            <div class="cg-kicker"><i></i>HRZPLAY <span>/</span> {{ __('browse.catalog') }}</div>
            <h1 id="catalogPageTitle">{{ __('browse.game_top_ups') }}</h1>
            <form class="cg-search" role="search" method="get" action="{{ route('games.index') }}" data-ui hidden>
                <button type="submit" aria-label="{{ __('browse.search_games') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="7.2"/><path d="m16 16 5 5"/></svg>
                </button>
                <input id="cgQuery" name="search" type="search" placeholder="{{ __('browse.search_games_or_items_75') }}" aria-label="{{ __('browse.search_game_names_or_items') }}" autocomplete="off" maxlength="90" enterkeyhint="search">
                <kbd aria-hidden="true">/</kbd>
            </form>
        </div>
    </header>

    <section id="catalogGrid" aria-label="{{ __('browse.featured_games') }}">
        <div class="cg-tools" data-ui hidden>
            <div class="cg-tabs" role="group" aria-label="{{ __('browse.game_collection') }}">
                <button type="button" data-group="all" aria-pressed="true">{{ __('browse.all_games') }} <span>{{ count($cgRows) }}</span></button>
                <button type="button" data-group="saved" aria-pressed="false">{{ __('browse.saved') }} <span id="cgSaved">0</span></button>
                <button type="button" data-group="recent" aria-pressed="false">{{ __('browse.recent') }}</button>
            </div>
            <div class="cg-actions">
                <button type="button" class="cg-filter" aria-expanded="false" aria-controls="cgFilters">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h3m4 0h11M3 17h11m4 0h3"/><circle cx="8" cy="7" r="2.3"/><circle cx="16" cy="17" r="2.3"/></svg>
                    Filter <span id="cgBadge" hidden></span>
                </button>
                <div class="cg-switch" role="group" aria-label="{{ __('browse.catalog_view') }}">
                    <button type="button" aria-label="{{ __('browse.grid_view') }}" title="{{ __('browse.grid') }}" data-mode="grid" aria-pressed="true">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                    </button>
                    <button type="button" aria-label="{{ __('browse.list_view') }}" title="{{ __('browse.list') }}" data-mode="list" aria-pressed="false">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h1m4 0h11M4 12h1m4 0h11M4 19h1m4 0h11"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <div id="cgFilters" hidden>
            <div class="cg-categories" role="group" aria-label="{{ __('browse.game_categories') }}">
                <button type="button" data-kind="" aria-pressed="true">{{ __('browse.all_categories') }}</button>
                @foreach ($cgCategories as $category)
                    <button type="button" data-kind="{{ $category }}" aria-pressed="false">{{ $category }}</button>
                @endforeach
            </div>
            <div class="cg-options">
                <label><input type="checkbox" id="cgReady"> {{ __('browse.available_only') }}</label>
                <label>{{ __('browse.sort_by') }}
                    <select id="cgOrder">
                        <option value="default">{{ __('browse.default') }}</option>
                        <option value="name">{{ __('browse.name_a_z') }}</option>
                        <option value="ready">{{ __('browse.available_first') }}</option>
                    </select>
                </label>
            </div>
        </div>
        <div class="cg-meta">
            <span id="cgStatus" class="cg-sr" role="status" aria-atomic="true"></span>
            <button id="cgClear" type="button" hidden>{{ __('browse.clear_history') }}</button>
            <button id="cgReset" type="button" hidden>{{ __('browse.reset_filters') }}</button>
        </div>

        <div class="cg-grid">
            @foreach ($cgRows as $entry)
                <article class="cg-card" data-key="{{ $entry['slug'] }}" data-kind-name="{{ $entry['category'] }}"
                    data-title="{{ $entry['title'] }}" data-terms="{{ $entry['type'] }} {{ $entry['aliases'] }}"
                    data-ready="{{ $entry['ready'] ? '1' : '0' }}">
                    <a class="cg-open" href="{{ route('games.show', $entry['slug']) }}"
                       aria-label="{{ $entry['title'] }}. {{ $entry['ready'] ? __('browse.available_view_packs') : __('browse.unavailable_view_details') }}">
                        @if ($entry['art'])
                            <img class="cg-poster" src="{{ $entry['art'] }}" alt="" loading="lazy" decoding="async">
                        @endif
                        <div class="cg-icon">
                            <b aria-hidden="true">{{ $entry['mark'] }}</b>
                            @if ($entry['icon'])
                                <img src="{{ $entry['icon'] }}" alt="" width="72" height="72" decoding="async">
                            @endif
                        </div>
                        <div class="cg-info">
                            <h2>{{ $entry['title'] }}</h2>
                            <div class="cg-type">{{ $entry['type'] }}</div>
                            <span class="cg-kind">{{ $entry['category'] }}</span>
                        </div>
                        <span class="cg-state">{{ $entry['ready'] ? __('browse.available') : __('browse.unavailable') }}</span>
                    </a>
                    <button type="button" class="cg-save" aria-pressed="false" data-ui hidden
                        aria-label="{{ __('browse.save_name', ['name' => $entry['title']]) }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v17l-7-5-7 5z"/></svg>
                    </button>
                </article>
            @endforeach
        </div>

        <div class="cg-empty" @if (count($cgRows)) hidden @endif>
            <h2>{{ __('browse.the_catalog_is_empty') }}</h2>
            <p>{{ __('browse.games_will_appear_once_added') }}</p>
            <button type="button" id="cgAll" hidden>{{ __('browse.view_all_games') }}</button>
        </div>
        <p class="cg-local" hidden>{{ __('browse.browser_storage_is_unavailable_changes') }}</p>
    </section>

    <details class="cg-help">
        <summary>{{ __('browse.how_to_top_up_on') }}</summary>
        <ol>
            <li><strong>{{ __('browse.choose_a_game') }}</strong><p>{{ __('browse.open_an_available_game_to') }}</p></li>
            <li><strong>{{ __('browse.review_amount') }}</strong><p>{{ __('browse.choose_an_amount_and_review') }}</p></li>
            <li><strong>{{ __('browse.check_account_details') }}</strong><p>{{ __('browse.verify_your_player_id_and') }}</p></li>
        </ol>
    </details>
</main>

<script>
(() => {
    'use strict';
    const root = document.getElementById('hrzCatalog');
    if (!root || root.dataset.mounted) return;
    root.dataset.mounted = '1';
    const one = selector => root.querySelector(selector);
    const all = selector => Array.from(root.querySelectorAll(selector));
    const grid = one('.cg-grid');
    const cards = all('.cg-card');
    const keys = new Set(cards.map(card => card.dataset.key));
    const tabs = all('[data-group]');
    const kinds = all('[data-kind]');
    const modes = all('[data-mode]');
    const input = one('#cgQuery');
    const ready = one('#cgReady');
    const order = one('#cgOrder');
    const filter = one('.cg-filter');
    const panel = one('#cgFilters');
    const reset = one('#cgReset');
    const clear = one('#cgClear');
    const status = one('#cgStatus');
    const empty = one('.cg-empty');
    const badge = one('#cgBadge');
    const prefix = 'hrzplay.home.v1.';
    let group = 'all', kind = '';

    all('img').forEach(img => {
        img.addEventListener('error', () => { img.hidden = true; });
        if (img.complete && !img.naturalWidth) img.hidden = true;
    });

    // Berbagi dua koleksi dengan homepage. Jangan simpan data akun.
    function read(name) {
        try {
            const ids = JSON.parse(localStorage.getItem(prefix + name) || '[]');
            return Array.isArray(ids) ? [...new Set(ids.filter(id => keys.has(id)))] : [];
        } catch {
            one('.cg-local').hidden = false;
            return [];
        }
    }
    function save(name, ids) {
        try { localStorage.setItem(prefix + name, JSON.stringify([...ids])); }
        catch { one('.cg-local').hidden = false; }
    }
    let saved = new Set(read('saved'));
    let recent = read('recent');
    function setMode(value) {
        const mode = value === 'list' ? 'list' : 'grid';
        modes.forEach(btn => btn.setAttribute('aria-pressed', String(btn.dataset.mode === mode)));
        grid.classList.toggle('cg-list', mode === 'list');
    }
    try { setMode(localStorage.getItem('hrzplay.catalog.mode')); }
    catch { setMode('grid'); }

    const normalize = text => text.normalize('NFKC').toLowerCase().replace(/[^\p{L}\p{N}]+/gu, ' ').trim();
    const searchable = new Map(cards.map(card => {
        const d = card.dataset;
        return [card, normalize([d.title,d.terms,d.kindName].join(' '))];
    }));
    function matches(text, terms) {
        const words = text.split(' ');
        return terms.every(term => term.length <= 2
            ? words.some(word => word.startsWith(term))
            : text.includes(term) || text.replaceAll(' ', '').includes(term));
    }
    function reorder() {
        const rows = [...cards];
        if (group === 'recent') {
            rows.sort((a,b) => recent.indexOf(a.dataset.key) - recent.indexOf(b.dataset.key));
        }
        if (order.value === 'name') {
            rows.sort((a,b) => a.dataset.title.localeCompare(b.dataset.title,'id',{ numeric:true }));
        } else if (order.value === 'ready') {
            rows.sort((a,b) => Number(b.dataset.ready) - Number(a.dataset.ready));
        }
        grid.append(...rows);
    }
    function render() {
        const query = normalize(input.value).split(' ').filter(Boolean);
        const applied = Number(Boolean(kind)) + Number(ready.checked) + Number(order.value !== 'default');
        let count = 0;
        cards.forEach(card => {
            const { key, ready: available, kindName } = card.dataset;
            const member = group === 'saved' ? saved.has(key) : group !== 'recent' || recent.includes(key);
            const visible = member && (!kind || kindName === kind) && (!ready.checked || available === '1')
                && matches(searchable.get(card), query);
            card.hidden = !visible;
            if (visible) count++;
            card.querySelector('.cg-save').setAttribute('aria-pressed', String(saved.has(key)));
        });
        tabs.forEach(btn => btn.setAttribute('aria-pressed', String(btn.dataset.group === group)));
        kinds.forEach(btn => btn.setAttribute('aria-pressed', String(btn.dataset.kind === kind)));
        one('#cgSaved').textContent = saved.size;
        badge.hidden = !applied;
        badge.textContent = applied;
        reset.hidden = !applied && !input.value;
        clear.hidden = group !== 'recent' || !recent.length;
        status.classList.toggle('cg-sr', reset.hidden && clear.hidden);
        status.textContent = count + ' ' + (count === 1 ? @json(__('browse.game')) : @json(__('browse.games'))) + (kind ? ' · ' + kind : '') + (ready.checked ? ' · ' + @json(__('browse.available')) : '');
        empty.hidden = count !== 0;
        if (!cards.length) return;
        const noSaved = group === 'saved' && !saved.size;
        const noRecent = group === 'recent' && !recent.length;
        one('.cg-empty h2').textContent = noSaved ? @json(__('browse.no_saved_games')) :
            noRecent ? @json(__('browse.no_recent_games')) : @json(__('browse.no_matching_games_78'));
        one('.cg-empty p').textContent = noSaved ? @json(__('browse.use_the_bookmark_on_a')) :
            noRecent ? @json(__('browse.games_you_open_will_appear')) : @json(__('browse.try_another_title_or_clear'));
        one('#cgAll').hidden = count !== 0;
    }

    function resetFilters() {
        input.value = kind = '';
        order.value = 'default';
        ready.checked = false;
        reorder();
        render();
    }
    filter.addEventListener('click', () => {
        panel.hidden = !panel.hidden;
        filter.setAttribute('aria-expanded', String(!panel.hidden));
    });
    modes.forEach(btn => btn.addEventListener('click', () => {
        setMode(btn.dataset.mode);
        try { localStorage.setItem('hrzplay.catalog.mode', btn.dataset.mode); }
        catch { one('.cg-local').hidden = false; }
    }));
    kinds.forEach(btn => btn.addEventListener('click', () => { kind = btn.dataset.kind; render(); }));
    tabs.forEach(btn => btn.addEventListener('click', () => {
        group = btn.dataset.group;
        reorder();
        render();
    }));
    cards.forEach(card => {
        const id = card.dataset.key;
        const link = card.querySelector('.cg-open');
        const remember = () => {
            recent = [id, ...recent.filter(key => key !== id)];
            save('recent', recent);
        };
        link.addEventListener('click', remember);
        link.addEventListener('auxclick', e => { if (e.button === 1) remember(); });
        card.querySelector('.cg-save').addEventListener('click', () => {
            if (saved.has(id)) saved.delete(id);
            else saved.add(id);
            save('saved', saved);
            render();
            if (card.hidden) one('[data-group="saved"]').focus({preventScroll:true});
        });
    });
    clear.addEventListener('click', () => {
        recent = [];
        save('recent', recent);
        render();
        one('[data-group="recent"]').focus({preventScroll:true});
    });
    reset.addEventListener('click', () => { resetFilters(); input.focus(); });
    one('#cgAll').addEventListener('click', () => {
        group = 'all';
        resetFilters();
        tabs[0].focus();
    });
    input.addEventListener('input', render);
    order.addEventListener('change', () => { reorder(); render(); });
    ready.addEventListener('change', render);
    one('.cg-search').addEventListener('submit', e => {
        e.preventDefault();
        render();
        input.blur();
        one('#catalogGrid').scrollIntoView({block:'start'});
    });
    document.addEventListener('keydown', e => {
        if (e.key !== '/' || e.defaultPrevented || e.metaKey || e.altKey || e.ctrlKey ||
            e.target.isContentEditable || e.target.closest('input,select,textarea,dialog') ||
            document.querySelector('dialog[open],body.storefront-sidebar-open')) return;
        e.preventDefault();
        input.focus();
        input.select();
    });
    function sync() {
        if (!one('.cg-local').hidden) return;
        saved = new Set(read('saved'));
        recent = read('recent');
        reorder();
        render();
    }
    window.addEventListener('pageshow', e => { if (e.persisted) sync(); });
    window.addEventListener('storage', e => { if (!e.key || e.key.startsWith(prefix)) sync(); });
    input.value = (new URLSearchParams(location.search).get('search') || '').slice(0,90);
    all('[data-ui]').forEach(el => { el.hidden = false; });
    render();
})();

</script>
@endsection
