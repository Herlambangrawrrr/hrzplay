@extends('layouts.storefront')

@section('title', __('news.heading').' — HRZPLAY')
@section('description', __('news.description'))

@section('content')
@php
    // Gunakan salinan item pada halaman ini agar urutan dan paginator tetap utuh.
    $filters = array_filter(['q' => $search, 'kategori' => $activeCategory],
        static fn ($value) => $value !== '' && $value !== null);
    $items = collect($news->items());
    $lead = $featuredNews ?? (!$filters && $news->onFirstPage() ? $items->first() : null);

    $remaining = $lead
        ? $items->reject(static fn ($item) => $item->slug === $lead->slug)
        : $items;
    $sideCount = $lead ? 3 : 0;
    $groups = [
        'rail' => $remaining->take($sideCount),
        'latest' => $remaining->skip($sideCount),
    ];
    $total = $news->total() + ($featuredNews && !$items->contains('slug', $featuredNews->slug) ? 1 : 0);
@endphp

<style>
    /* Berita HRZPLAY. Ukuran kolom mengikuti ruang yang tersisa di samping sidebar. */
    #hrzNewsroom.hn {
        --hn-ink: var(--off-white, #e8edf2);
        --hn-title: #f5f8fb;
        --hn-muted: #afbecd;
        --hn-surface: var(--surface, #1d242c);
        --hn-accent: var(--ice-blue, #35b9d6);
        --hn-tint: #55deed;
        --hn-line: rgb(153 186 210 / 19%);
        --hn-gap: clamp(16px, 2cqi, 24px);
        width: min(1200px, 100% - 2 * clamp(16px, 4vw, 48px));
        min-width: 0;
        margin: clamp(18px, 2vw, 30px) auto 64px;
        color: var(--hn-ink);
        font: 500 14px/1.55 var(--font-sans, 'Plus Jakarta Sans', Arial, sans-serif);
        container: hn-page / inline-size;
    }
    .hn *, .hn *::before, .hn *::after { box-sizing: border-box; }
    .hn :is(h1,h2,h3,p,form) { margin: 0; padding: 0; }
    .hn :is(h1,h2,h3) { color: var(--hn-title); text-transform: none; overflow-wrap: anywhere; }
    .hn :is(a,button,input) { color: inherit; font: inherit; }
    .hn a { text-decoration: none; }
    .hn :focus-visible { outline: 2px solid var(--hn-tint); outline-offset: 4px; }
    .hn .hn-sr { position: absolute; width: 1px; height: 1px; padding: 0; overflow: hidden; white-space: nowrap; clip-path: inset(50%); }
    .hn svg { display: block; flex: none; width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 1.75; stroke-linecap: round; stroke-linejoin: round; }
    .hn :is(.hn-edition,.hn-lead,.hn-story,.hn-list,.hn-toolbar) > * { min-width: 0; }

    /* Judul dan navigasi */
    .hn .hn-crumb { display: flex; gap: 10px; align-items: center; color: var(--hn-muted); font-size: 12px; }
    .hn .hn-crumb [aria-current] { color: var(--hn-ink); font-weight: 650; }
    .hn h1 { margin: 8px 0 4px; font-size: clamp(25px, 3.05cqi, 34px); font-weight: 800; line-height: 1.2; letter-spacing: -.044em; }
    .hn .hn-intro { color: #c2cdda; font-size: clamp(13px, 1.4cqi, 15px); line-height: 1.55; }
    .hn #hrzNewsExplore { scroll-margin-top: 84px; }
    .hn .hn-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 12px 20px; margin-top: 18px; padding-bottom: 16px; border-bottom: 1px solid var(--hn-line); }
    .hn .hn-categories { display: flex; flex-wrap: wrap; gap: 8px; }
    .hn .hn-categories a, .hn .hn-pages :is(a,[aria-current]) {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 38px;
        padding: 6px clamp(13px, 1.55cqi, 19px);
        border: 1px solid rgb(185 211 234 / 9%);
        border-radius: 9px;
        background: var(--hn-surface);
        font-size: 13px;
        font-weight: 700;
        letter-spacing: -.012em;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }
    .hn :is(.hn-categories,.hn-pages) [aria-current] {
        background: var(--hn-accent);
        background: color-mix(in srgb, var(--hn-accent) 45%, #35eff7);
        border-color: transparent;
        color: #071a21;
        font-weight: 800;
    }
    .hn .hn-search {
        display: flex;
        align-items: center;
        flex: 0 1 clamp(238px, 27cqi, 326px);
        margin-left: auto;
        padding-right: 12px;
        border: 1px solid #425465;
        border-radius: 9px;
        background: var(--hn-surface);
        color: var(--hn-ink);
    }
    .hn .hn-search:focus-within { border-color: var(--hn-tint); box-shadow: 0 0 0 1px var(--hn-tint); }
    .hn .hn-search :is(input,button) { padding: 0; border: 0; margin: 0; background: transparent; box-shadow: none; }
    .hn .hn-search button { display: grid; place-items: center; flex: 0 0 42px; height: 38px; border-radius: 8px; cursor: pointer; }
    .hn .hn-search button:focus-visible { outline-offset: -3px; }
    .hn .hn-search input[type="search"] { color-scheme: dark; min-width: 0; flex: 1; height: 38px; width: 100%; outline: none; font-size: 13px; }
    .hn .hn-search input::placeholder { color: var(--hn-muted); opacity: 1; }
    .hn .hn-results { display: flex; flex-wrap: wrap; align-items: baseline; gap: 5px 14px; margin-top: 14px; color: var(--hn-muted); font-size: 13px; overflow-wrap: anywhere; }
    .hn .hn-results strong { color: var(--hn-title); }
    .hn :is(.hn-results,.hn-empty) a { color: var(--hn-tint); font-weight: 700; text-underline-offset: 4px; }

    /* Foto, kategori, dan metadata */
    .hn .hn-photo {
        width: 100%;
        display: grid;
        position: relative;
        overflow: hidden;
        isolation: isolate;
        place-items: center;
        border-radius: 9px;
        background: var(--hn-surface);
        box-shadow: inset 0 0 0 1px var(--hn-line);
    }
    .hn .hn-photo img { position: absolute; inset: 0; width: 100%; height: 100%; display: block; object-fit: cover; object-position: center 40%; }
    .hn .hn-fallback { color: var(--hn-ink); font-size: clamp(12px, 1.5cqi, 19px); font-style: italic; font-weight: 900; letter-spacing: -.06em; }
    .hn .hn-fallback span { color: var(--hn-accent); }
    .hn .hn-tag { display: inline-block; width: fit-content; max-width: 100%; padding: 4px 9px; border-radius: 7px; background: #153e4b; color: #a4f3fb; font-size: 11px; font-weight: 750; line-height: 1.25; overflow-wrap: anywhere; }
    .hn .hn-meta { display: flex; align-items: center; gap: 0 9px; color: var(--hn-muted); font-size: 12px; line-height: 1.55; }
    .hn .hn-meta time { flex: none; white-space: nowrap; }
    .hn .hn-byline { display: block; min-width: 0; text-overflow: ellipsis; white-space: nowrap; overflow: hidden; }
    .hn .hn-meta > * + *::before { content: '·'; margin-right: 9px; color: #879aaa; }

    /* Artikel utama dan tiga berita di sisi kanan */
    .hn .hn-edition { display: grid; grid-template-columns: minmax(0, 2.24fr) minmax(0, 1fr); gap: var(--hn-gap); margin-top: 16px; }
    .hn .hn-feature:only-child, .hn .hn-latest { grid-column: 1 / -1; }
    .hn .hn-lead {
        display: grid;
        height: 100%;
        grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr);
        gap: var(--hn-gap);
        align-items: center;
        border-radius: 13px;
    }
    .hn .hn-lead .hn-photo { align-self: stretch; min-height: clamp(206px, 21cqi, 266px); border-radius: 13px; }
    .hn .hn-lead .hn-fallback { font-size: clamp(24px, 3.2cqi, 38px); }
    .hn .hn-lead h2 {
        margin-top: 9px;
        font-size: clamp(20px, 2.13cqi, 26px);
        font-weight: 800;
        line-height: 1.27;
        letter-spacing: -.035em;
        text-wrap: pretty;
    }
    .hn .hn-lead p { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; overflow-wrap: anywhere; margin-top: 9px; color: #c1ccda; font-size: clamp(13px, 1.26cqi, 14px); line-height: 1.55; }
    .hn .hn-lead .hn-meta { margin-top: 14px; }
    .hn .hn-lead .hn-meta svg { width: 21px; height: 21px; padding: 3px; border-radius: 50%; background: #294451; color: #b2edf6; }
    .hn .hn-meta svg + .hn-byline::before { content: none; }
    .hn .hn-feature:only-child .hn-lead { grid-template-columns: 1.2fr 1fr; }
    .hn .hn-feature:only-child .hn-photo { min-height: clamp(220px, 28cqi, 335px); }
    .hn .hn-rail { border-left: 1px solid var(--hn-line); padding-left: var(--hn-gap); }
    .hn .hn-list { display: grid; gap: var(--hn-gap); }
    .hn .hn-rail .hn-list { height: 100%; gap: 14px; align-content: space-between; }
    .hn .hn-rail .hn-list:has(> :nth-child(2):last-child) { align-content: center; gap: 24px; }
    .hn .hn-story { display: grid; gap: 9px; border-radius: 9px; }
    .hn .hn-rail .hn-story { grid-template-columns: 39% minmax(0, 1fr); align-items: center; gap: clamp(10px, 1.3cqi, 16px); }
    .hn .hn-rail .hn-photo { aspect-ratio: 1.8; border-radius: 7px; }
    .hn .hn-story h3 { font-size: clamp(14px, 1.46cqi, 17px); font-weight: 750; line-height: 1.39; letter-spacing: -.022em; text-wrap: pretty; }
    .hn .hn-rail h3 { font-size: clamp(12.5px, 1.26cqi, 14.5px); }
    .hn .hn-story .hn-meta { margin-top: 6px; }
    .hn .hn-rail .hn-meta { font-size: 11px; gap: 5px; }
    .hn .hn-rail .hn-meta > * + *::before { margin-right: 5px; }

    /* Daftar lanjutan */
    .hn .hn-latest:not(:first-child) { padding-top: 16px; border-top: 1px solid var(--hn-line); }
    .hn .hn-latest h2 { display: flex; align-items: center; gap: 10px; font-size: clamp(19px, 2.05cqi, 23px); line-height: 1.35; letter-spacing: -.03em; font-weight: 800; margin-bottom: 14px; }
    .hn .hn-latest h2::before { content: ''; flex: 0 0 3px; height: .95em; background: var(--hn-tint); border-radius: 2px; }
    .hn .hn-latest .hn-list { grid-template-columns: repeat(4, minmax(0, 1fr)); row-gap: 26px; }
    .hn .hn-latest .hn-photo { aspect-ratio: 2.45; }
    .hn .hn-photo .hn-tag { position: absolute; left: 9px; bottom: 8px; max-width: calc(100% - 18px); color: #09202a; background: #62e8f2; font-size: 10.5px; }
    .hn .hn-pages { display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 8px; margin-top: 30px; }
    .hn .hn-pages :is(a,[aria-current]) { min-width: 36px; min-height: 36px; padding: 6px 9px; border-radius: 8px; font-variant-numeric: tabular-nums; }
    .hn .hn-pages [aria-hidden] { color: var(--hn-muted); }
    .hn .hn-empty { padding: clamp(36px, 6cqi, 72px) 0; text-align: center; }
    .hn .hn-empty h2 { font-size: 21px; font-weight: 750; letter-spacing: -.025em; }
    .hn .hn-empty p { margin: 6px auto 12px; color: var(--hn-muted); }

    @media (hover: hover) {
        .hn :is(.hn-lead,.hn-story):hover :is(h2,h3), .hn .hn-crumb a:hover, .hn .hn-search button:hover { color: var(--hn-tint); }
        .hn :is(.hn-categories,.hn-pages) a:not([aria-current]):hover { border-color: var(--hn-accent); }
        .hn :is(.hn-empty,.hn-results) a:hover { text-decoration: underline; }
    }
    @media (prefers-reduced-motion: no-preference) {
        .hn :is(h2,h3,.hn-crumb a,.hn-search button) { transition: color .16s ease; }
        .hn :is(.hn-categories,.hn-pages) a { transition: border-color .16s ease; }
    }

    @container hn-page (min-width: 901px) {
        .hn .hn-rail article:only-child .hn-story { grid-template-columns: 1fr; }
        .hn .hn-rail article:only-child .hn-photo { aspect-ratio: 2.05; }
        .hn .hn-rail article:only-child h3 { font-size: 16px; }
    }
    @container hn-page (max-width: 900px) {
        .hn .hn-edition { grid-template-columns: minmax(0, 1fr); }
        .hn .hn-lead { grid-template-columns: minmax(0, 1.24fr) minmax(0, 1fr); }
        .hn .hn-rail { border: 0; padding: 0; }
        .hn .hn-rail .hn-list,
        .hn .hn-latest .hn-list { grid-template-columns: repeat(3, minmax(0, 1fr)); column-gap: 16px; }
        .hn .hn-rail .hn-story { grid-template-columns: minmax(0, 1fr); gap: 9px; }
        .hn .hn-rail .hn-photo { aspect-ratio: 2.15; }
        .hn .hn-rail h3 { font-size: 14px; }
    }
    @container hn-page (max-width: 820px) {
        .hn .hn-search { flex-basis: 100%; }
        .hn .hn-search input[type="search"] { font-size: 16px; }
        .hn .hn-search :is(button,input[type="search"]) { height: 42px; }
    }
    @container hn-page (max-width: 635px) {
        .hn .hn-toolbar { margin-top: 15px; padding-bottom: 14px; }
        .hn .hn-categories { gap: 7px; }
        .hn .hn-categories a { font-size: 12.5px; padding: 7px 12px; }
        .hn .hn-lead, .hn .hn-feature:only-child .hn-lead { grid-template-columns: minmax(0, 1fr); gap: 12px; }
        .hn .hn-lead .hn-photo, .hn .hn-feature:only-child .hn-photo { min-height: 0; aspect-ratio: 1.86; border-radius: 10px; }
        .hn .hn-lead h2 { margin-top: 7px; font-size: clamp(20px, 5.6cqi, 24px); }
        .hn .hn-lead p { margin-top: 6px; -webkit-line-clamp: 2; }
        .hn .hn-lead .hn-meta { margin-top: 10px; }
        .hn .hn-rail { padding-top: 15px; border-top: 1px solid var(--hn-line); }
        .hn .hn-rail .hn-list, .hn .hn-rail .hn-list:has(> :nth-child(2):last-child) { grid-template-columns: minmax(0, 1fr); gap: 15px; }
        .hn .hn-rail .hn-story { grid-template-columns: min(33%, 148px) minmax(0, 1fr); gap: 12px; }
        .hn .hn-rail .hn-photo { aspect-ratio: 1.55; }
        .hn .hn-rail h3 { font-size: clamp(13px, 3.65cqi, 15px); }
        .hn .hn-latest .hn-list { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px 14px; }
        .hn .hn-latest .hn-photo { aspect-ratio: 1.8; }
        .hn .hn-story .hn-meta { font-size: 11.5px; margin-top: 5px; }
        .hn .hn-pages { gap: 6px; }
        .hn .hn-pages :is(a,[aria-current]) { min-width: 38px; min-height: 40px; }
    }
    @container hn-page (max-width: 420px) {
        .hn .hn-latest .hn-list { grid-template-columns: minmax(0, 1fr); gap: 22px; }
        .hn .hn-latest .hn-photo { aspect-ratio: 2.18; }
        .hn .hn-latest h3 { font-size: 16px; }
        .hn .hn-categories a { padding-inline: 10px; }
        .hn .hn-rail .hn-meta time + .hn-byline { display: none; }
    }
</style>

<main id="hrzNewsroom" class="hn" lang="{{ app()->getLocale() }}">
    <header>
        <nav class="hn-crumb" aria-label="{{ __('news.location') }}">
            <a href="{{ route('home') }}">{{ __('news.home') }}</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ __('news.heading') }}</span>
        </nav>

        <h1>{{ __('news.heading') }}</h1>
        <p class="hn-intro">{{ __('news.intro') }}</p>

        <div class="hn-toolbar" id="hrzNewsExplore">
            <nav class="hn-categories" aria-label="{{ __('news.categories') }}">
                <a href="{{ route('news.index', ['q' => $filters['q'] ?? null]) }}"
                   @if ($activeCategory === '') aria-current="page" @endif>
                    {{ __('news.all') }}
                </a>
                @foreach ($categories as $key => $label)
                    <a href="{{ route('news.index', ['kategori' => $key, 'q' => $filters['q'] ?? null]) }}"
                       @if ($activeCategory === $key) aria-current="page" @endif>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            <form action="{{ route('news.index') }}" method="GET" class="hn-search" role="search" aria-label="{{ __('news.search_label') }}">
                @if (isset($filters['kategori']))
                    <input type="hidden" name="kategori" value="{{ $activeCategory }}">
                @endif
                <label class="hn-sr" for="hrzNewsSearch">{{ __('news.search') }}</label>
                <button type="submit" aria-label="{{ __('news.search') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="10.5" cy="10.5" r="7.5"></circle>
                        <path d="m16 16 5 5"></path>
                    </svg>
                </button>
                <input id="hrzNewsSearch" type="search" name="q" value="{{ $search }}"
                       placeholder="{{ __('news.placeholder') }}" enterkeyhint="search">
            </form>
        </div>

        @if ($filters && ($lead || $items->isNotEmpty()))
            <p class="hn-results">
                <span>
                    {{ trans_choice('news.count', $total) }}
                    @if ($search !== '') {{ __('news.for') }} <strong>“{{ $search }}”</strong> @endif
                    @if (isset($filters['kategori'])) {{ __('news.in') }} <strong>{{ $categories[$activeCategory] ?? $activeCategory }}</strong> @endif
                </span>
                <a href="{{ route('news.index') }}">{{ __('news.clear') }}</a>
            </p>
        @endif
    </header>

    @if ($lead || $items->isNotEmpty())
        <div class="hn-edition">
            @if ($lead)
                @php
                    $leadAuthor = ($lead === $featuredNews || $lead->relationLoaded('author'))
                        ? ($lead->author?->name ?? __('news.team'))
                        : null;
                    $summary = $lead->localized_excerpt ?: \Illuminate\Support\Str::limit(strip_tags($lead->localized_content ?? ''), 190);
                @endphp
                <article class="hn-feature" aria-labelledby="hnLeadTitle">
                    <a class="hn-lead" href="{{ route('news.show', $lead->slug) }}" aria-labelledby="hnLeadTitle">
                        <div class="hn-photo">
                            @if ($lead->thumbnail)
                                <img src="{{ asset('storage/' . $lead->thumbnail) }}"
                                     alt="{{ $lead->localized_alt }}" fetchpriority="high">
                            @else
                                <span class="hn-fallback" aria-hidden="true">HRZ<span>PLAY</span></span>
                            @endif
                        </div>
                        <div>
                            @if ($lead->category_label)
                                <span class="hn-tag">{{ $lead->category_label }}</span>
                            @endif
                            <h2 id="hnLeadTitle"><span lang="{{ $lead->content_locale }}">{{ $lead->localized_title }}</span></h2>
                            @if ($summary)
                                <p lang="{{ $lead->content_locale }}">{{ $summary }}</p>
                            @endif
                            <div class="hn-meta">
                                @if ($leadAuthor)
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <circle cx="12" cy="8" r="3.5"></circle>
                                        <path d="M5 21a7 7 0 0 1 14 0"></path>
                                    </svg>
                                    <span class="hn-byline">{{ $leadAuthor }}</span>
                                @endif
                                @if ($lead->published_at)
                                    <time datetime="{{ $lead->published_at->toIso8601String() }}">
                                        {{ $lead->published_at->copy()->setTimezone('Asia/Jakarta')->locale(app()->getLocale())->translatedFormat('d M Y') }}
                                    </time>
                                @endif
                            </div>
                        </div>
                    </a>
                </article>
            @endif

            @foreach ($groups as $position => $stories)
                @continue($stories->isEmpty())
                @php
                    $isRail = $position === 'rail';
                    $headingId = $isRail ? 'hnSideTitle' : 'hrzNewsLatestTitle';
                @endphp
                <section class="hn-{{ $position }}" aria-labelledby="{{ $headingId }}">
                    <h2 id="{{ $headingId }}" @if ($isRail) class="hn-sr" @endif>
                        {{ $isRail ? __('news.other') : ($search !== '' ? __('news.results') : ($categories[$activeCategory] ?? __('news.latest'))) }}
                    </h2>

                    <div class="hn-list">
                        @foreach ($stories as $item)
                            @php
                                // Jangan memuat relasi penulis satu per satu di halaman berita.
                                $byline = $item->relationLoaded('author') ? $item->author?->name : null;
                                $titleId = 'hnTitle-' . $position . '-' . $loop->iteration;
                            @endphp
                            <article>
                                <a class="hn-story" href="{{ route('news.show', $item->slug) }}" aria-labelledby="{{ $titleId }}">
                                    <div class="hn-photo">
                                        @if ($item->thumbnail)
                                            <img src="{{ asset('storage/' . $item->thumbnail) }}"
                                                 alt="{{ $item->localized_alt }}"
                                                 loading="{{ $isRail || (!$lead && $loop->iteration <= 2) ? 'eager' : 'lazy' }}"
                                                 decoding="async">
                                        @else
                                            <span class="hn-fallback" aria-hidden="true">HRZ<span>PLAY</span></span>
                                        @endif
                                        @if (!$isRail && $item->category_label)
                                            <span class="hn-tag">{{ $item->category_label }}</span>
                                        @endif
                                    </div>
                                    <div>
                                        <h3 id="{{ $titleId }}"><span lang="{{ $item->content_locale }}">{{ $item->localized_title }}</span></h3>
                                        <div class="hn-meta">
                                            @if ($item->published_at)
                                                <time datetime="{{ $item->published_at->toIso8601String() }}">
                                                    {{ $item->published_at->copy()->setTimezone('Asia/Jakarta')->locale(app()->getLocale())->translatedFormat('d M Y') }}
                                                </time>
                                            @endif
                                            @if ($byline)
                                                <span class="hn-byline">{{ $byline }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </a>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @else
        <section class="hn-empty">
            @if ($search !== '')
                <h2>{{ __('news.not_found') }}</h2>
                <p>{{ __('news.try') }}</p>
            @elseif ($activeCategory !== '')
                <h2>{{ __('news.empty_category') }}</h2>
                <p>{{ __('news.choose') }}</p>
            @elseif ($news->currentPage() > 1)
                <h2>{{ __('news.empty_page') }}</h2>
            @else
                <h2>{{ __('news.empty') }}</h2>
                <p>{{ __('news.empty_desc') }}</p>
            @endif
            @if ($filters || $news->currentPage() > 1)
                <a href="{{ route('news.index') }}">{{ __('news.view_all') }}</a>
            @endif
        </section>
    @endif

    @if ($news->hasPages() && $items->isNotEmpty())
        @php
            $currentPage = $news->currentPage();
            $lastPage = $news->lastPage();
            $start = max(1, min($currentPage - 1, $lastPage - 2));
            $pages = $lastPage <= 5
                ? range(1, $lastPage)
                : array_values(array_unique([1, ...range($start, $start + 2), $lastPage]));
            $pagination = (clone $news)->appends($filters);
        @endphp
        <nav class="hn-pages" aria-label="{{ __('news.pages') }}">
            @foreach ($pages as $index => $page)
                @if ($index > 0 && $page > $pages[$index - 1] + 1)
                    <span aria-hidden="true">…</span>
                @endif
                @if ($page === $currentPage)
                    <span aria-current="page" aria-label="{{ __('news.page', ['page' => $page]) }}">{{ $page }}</span>
                @else
                    <a href="{{ $pagination->url($page) }}" aria-label="{{ __('news.page', ['page' => $page]) }}">{{ $page }}</a>
                @endif
            @endforeach
        </nav>
    @endif
</main>
@endsection
