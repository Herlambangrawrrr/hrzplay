<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'HRZPLAY — Gaming Store')</title>
    <meta name="description" content="@yield('description', 'HRZPLAY — Gaming & Digital Store. Power Up Your Play.')">
    <meta name="theme-color" content="#0B0E13">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@1,700&amp;family=Plus+Jakarta+Sans:wght@400..800&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/hrz-tokens.css') }}?v=3.7.3-rc1">
    @vite(['resources/css/storefront.css', 'resources/js/app.js'])
    <style>
/* HRZPLAY – topbar dan dialog. */
.ht, .ht-box, #htToast {
    --ht-accent: var(--ice-blue);
    --ht-line: var(--border-strong);
    --ht-mute: var(--steel-grey);
    --ht-bg: var(--surface);
    color-scheme: dark;
    color: var(--off-white);
    font: var(--weight-label) var(--type-body)/1.5 var(--font-sans);
    box-sizing: border-box;
}
:is(.ht,.ht-box) * { box-sizing: border-box; }
:is(.ht,.ht-box) :is(a,button,input,form,p,h2,fieldset,legend) {
    margin: 0; padding: 0; border: 0; background: none; font: inherit; color: inherit; text-decoration: none;
}
:is(.ht,.ht-box) :is(button,label) { cursor: pointer; }
:is(.ht,.ht-box) :focus-visible { outline: var(--focus-ring); outline-offset: 2px; }
:is(.ht,.ht-box) svg { width: 20px; height: 20px; flex: none; fill: none; stroke: currentColor; stroke-width: 1.85; stroke-linejoin: round; stroke-linecap: round; }
.ht [hidden], #htToast[hidden], .ht-box:not([open]) { display: none !important; }
.ht {
    position: sticky; top: 0; z-index: 1000; width: 100%; flex: none;
    background: rgba(var(--graphite-rgb), .97); border-bottom: 1px solid var(--ht-line);
}
.ht .ht-inner {
    width: var(--hrz-content); margin-inline: auto;
    min-height: 76px; display: flex; align-items: center; gap: clamp(12px,1.55vw,24px);
}
:is(.ht,.ht-box) .ht-icon {
    width: 42px; height: 42px; flex: none; display: grid;
    place-items: center; color: #c4d2df; border-radius: var(--radius-control);
}
.ht #storefrontDesktopSidebarToggle { margin-left: -10px; }
.ht #storefrontDesktopSidebarToggle svg { width: 23px; height: 23px; }
.ht .ht-logo { width: 78px; height: 46px; flex: none; display: grid; place-items: center; }
.ht .ht-logo img { width: 100%; height: 42px; object-fit: contain; }
.ht .ht-lookup { position: relative; min-width: 0; flex: 1; max-width: 500px; margin-inline: clamp(0px,1vw,18px) auto; }
.ht .ht-field { display: flex; align-items: center; height: var(--field-height); border: 1px solid var(--ht-line); background: var(--surface); border-radius: var(--radius-control); }
.ht .ht-field:focus-within { border-color: var(--ht-accent); outline: var(--focus-ring); outline-offset: 2px; }
.ht #htQuery { width: 100%; height: 42px; min-width: 0; font-weight: 500; outline: none; }
.ht input::placeholder, .ht-box input::placeholder { color: var(--ht-mute); opacity: 1; }
.ht .ht-field kbd { border: 1px solid #ffffff29; padding: 1px 7px; font: 13px/1.45 monospace; border-radius: 5px; margin: 0 12px; color: var(--ht-mute); }
.ht #htDismiss, .ht #htFind { display: none; }
.ht .ht-actions, .ht .ht-action, .ht .ht-account { display: flex; align-items: center; }
.ht .ht-actions { flex: none; gap: clamp(6px,1vw,16px); }
.ht .ht-action, .ht .ht-account { min-height: var(--control-min); justify-content: center; white-space: nowrap; gap: 9px; border-radius: var(--radius-control); font-weight: 700; font-size: 14px; padding: 0 10px; }
.ht #htLocale { border: 1px solid var(--ht-line); font-size: 13px; padding: 0 12px; }
:is(.ht,.ht-box) .ht-flag { display: block; width: 22px; height: 15px; border-radius: 3px; background: linear-gradient(#ed3647 50%,white 50%); box-shadow: 0 0 0 1px #ffffff21; }
.ht .ht-account, .ht-box .ht-primary { color: var(--text-on-accent); background: var(--ht-accent); font-weight: 800; padding-inline: 18px; }
.ht #htResults {
    position: absolute; top: calc(100% + 10px); left: 0; right: 0; padding: 10px;
    background: var(--ht-bg); border: 1px solid var(--ht-line); border-radius: var(--radius-md);
    box-shadow: var(--shadow-card); max-height: min(420px,60dvh); overflow-y: auto; overscroll-behavior: contain;
}
.ht #htHint { padding: 7px 10px; color: var(--ht-mute); font-size: 13px; }
.ht #htChoices a { display: flex; align-items: center; gap: 12px; min-height: 54px; padding: 7px 10px; border-radius: 9px; }
.ht #htChoices img { width: 38px; height: 38px; border-radius: 9px; object-fit: cover; object-position: 50% 35%; }
.ht #htChoices small { font-size: 11px; margin-left: auto; font-weight: 500; color: var(--ht-mute); }
.ht #htChoices [data-ready="1"] small { color: #91debf; }
.ht .ht-all { display: block; width: 100%; margin-top: 5px; min-height: var(--field-height); color: var(--ht-accent); border-top: 1px solid var(--ht-line); font-weight: 700; }
.ht-box {
    position: fixed; inset: 0; margin: auto; background: var(--ht-bg); width: min(420px, 100% - 28px);
    max-width: none; max-height: 90dvh; padding: var(--dialog-pad); border: 1px solid var(--ht-line);
    border-radius: var(--radius-md); overflow-y: auto; overscroll-behavior: contain; box-shadow: var(--shadow-card); overflow-wrap: anywhere;
}
.ht-box::backdrop { background: var(--dialog-backdrop, #05090ec2); }
body:has(.ht-box[open]) { overflow: hidden; }
.ht-box .ht-heading { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin: -6px -8px 18px 0; }
.ht-box h2 { font: var(--weight-heading) 1.25rem/1.3 var(--font-sans); letter-spacing: -.04em; }
.ht-box .ht-label { display: block; color: #bdcbd8; font-size: 13px; margin: 0 0 8px; }
.ht-box .ht-region, .ht-box fieldset label { display: flex; gap: 12px; align-items: center; min-height: 48px; }
.ht-box .ht-region { padding: 0 0 16px; margin-bottom: 20px; border-bottom: 1px solid var(--ht-line); }
.ht-box .ht-region b { margin-left: auto; color: var(--ht-mute); font-size: 13px; }
.ht-box fieldset { display: grid; gap: 8px; min-width: 0; }
.ht-box fieldset label, .ht-box #htCode { padding: 0 14px; border: 1px solid var(--ht-line); border-radius: var(--radius-control); }
.ht-box fieldset label:has(:checked) { background: var(--accent-subtle); border-color: var(--ht-accent); }
.ht-box input[type=radio] { width: 17px; height: 17px; appearance: auto; accent-color: var(--ht-accent); }
.ht-box #htCode { width: 100%; min-height: var(--field-height); font-size: var(--type-control); border-color: var(--border-control); }
.ht-box .ht-note { font-size: 13px; color: var(--ht-mute); margin: 12px 0 20px; font-weight: 500; }
.ht-box .ht-primary { width: 100%; min-height: var(--field-height); border-radius: var(--radius-control); }
#htToast { position: fixed; top: 90px; left: 50%; transform: translateX(-50%); z-index: 1240; width: max-content; max-width: 90%; color: #081720; background: #dffaff; overflow-wrap: anywhere; border-radius: var(--radius-control); padding: 12px 18px; box-shadow: 0 6px 24px #0004; }
@media (hover:hover) {
    .ht .ht-account:hover,.ht-box .ht-primary:hover { background: var(--ice-blue-hover); }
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
            !$htUser => [route('login'), __('shared.sign_in')],
            $htUser->role === 'admin' => [route('admin.dashboard'), __('shared.admin_panel')],
            default => [route('account.index'), __('shared.my_account')],
        };
    @endphp
    @include('partials.storefront-sidebar')

    <div class="storefront-main">
        <header class="ht" id="hrzBar">
            <div class="ht-inner">
                <button type="button" class="ht-icon" data-hm-toggle id="storefrontDesktopSidebarToggle" aria-controls="hrzMenu" aria-label="{{ __('shared.open_menu') }}" aria-expanded="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5.5h18M3 12h18M3 18.5h12"/></svg>
                </button>
                <a href="{{ route('home') }}" class="ht-logo" aria-label="{{ __('shared.hrzplay_home_2') }}">
                    <img src="{{ asset('assets/images/HRZPLAY LOGO.webp') }}" alt="HRZPLAY" width="82" height="42">
                </a>

                <div class="ht-lookup">
                    <button type="button" class="ht-icon" id="htFind" aria-label="{{ __('shared.search_games') }}" aria-expanded="false" aria-controls="htForm">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="7"/><path d="m16 16 5 5"/></svg>
                    </button>
                    <form id="htForm" action="{{ route('games.index') }}" method="get" role="search">
                        <div class="ht-field">
                            <button class="ht-icon" type="submit" aria-label="{{ __('shared.search_catalog') }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="7"/><path d="m16 16 5 5"/></svg>
                            </button>
                            <input id="htQuery" type="search" name="search" maxlength="90" autocomplete="off" placeholder="{{ __('shared.search_games_or_items_2') }}" aria-label="{{ __('shared.search_games_or_items') }}" enterkeyhint="search" aria-controls="htResults">
                            <kbd aria-hidden="true">/</kbd>
                            <button type="button" class="ht-icon" id="htDismiss" aria-label="{{ __('shared.close_search') }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                            </button>
                        </div>
                        <div id="htResults" hidden>
                            <p id="htHint" role="status">{{ __('shared.featured_games') }}</p>
                            <div id="htChoices"></div>
                            <button type="submit" class="ht-all">{{ __('shared.view_full_catalog') }}</button>
                        </div>
                    </form>
                </div>

                <div class="ht-actions">
                    <button type="button" class="ht-action" id="htTrack" aria-haspopup="dialog" aria-controls="htOrder" aria-label="{{ __('storefront.track_order') }}" title="{{ __('storefront.track_order') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18l-3.5-2-3.5 2-3.5-2L5 21zM9 8h6m-6 4h4"/></svg>
                        <span>{{ __('storefront.track_order') }}</span>
                    </button>
                    <button type="button" class="ht-action" id="htLocale" aria-controls="htSettings" aria-haspopup="dialog" aria-label="{{ __('storefront.region_language') }}" title="{{ __('storefront.region_language') }}">
                        <i class="ht-flag" aria-hidden="true"></i>
                        <span id="htLang">{{ strtoupper(app()->getLocale()) }}</span>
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
                    <h2 id="htTitle">{{ __('storefront.region_language') }}</h2>
                    <button type="button" class="ht-icon" data-dismiss aria-label="{{ __('shared.close') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                    </button>
                </div>
                <p class="ht-label">{{ __('storefront.store_region') }}</p>
                <div class="ht-region"><i class="ht-flag" aria-hidden="true"></i>Indonesia <b>IDR</b></div>
                <fieldset>
                    <legend class="ht-label">{{ __('storefront.display_language') }}</legend>
                    <label><input type="radio" name="locale" value="id" @checked(app()->isLocale('id'))><span lang="id">Bahasa Indonesia</span></label>
                    <label><input type="radio" name="locale" value="en" @checked(app()->isLocale('en'))><span lang="en">English</span></label>
                </fieldset>
                <p class="ht-note">{{ __('storefront.currency_note') }}</p>
                <button class="ht-primary" type="submit">{{ __('storefront.save_preferences') }}</button>
            </form>
        </dialog>
        <dialog class="ht-box" id="htOrder" aria-labelledby="htOrderTitle">
            <form id="htCheck" data-url="{{ url('/orders') }}" autocomplete="off">
                <div class="ht-heading">
                    <h2 id="htOrderTitle">{{ __('storefront.track_order') }}</h2>
                    <button type="button" class="ht-icon" data-dismiss aria-label="{{ __('shared.close') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                    </button>
                </div>
                <label for="htCode" class="ht-label">{{ __('shared.order_code') }}</label>
                <input id="htCode" required maxlength="64" placeholder="{{ __('shared.enter_your_hrzplay_code') }}" spellcheck="false" autocapitalize="off" aria-describedby="htInfo" autofocus>
                <p id="htInfo" class="ht-note">{{ __('shared.find_your_code_on_the_order_details_page') }}</p>
                <button class="ht-primary" type="submit">{{ __('shared.view_order') }}</button>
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
        } } catch {}
    }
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
        get('htHint').textContent = !found.length ? @json(__('shared.try_another_title_or_open_the_catalog')) :
            words.length ? @json(__('shared.search_results')) : @json(__('shared.featured_games'));
        for (const row of found) {
            const a = document.createElement('a');
            const img = row.querySelector('img');
            if (img) a.append(img.cloneNode(false));
            const status = document.createElement('small');
            a.dataset.ready = row.dataset.ready;
            status.textContent = row.dataset.ready === '1' ? @json(__('shared.available')) : @json(__('shared.unavailable'));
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
        // Server-rendered labels cannot switch without a persisted preference.
        event.currentTarget.elements.locale.value = language;
        preferences.close();
        let note = selected === language ? @json(__('shared.language_preference_saved')) : @json(__('shared.language_storage_unavailable'));
        try { localStorage.setItem(prefKey,language); }
        catch { /* Cookie is the authoritative preference. */ }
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
            code.setCustomValidity(@json(__('shared.check_your_order_code')));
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
