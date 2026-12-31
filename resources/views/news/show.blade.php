@extends('layouts.storefront')

@section('title', $news->localized_title . ' — HRZPLAY')
@section('description', $news->localized_excerpt ?: \Illuminate\Support\Str::limit(strip_tags($news->localized_content), 155))

@section('content')
@php
    $readingMinutes = max(1, (int) ceil(str_word_count(strip_tags($news->localized_content)) / 200));
    $publishedDate = $news->published_at?->copy()->setTimezone('Asia/Jakarta')->locale(app()->getLocale())->translatedFormat('d F Y');
    $authorName = $news->author?->name ?? __('news.team');
    $articleUrl = route('news.show', $news->slug);
@endphp

<style>
    /* Detail berita · mengikuti lebar dan warna halaman daftar berita. */
    #hrzNewsDetail.hnd {
        --hnd-ink: var(--off-white, #e8edf2);
        --hnd-title: #f5f8fb;
        --hnd-muted: #afbecd;
        --hnd-surface: var(--surface, #1d242c);
        --hnd-accent: var(--ice-blue, #35b9d6);
        --hnd-tint: #55deed;
        --hnd-line: rgb(153 186 210 / 19%);
        width: min(1200px, 100% - 2 * clamp(16px, 4vw, 48px));
        min-width: 0;
        margin: clamp(18px, 2vw, 30px) auto 64px;
        color: var(--hnd-ink);
        font: 500 14px/1.55 var(--font-sans, 'Plus Jakarta Sans', Arial, sans-serif);
        container: news-detail / inline-size;
    }
    #hrzNewsDetail.hnd-single { max-width: 790px; }
    .hnd *, .hnd *::before, .hnd *::after { box-sizing: border-box; }
    .hnd :is(h1,h2,h3,h4,h5,h6,p,figure,blockquote,pre,ul,ol,hr) { margin: 0; padding: 0; }
    .hnd :is(h1,h2,h3,h4,h5,h6) { color: var(--hnd-title); text-transform: none; overflow-wrap: anywhere; }
    .hnd a { color: inherit; text-decoration: none; }
    .hnd :focus-visible { outline: 2px solid var(--hnd-tint); outline-offset: 3px; }
    .hnd svg { display: block; width: 18px; height: 18px; flex: none; fill: none; stroke: currentColor; stroke-width: 1.75; stroke-linecap: round; stroke-linejoin: round; }
    .hnd .hnd-crumb {
        display: flex;
        align-items: center;
        gap: 10px;
        padding-bottom: 15px;
        margin-bottom: clamp(18px, 2cqi, 24px);
        border-bottom: 1px solid var(--hnd-line);
        color: var(--hnd-muted);
        font-size: 12px;
        white-space: nowrap;
    }
    .hnd .hnd-crumb [aria-current] { color: var(--hnd-ink); font-weight: 650; overflow: hidden; text-overflow: ellipsis; }
    .hnd .hnd-layout { display: grid; grid-template-columns: minmax(0, 1fr); gap: clamp(20px, 2.45cqi, 30px); align-items: start; }
    .hnd .hnd-article { min-width: 0; container: news-story / inline-size; }

    /* Kategori, judul dan ringkasan */
    .hnd .hnd-category-row { display: flex; align-items: center; flex-wrap: wrap; gap: 6px 12px; margin-bottom: 10px; }
    .hnd .hnd-category { padding: 5px 10px; border-radius: 7px; background: #153e4b; color: #a4f3fb; font-size: 12px; line-height: 1.35; font-weight: 750; overflow-wrap: anywhere; }
    .hnd .hnd-pick { color: var(--hnd-muted); font-size: 12px; font-weight: 600; }
    .hnd .hnd-header h1 {
        font-size: 30px;
        font-size: clamp(26px, 4.8cqi, 38px);
        font-weight: 800;
        line-height: 1.22;
        letter-spacing: -.038em;
        text-wrap: balance;
    }
    .hnd .hnd-deck { margin-top: 12px; color: #c2cdda; font-size: clamp(15px, 2.22cqi, 17px); font-weight: 450; line-height: 1.62; overflow-wrap: anywhere; text-wrap: pretty; }

    /* Penulis dan aksi berbagi. Kelas engagement dipakai pengelola salin tautan di storefront. */
    .hnd .hnd-tools.hrz-article-engagement {
        display: flex;
        position: relative;
        flex-flow: row wrap;
        justify-content: space-between;
        align-items: center;
        gap: 10px 16px;
        margin: 19px 0;
        padding: 0;
        border: 0;
    }
    .hnd .hnd-author { display: flex; min-width: 0; align-items: center; gap: 11px; }
    .hnd .hnd-initial {
        display: grid;
        place-items: center;
        flex: 0 0 38px;
        height: 38px;
        border-radius: 50%;
        background: #294451;
        color: #b2edf6;
        font-size: 16px;
        font-weight: 750;
    }
    .hnd .hnd-author-info { min-width: 0; }
    .hnd .hnd-author-info strong { display: block; font-size: 14px; font-weight: 750; color: var(--hnd-title); line-height: 1.45; overflow-wrap: anywhere; }
    .hnd .hnd-meta { display: flex; align-items: center; flex-wrap: wrap; gap: 3px 12px; margin-top: 3px; font-size: 12px; line-height: 1.5; color: var(--hnd-muted); }
    .hnd .hnd-meta > * { display: inline-flex; gap: 5px; align-items: center; white-space: nowrap; }
    .hnd .hnd-meta svg { width: 14px; height: 14px; }
    .hnd .hnd-views { font-variant-numeric: tabular-nums; }
    .hnd .hnd-share { display: flex; align-items: center; gap: 2px; }
    .hnd .hnd-share-label { font-size: 12px; font-weight: 600; color: var(--hnd-muted); margin-right: 6px; }
    .hnd .hnd-share :is(a,button) {
        display: grid;
        place-items: center;
        width: 38px;
        height: 38px;
        border: 0;
        border-radius: 8px;
        color: #d0dce6;
        background: transparent;
        padding: 0;
        margin: 0;
        cursor: pointer;
        touch-action: manipulation;
    }
    .hnd .hnd-share .hnd-solid { fill: currentColor; stroke: none; }
    .hnd .hnd-share .hnd-whatsapp { width: 21px; height: 21px; }
    .hnd .hnd-share button:not(.is-copied) .hnd-check,
    .hnd .hnd-share button.is-copied .hnd-copy { display: none; }
    .hnd .hnd-share button.is-copied { color: var(--hnd-tint); background: #153e4b; }
    .hnd .hnd-status:not(:empty) {
        position: absolute;
        z-index: 2;
        right: 0;
        top: calc(100% + 6px);
        max-width: 100%;
        padding: 8px 12px;
        border-radius: 8px;
        background: #223846;
        color: var(--hnd-title);
        font-size: 13px;
        box-shadow: 0 3px 14px rgb(0 0 0 / 16%);
    }

    /* Pertahankan seluruh gambar sampul, termasuk bila ada teks dekat tepinya. */
    .hnd .hnd-cover { overflow: hidden; border-radius: 13px; background: var(--hnd-surface); }
    .hnd .hnd-cover img { display: block; width: 100%; height: auto; max-height: 80vh; object-fit: contain; }

    /* Isi Markdown */
    .hnd .hnd-body {
        max-width: 74ch;
        margin-top: clamp(20px, 3.5cqi, 30px);
        color: #d8e1e9;
        font-size: 16px;
        font-size: clamp(16px, 2.24cqi, 17px);
        font-weight: 400;
        line-height: 1.82;
        overflow-wrap: anywhere;
    }
    .hnd .hnd-header + .hnd-body { margin-top: 0; padding-top: 20px; border-top: 1px solid var(--hnd-line); }
    .hnd .hnd-body > * + * { margin-top: 1.12em; }
    .hnd .hnd-body :is(p,li) { color: inherit; font: inherit; line-height: inherit; }
    .hnd .hnd-body :is(h1,h2,h3,h4,h5,h6) { font-weight: 780; line-height: 1.35; letter-spacing: -.026em; scroll-margin-top: 90px; text-wrap: pretty; }
    .hnd .hnd-body :is(h1,h2) { font-size: 1.45em; }
    .hnd .hnd-body h3 { font-size: 1.21em; }
    .hnd .hnd-body :is(h4,h5,h6) { font-size: 1.05em; }
    .hnd .hnd-body > * + :is(h1,h2,h3,h4,h5,h6) { margin-top: 1.55em; }
    .hnd .hnd-body :is(h1,h2,h3,h4,h5,h6) + * { margin-top: .65em; }
    .hnd .hnd-body strong { color: var(--hnd-title); font-weight: 750; }
    .hnd .hnd-body a { color: var(--hnd-tint); text-decoration: underline; text-decoration-thickness: 1px; text-underline-offset: .22em; }
    .hnd .hnd-body :is(ul,ol) { padding-inline-start: 1.55em; }
    .hnd .hnd-body ul { list-style: disc outside; }
    .hnd .hnd-body ol { list-style: decimal outside; }
    .hnd .hnd-body li::marker { color: var(--hnd-tint); font-weight: 650; }
    .hnd .hnd-body li + li, .hnd .hnd-body li > * + * { margin-top: .4em; }
    .hnd .hnd-body blockquote { border-left: 3px solid var(--hnd-accent); padding-left: 1.1em; color: #bdd0dd; }
    .hnd .hnd-body blockquote > * + * { margin-top: .8em; }
    .hnd .hnd-body img { display: block; max-width: 100%; height: auto; margin: 1.35em auto; border-radius: 9px; }
    .hnd .hnd-body hr { border: 0; border-top: 1px solid var(--hnd-line); margin-block: 2em; }
    .hnd .hnd-body code { font-family: ui-monospace, Consolas, monospace; font-size: .9em; }
    .hnd .hnd-body :not(pre) > code { padding: .12em .33em; background: var(--hnd-surface); border-radius: 4px; }
    .hnd .hnd-body pre { max-width: 100%; overflow-x: auto; white-space: pre; background: #10161d; padding: 15px 18px; border-radius: 9px; line-height: 1.55; }
    .hnd .hnd-body table { display: block; max-width: 100%; overflow-x: auto; border-collapse: collapse; font-size: .93em; line-height: 1.55; }
    .hnd .hnd-body :is(th,td) { padding: 9px 13px; border: 1px solid var(--hnd-line); text-align: start; vertical-align: top; }
    .hnd .hnd-body th { background: var(--hnd-surface); color: var(--hnd-title); }

    /* Navigasi penutup dan artikel terkait */
    .hnd .hnd-end { margin-top: 32px; border-top: 1px solid var(--hnd-line); padding-top: 14px; }
    .hnd .hnd-end a { display: inline-flex; min-height: 40px; align-items: center; color: var(--hnd-tint); font-weight: 700; text-underline-offset: 4px; }
    .hnd .hnd-related { min-width: 0; }
    .hnd .hnd-related h2 { display: flex; gap: 10px; align-items: center; font-size: 20px; letter-spacing: -.03em; line-height: 1.35; font-weight: 800; margin-bottom: 18px; }
    .hnd .hnd-related h2::before { content: ''; width: 3px; height: .95em; flex: none; border-radius: 2px; background: var(--hnd-tint); }
    .hnd .hnd-list { display: grid; grid-template-columns: minmax(0, 1fr); gap: 20px 24px; }
    .hnd .hnd-story { display: grid; grid-template-columns: min(38%, 144px) minmax(0, 1fr); align-items: center; gap: clamp(11px, 1.28cqi, 16px); border-radius: 8px; }
    .hnd .hnd-story > :only-child { grid-column: 1 / -1; }
    .hnd .hnd-thumb { width: 100%; aspect-ratio: 1.65; border-radius: 8px; background: var(--hnd-surface); object-fit: cover; object-position: center 40%; }
    .hnd .hnd-topic { display: block; color: var(--hnd-tint); font-size: 11px; font-weight: 700; line-height: 1.35; overflow-wrap: anywhere; margin-bottom: 4px; }
    .hnd .hnd-story h3 { font-size: clamp(13px, 1.29cqi, 15px); font-weight: 750; line-height: 1.4; letter-spacing: -.019em; text-wrap: pretty; }
    .hnd .hnd-story time { display: block; color: var(--hnd-muted); font-size: 11.5px; margin-top: 5px; }
    @media (hover: hover) {
        .hnd .hnd-crumb a:hover, .hnd .hnd-story:hover h3 { color: var(--hnd-tint); }
        .hnd .hnd-category:hover { background: #1a5360; }
        .hnd .hnd-share :is(a,button):hover { color: var(--hnd-tint); background: var(--hnd-surface); }
        .hnd .hnd-body a:hover { color: var(--hnd-title); }
        .hnd .hnd-end a:hover { text-decoration: underline; }
    }
    @media (prefers-reduced-motion: no-preference) {
        .hnd :is(.hnd-story h3,.hnd-crumb a,.hnd-share a,.hnd-share button,.hnd-category) { transition: color .15s ease, background-color .15s ease; }
    }
    @container news-detail (min-width: 901px) {
        .hnd .hnd-layout { grid-template-columns: minmax(0, 2.24fr) minmax(0, 1fr); }
        .hnd .hnd-related { padding-left: clamp(18px, 2cqi, 24px); border-left: 1px solid var(--hnd-line); }
    }
    @container news-detail (min-width: 650px) and (max-width: 900px) {
        .hnd .hnd-list { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .hnd .hnd-story h3 { font-size: 14px; }
    }
    @container news-detail (max-width: 649px) {
        .hnd .hnd-crumb { gap: 7px; font-size: 11.5px; padding-bottom: 12px; margin-bottom: 15px; }
        .hnd .hnd-story { grid-template-columns: min(33%, 140px) minmax(0, 1fr); }
        .hnd .hnd-thumb { aspect-ratio: 1.45; }
        .hnd .hnd-story h3 { font-size: 14px; }
        .hnd .hnd-list { row-gap: 17px; }
    }
    @container news-story (max-width: 595px) {
        .hnd .hnd-tools.hrz-article-engagement { margin: 16px 0 12px; }
        .hnd .hnd-share { width: 100%; gap: 4px; border-top: 1px solid var(--hnd-line); padding-top: 6px; }
        .hnd .hnd-share-label { margin-right: auto; }
        .hnd .hnd-views-label { position: absolute; width: 1px; height: 1px; clip-path: inset(50%); overflow: hidden; white-space: nowrap; }
        .hnd .hnd-share :is(a,button) { width: 44px; height: 44px; }
        .hnd .hnd-cover { border-radius: 10px; }
        .hnd .hnd-body { line-height: 1.75; }
        .hnd .hnd-body :is(h1,h2) { font-size: 1.32em; }
    }
    @container news-story (max-width: 400px) {
        .hnd .hnd-initial { display: none; }
        .hnd .hnd-meta { column-gap: 10px; }
        .hnd .hnd-header h1 { font-size: 25px; }
    }
</style>

<main id="hrzNewsDetail" class="hnd{{ $relatedNews->isEmpty() ? ' hnd-single' : '' }}" lang="{{ app()->getLocale() }}">
    <nav class="hnd-crumb" aria-label="{{ __('news.location') }}">
        <a href="{{ route('home') }}">{{ __('news.home') }}</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('news.index') }}">{{ __('news.heading') }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page" lang="{{ $news->content_locale }}">{{ $news->localized_title }}</span>
    </nav>

    <div class="hnd-layout">
        <article class="hnd-article" aria-labelledby="hndArticleTitle">
            <header class="hnd-header">
                @if ($news->category_label || $news->is_featured)
                    <div class="hnd-category-row">
                        @if ($news->category_label)
                            <a class="hnd-category" href="{{ route('news.index', ['kategori' => $news->category]) }}">
                                {{ $news->category_label }}
                            </a>
                        @endif
                        @if ($news->is_featured)
                            <span class="hnd-pick">{{ __('news.pick') }}</span>
                        @endif
                    </div>
                @endif

                @if (app()->getLocale() === 'en' && $news->content_locale === 'id')
                    <p>{{ __('news.fallback') }}</p>
                @endif
                <h1 id="hndArticleTitle" lang="{{ $news->content_locale }}">{{ $news->localized_title }}</h1>
                @if ($news->localized_excerpt)
                    <p class="hnd-deck" lang="{{ $news->content_locale }}">{{ $news->localized_excerpt }}</p>
                @endif

                <div class="hnd-tools hrz-article-engagement">
                    <div class="hnd-author">
                        <span class="hnd-initial" aria-hidden="true">
                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim($authorName), 0, 1)) }}
                        </span>
                        <div class="hnd-author-info">
                            <strong>{{ $authorName }}</strong>
                            <div class="hnd-meta">
                                @if ($publishedDate)
                                    <time datetime="{{ $news->published_at->toIso8601String() }}">{{ $publishedDate }}</time>
                                @endif
                                <span>
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9"></circle>
                                        <path d="M12 7v5l3 2"></path>
                                    </svg>
                                    {{ trans_choice('news.minutes', $readingMinutes) }}
                                </span>
                                <span class="hnd-views" title="{{ __('news.views_title') }}">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12Z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    {{ number_format((int) $news->views_count, 0, app()->getLocale() === 'en' ? '.' : ',', app()->getLocale() === 'en' ? ',' : '.') }}
                                    <span class="hnd-views-label">{{ trans_choice('news.views', $news->views_count) }}</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="hnd-share" role="group" aria-label="{{ __('news.share_article') }}">
                        <span class="hnd-share-label" aria-hidden="true">{{ __('news.share') }}</span>
                        <a href="https://wa.me/?text={{ rawurlencode($news->localized_title . ' ' . $articleUrl) }}"
                           target="_blank" rel="noopener noreferrer" aria-label="{{ __('news.whatsapp') }}" title="WhatsApp">
                            <svg class="hnd-whatsapp" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M21 11.7a9 9 0 0 1-13.2 8L3 21l1.3-4.7A9 9 0 1 1 21 11.7Z"></path>
                                <path class="hnd-solid" d="M8.5 8.2c.4-.8.8-.8 1.1-.8h.5c.2 0 .4.1.5.4l.8 1.8c.1.2.1.4-.1.6l-.6.7c-.2.2-.1.4 0 .6.6 1.1 1.5 1.9 2.6 2.5.2.1.4.1.5-.1l.8-1c.2-.2.4-.2.6-.1l1.7.8c.3.1.4.3.4.5 0 .5-.3 1.2-.8 1.6-.5.4-1.1.6-1.8.5-1.3-.2-2.8-.9-4.3-2.3-1.2-1.1-2.1-2.5-2.4-3.6-.2-.8.1-1.7.5-2.1Z"></path>
                            </svg>
                        </a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($articleUrl) }}"
                           target="_blank" rel="noopener noreferrer" aria-label="{{ __('news.facebook') }}" title="Facebook">
                            <svg class="hnd-solid" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M22 12A10 10 0 1 0 10.44 21.88v-7H7.9V12h2.54V9.8c0-2.51 1.49-3.9 3.77-3.9 1.1 0 2.24.2 2.24.2v2.46H15.2c-1.24 0-1.63.77-1.63 1.56V12h2.77l-.44 2.88h-2.33v7A10 10 0 0 0 22 12Z"></path>
                            </svg>
                        </a>
                        <a href="https://twitter.com/intent/tweet?text={{ rawurlencode($news->localized_title) }}&amp;url={{ rawurlencode($articleUrl) }}"
                           target="_blank" rel="noopener noreferrer" aria-label="{{ __('news.x') }}" title="X">
                            <svg class="hnd-solid" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill-rule="evenodd" d="M3 3h5.7l4.61 6.55L19 3h1.95l-6.76 7.77L21.4 21h-5.7l-4.94-7.02L4.65 21H2.7l7.18-8.24L3 3Zm2.8 1.5 10.68 15h2.16L7.96 4.5H5.8Z"></path>
                            </svg>
                        </a>
                        <button type="button" data-copy-article-url="{{ $articleUrl }}" data-copy-success="{{ __('news.copied') }}" data-copy-failure="{{ __('news.copy_failed') }}" data-copy-label="{{ __('news.copy') }}"
                                aria-label="{{ __('news.copy') }}" title="{{ __('news.copy_title') }}">
                            <svg class="hnd-copy" viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="8" y="8" width="12" height="12" rx="2"></rect>
                                <path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"></path>
                            </svg>
                            <svg class="hnd-check" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m5 12 4 4L19 6"></path>
                            </svg>
                        </button>
                    </div>
                    <span class="hnd-status" data-copy-status role="status" aria-live="polite" aria-atomic="true"></span>
                </div>
            </header>

            @if ($news->thumbnail)
                <figure class="hnd-cover">
                    <img src="{{ asset('storage/' . $news->thumbnail) }}"
                         alt="{{ $news->localized_alt }}" fetchpriority="high">
                </figure>
            @endif

            <div class="hnd-body" lang="{{ $news->content_locale }}">
                {!! \Illuminate\Support\Str::markdown($news->localized_content, [
                    'html_input' => 'strip',
                    'allow_unsafe_links' => false,
                ]) !!}
            </div>

            <nav class="hnd-end" aria-label="{{ __('news.end_nav') }}">
                <a href="{{ route('news.index') }}">{{ __('news.back') }}</a>
            </nav>
        </article>

        @if ($relatedNews->isNotEmpty())
            <aside class="hnd-related" aria-labelledby="hndRelatedTitle">
                <h2 id="hndRelatedTitle">{{ __('news.related') }}</h2>
                <div class="hnd-list">
                    @foreach ($relatedNews as $item)
                        <article>
                            <a class="hnd-story" href="{{ route('news.show', $item->slug) }}"
                               aria-labelledby="hndStory{{ $loop->iteration }}">
                                @if ($item->thumbnail)
                                    <img class="hnd-thumb" src="{{ asset('storage/' . $item->thumbnail) }}"
                                         alt="{{ $item->localized_alt }}" loading="lazy" decoding="async">
                                @endif
                                <div>
                                    @if ($item->category_label)
                                        <span class="hnd-topic">{{ $item->category_label }}</span>
                                    @endif
                                    <h3 id="hndStory{{ $loop->iteration }}"><span lang="{{ $item->content_locale }}">{{ $item->localized_title }}</span></h3>
                                    @if ($item->published_at)
                                        <time datetime="{{ $item->published_at->toIso8601String() }}">
                                            {{ $item->published_at->copy()->setTimezone('Asia/Jakarta')->locale(app()->getLocale())->translatedFormat('d M Y') }}
                                        </time>
                                    @endif
                                </div>
                            </a>
                        </article>
                    @endforeach
                </div>
            </aside>
        @endif
    </div>
</main>
@endsection
