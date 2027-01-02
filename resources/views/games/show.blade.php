@extends('layouts.storefront')

@section('title', $game->name . ' — ' . __('checkout_form.title'))
@section('description', (string) $game->description)

@section('content')
@php
    $idType = trim((string) ($game->id_type ?? 'User ID'));
    $idTypeLower = strtolower($idType);
    $idTypeParts = preg_split('/\s+dan\s+/i', $idType);
    $primaryLabel = trim($idTypeParts[0] ?? 'User ID');
    $secondaryLabel = null;

    if (str_contains($idTypeLower, 'zone')) {
        $secondaryLabel = 'Zone ID';
    } elseif (str_contains($idTypeLower, 'server')) {
        $secondaryLabel = 'Server ID';
    }

    $hasSecondaryId = $secondaryLabel !== null;

    $gameIcons = [
        'mobile-legends' => 'mobile-legends.webp',
        'roblox' => 'roblox.webp',
        'free-fire' => 'free-fire.webp',
        'pubg-mobile' => 'pubg-mobile.webp',
        'genshin-impact' => 'genshin-impact.webp',
        'honor-of-kings' => 'honor-of-kings.webp',
        'valorant' => 'valorant.webp',
        'call-of-duty-mobile' => 'call-of-duty.webp',
    ];

    $ml = $game->slug === 'mobile-legends';
    $rb = $game->slug === 'roblox';
    $byName = $rb && config('hrz_order.roblox_username', true);
    if ($ml) {
        $primaryLabel = 'User ID';
        $secondaryLabel = 'Zone ID';
    } elseif ($byName) {
        $primaryLabel = 'Username Roblox';
        $secondaryLabel = null;
    }
    $products = $game->products;
    $active = strtolower((string) $game->status) === 'available' && $products->isNotEmpty();
    $opts = [];
    foreach ($products as $p) {
        $unit = trim((string) $p->unit);
        $title = trim((string) $p->name) ?: number_format((float) $p->amount, 0, ',', '.') . ' ' . $unit;
        $key = strtolower($title . ' ' . $unit);
        $category = match (true) {
            str_contains($key, 'pass') || str_contains($key, 'starlight') => 'Pass',
            preg_match('/first recharge|bonus pertama|first top|2x recharge|double diamond|pengisian pertama/i', $key) === 1 => __('checkout.bonus'),
            str_contains($key, 'gift card') || str_contains($key, 'voucher') => 'Voucher',
            str_contains($key, 'diamond') => 'Diamond',
            str_contains($key, 'robux') => 'Robux',
            default => $unit ?: __('checkout.others'),
        };
        $opts[] = [
            'id' => (string) $p->id, 'name' => $title, 'type' => $category,
            'amount' => (int) $p->amount, 'unit' => $unit, 'price' => (float) $p->price,
        ];
    }
    $pic = 'assets/images/checkout/';
    $icon = 'assets/icon/' . ($gameIcons[$game->slug] ?? '');
    $art = $ml ? $pic . 'mlbb.webp' : ($rb ? $pic . 'roblox.webp' : 'assets/images/games/' . $game->slug . '.webp');
    $gameIcon = is_file(public_path($icon)) ? asset($icon) : ($ml || $rb ? asset($pic . ($ml ? 'avatar' : 'block') . '.webp') : '');
    $odData = [
        'copy' => __('checkout'), 'ml' => $ml, 'rb' => $rb, 'byName' => $byName, 'primary' => $primaryLabel, 'secondary' => $secondaryLabel,
        'lookup' => $ml && \Illuminate\Support\Facades\Route::has('hrz.mlbb.lookup') ? route('hrz.mlbb.lookup', [], false) : null,
        'items' => $opts, 'previous' => (string) old('product_id', ''),
    ];
    $about = $ml ? __('checkout_form.mlabout')
        : ($rb ? __('checkout_form.rbabout') : $game->description);
@endphp


<style>
.od{--ink:var(--off-white);--mute:var(--steel-grey);--rule:var(--border-strong);--blue:var(--ice-blue);--base:var(--surface);box-sizing:border-box;min-width:0;width:100%;max-width:var(--hrz-width);margin:auto;padding:0 clamp(16px,3vw,36px) 64px;color:var(--ink);color-scheme:dark;font:var(--font-body);container:order / inline-size;font-variant-numeric:tabular-nums}
.od *{box-sizing:border-box;min-width:0}
.od [hidden],.od p:empty,.od dialog:not([open]){display:none!important}
.od :is(p,h1,h2,dl,dd,form){margin:0}
.od p,.od dt,.od #odCount,.od-crumb{font-size:13px;color:var(--mute)}
.od :is(button,input,select){font:inherit;color:inherit;background:none;border:none;padding:0}
.od :is(button,a,select){cursor:pointer;text-decoration:none}
.od :focus-visible{outline:var(--focus-ring);outline-offset:var(--focus-offset)}
.od-crumb,.od-head,.od h2,.od-status,.od-tabs,.od-filter,.od-fields,.od-total,.od dl div,.od-profile,.od-confirm,.od-key,.od-title{display:flex;align-items:center;gap:12px}
.od-crumb{padding:25px 0;flex-wrap:wrap}
.od-crumb a{color:inherit}
.od-crumb span,.od .od-link:hover{color:white}
.od-body{display:grid;grid-template-columns:minmax(285px,32%) minmax(0,1fr);grid-template-rows:auto 1fr;gap:var(--space-6) clamp(24px,4cqw,48px);align-items:start}
.od #odForm{display:contents}
.od-left{grid-area:1/2/3/3}
.od-art{width:100%;height:auto;aspect-ratio:2.18;object-fit:cover;object-position:60% 35%;border-radius:var(--radius-md);display:block}
.od-title{margin:18px 0 10px}
.od-title img,.od-profile img{border-radius:10px;object-fit:cover}
.od h1,.od h2{font:var(--weight-heading) 1.25rem/1.3 var(--font-sans);letter-spacing:-.035em}
.od h1{font-size:26px}
.od-banner p{line-height:1.65}
.od-head,.od-total,.od dl div{justify-content:space-between}
.od-head{margin-bottom:18px;flex-wrap:wrap}
.od h2 b{font-size:13px;color:var(--blue);letter-spacing:.04em;border-right:1px solid #435364;padding-right:12px}
.od-left section+section{margin-top:26px;padding-top:25px;border-top:1px solid var(--rule)}
.od .od-link,.od-crumb a:hover{color:var(--blue);font-size:13px;font-weight:700}
.od-fields{gap:16px}
.od label{display:grid;gap:7px;font-size:13px;font-weight:700;flex:1}
.od-fields label:first-child{flex:1.8}
.od :is(input,select){display:block;width:100%;background:var(--base);border:1px solid var(--border-control);border-radius:var(--radius-control);min-height:var(--field-height);padding:10px 14px;font-size:var(--type-control);font-weight:500}
.od input::placeholder{color:var(--mute)}
.od input:focus{border-color:var(--blue)}
.od-status,.od label+p,.od #odEmpty,.od #odNeeded,.od #odTerms{margin-top:10px}
.od-status{flex-wrap:wrap;gap:6px 12px;overflow-wrap:anywhere}
.od-status p[data-kind=ok],.od-key b,.od-profile b{color:var(--blue)}
.od-status p[data-kind=error],.od-error p{color:var(--danger)}
.od-tabs{gap:22px;overflow:auto;margin-bottom:14px}
.od-tabs button:focus-visible{outline-offset:-3px}
.od-tabs button{min-height:var(--control-min);white-space:nowrap;padding:3px 0 6px;color:var(--mute);font-weight:700;border-bottom:2px solid transparent}
.od-tabs button[aria-pressed=true]{border-color:var(--blue);color:var(--ink)}
.od-filter{margin-bottom:14px}
.od-filter :is(input,select){font-size:13px;padding:9px 10px}
.od-filter select{width:auto;flex:none;max-width:48%}
.od #odTerms,.od-key em,.od-profile em{color:var(--warning);font-style:normal}
.od #odTerms{margin-bottom:12px}
.od #odPacks{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.od .od-pack{display:grid;grid-template-columns:26px minmax(0,1fr);column-gap:9px;align-items:center;padding:14px 12px;background:var(--base);border:1px solid var(--rule);border-radius:var(--radius-control);text-align:left;overflow-wrap:anywhere;font-weight:700;position:relative}
.od-pack svg{grid-column:1;grid-row:1/3;width:100%;height:32px}
.od-pack :is(span,small){grid-column:2}
.od-pack small{color:#b4c3ce;font-size:13px;font-weight:500}
.od .od-pack:enabled:hover{border-color:var(--border-control)}
.od .od-pack[aria-pressed=true]{background:var(--accent-subtle);border-color:var(--blue)}
.od-pack[aria-pressed=true] small{color:var(--blue)}
.od-pack[aria-pressed=true] i{position:absolute;right:6px;top:6px;border-radius:100%;background:var(--blue);width:6px;height:6px}
.od #odPick{position:absolute;width:1px;height:1px;clip-path:inset(50%);overflow:hidden}
.od-summary{grid-column:1;grid-row:2;position:sticky;top:96px;padding:var(--dialog-pad);border:1px solid var(--rule);background:var(--base);border-radius:var(--radius-md);overflow-wrap:anywhere}
.od #odFeedback{margin-top:12px;color:var(--danger);font-size:var(--type-small)}
.od #odReload,.od #odRetry,.od #odGuideBtn{min-height:var(--control-min)}
.od #odSubmit[aria-busy=true]{color:var(--ink)}
.od [aria-invalid=true]{border-color:var(--danger)}
.od-summary h2{font-size:17px}
.od dl{margin:17px 0;padding:16px 0;border-block:1px solid var(--rule);display:grid;gap:10px}
.od dd{text-align:right;font-size:13px;font-weight:700}
.od dt{flex:none}
.od #odChosen{color:var(--blue)}
.od-total strong{font-size:clamp(18px,2cqw,23px);letter-spacing:-.035em}
.od .od-primary,.od #odChange{width:100%;font-weight:var(--weight-action);min-height:var(--field-height);padding:12px 10px;border-radius:var(--radius-control);margin-top:15px;background:var(--blue);color:var(--text-on-accent)}
.od .od-primary:enabled:hover{background:var(--ice-blue-hover)}
.od .od-primary:disabled{background:#30414e;color:#b1c3ce;cursor:not-allowed}
.od #odNeeded,.od .od-small{text-align:center;font-size:var(--type-small)}
.od .od-small{margin-top:9px}
.od dialog{width:min(450px,92vw);background:var(--base);color:var(--ink);border:1px solid var(--rule);margin:auto;padding:var(--dialog-pad);max-height:90dvh;border-radius:var(--radius-md);overflow:auto;overflow-wrap:anywhere;overscroll-behavior:contain;box-shadow:var(--shadow-card)}
html:has(.od dialog[open]){overflow:hidden}
@media(prefers-reduced-motion:no-preference){.od dialog[open]{animation:odDialogEnter 220ms ease-out}@keyframes odDialogEnter{from{opacity:0;transform:scale(.98)}to{opacity:1;transform:none}}}
.od dialog::backdrop{background:var(--dialog-backdrop, #05090ec2)}
.od dialog .od-head button{font-size:24px;color:var(--mute);flex:none;width:var(--control-min);min-height:var(--control-min)}
.od #odVerify h2{font-size:18px}
.od-identity{display:flex;align-items:center;gap:14px;padding:18px 0;border-block:1px solid var(--rule);margin-bottom:16px}
.od-identity img{width:54px;height:54px;border-radius:var(--radius-md);object-fit:cover}
.od #odFound{font-size:24px;line-height:1.3;display:block;overflow-wrap:anywhere;letter-spacing:-.025em}
.od #odFoundId{margin-top:4px}
.od #odChange{background:var(--surface-light);color:var(--ink);flex:2}
.od-confirm .od-primary{flex:3}
.od-example,.od-error{background:#0d141d;padding:16px;border-radius:8px;margin-bottom:14px}
.od-profile img{width:50px;height:50px}
.od-key{margin:12px 0;flex-wrap:wrap}
.od ol{padding-left:20px;list-style:decimal outside}
.od li{padding:4px}
.od li::marker{color:var(--blue)}
@container order (max-width:980px){.od #odPacks{grid-template-columns:repeat(2,minmax(0,1fr))}}
.storefront-main:has(#hrzOrder),.storefront-content:has(#hrzOrder){min-width:0;max-width:100%;box-sizing:border-box}
@media(max-width:960px){.od{padding-bottom:calc(100px + env(safe-area-inset-bottom))}}
@container order (max-width:780px){
.od-body{display:block}
.od-banner{margin-bottom:26px;padding-bottom:18px;border-bottom:1px solid var(--rule)}
.od-art{height:clamp(105px,29vw,180px)}
.od-title{margin:12px 0 7px}
.od-title img{width:40px;height:40px}
.od h1{font-size:23px}
.od h2{font-size:18px;gap:8px}
.od-summary{position:static;margin-top:24px}
.od-crumb{padding:16px 0;gap:8px;font-size:12px}
.od .od-fields{gap:10px}
.od .od-filter :is(input,select){font-size:var(--type-control);padding:10px}
.od input::placeholder{font-size:var(--type-small)}
.od .od-filter select{font-size:var(--type-small)}
.od .od-pack{grid-template-columns:22px 1fr;column-gap:8px;font-size:13px;padding:12px 8px}
.od .od-pack small{font-size:12px}
}
@container order (max-width:340px){.od-fields{gap:8px}.od .od-pack{grid-template-columns:1fr}.od-pack svg{display:none}.od-pack :is(span,small){grid-column:1}}
.od .od-notice{font-size:12px;margin-top:9px}.od .od-notice+.od-status{margin-top:3px}
</style>
<main class="od" id="hrzOrder" lang="{{ app()->getLocale() }}">
    <nav class="od-crumb" aria-label="{{ __('checkout_form.location') }}"><a href="{{ route('home') }}">{{ __('checkout_form.home') }}</a> / <a href="{{ route('games.index') }}">{{ __('checkout_form.catalogue') }}</a> / <span>{{ $game->name }}</span></nav>
    @if ($errors->any())
        <div class="od-error" role="alert">
            @foreach ($errors->all() as $issue)
                <p>{{ $issue }}</p>
            @endforeach
        </div>
    @endif
    <div class="od-body">
    <section class="od-banner">
        @if (is_file(public_path($art)))
            <img class="od-art" src="{{ asset($art) }}" alt="" fetchpriority="high">
        @endif
        <div class="od-title">
            @if ($gameIcon)
                <img src="{{ $gameIcon }}" alt="" width="48" height="48">
            @endif
            <h1>{{ $game->name }}</h1>
        </div>
        <p>{{ $about }}</p>
    </section>
    @if ($active)
        <form method="POST" action="{{ route('orders.store', ['game' => $game->slug]) }}" id="odForm">
            @csrf
            <input type="hidden" name="checkout_intent" value="{{ app(\App\Services\RegularCheckout::class)->issue(request(), $game) }}">
            <input type="hidden" name="expected_price" id="odPrice">
            <input type="hidden" id="odProduct" name="product_id">
            @if ($ml)
                <input type="hidden" name="mlbb_proof" id="odProof">
            @endif
            <div class="od-left">
                <section class="od-panel">
                    <div class="od-head">
                        <h2><b>01</b>{{ __('checkout_form.player') }}</h2>
                        <button class="od-link" type="button" id="odGuideBtn">{{ __('checkout_form.guide') }}</button>
                    </div>
                    @if($ml) @include('games.partials.saved-account-picker') @endif
                    <div class="od-fields">
                        <label>{{ $primaryLabel }}
                            <input id="odUser" aria-describedby="odState" name="user_id" value="{{ old('user_id') }}" autocomplete="off" maxlength="100" placeholder="{{ $primaryLabel }}" required>
                        </label>
                        @if ($secondaryLabel)
                            <label>{{ $secondaryLabel }}
                                <input id="odZone" aria-describedby="odState" name="zone_id" value="{{ old('zone_id') }}" autocomplete="off" maxlength="100" placeholder="{{ $secondaryLabel }}" required>
                            </label>
                        @endif
                    </div>
                    @if ($ml)
                        <p class="od-notice">{{ __('checkout_form.ggapi') }}</p>
                    @endif
                    <div class="od-status">
                        <p id="odState" role="status"></p>
                        <button type="button" id="odRetry" class="od-link" hidden>{{ __('checkout.check_again') }}</button>
                    </div>

                </section>

                <section class="od-panel">
                    <div class="od-head"><h2><b>02</b>{{ __('checkout_form.packages') }}</h2><span id="odCount"></span></div>
                    <div class="od-tabs" id="odTabs" role="group" aria-label="{{ __('checkout_form.categories') }}"></div>
                    <div class="od-filter">
                        <input id="odSearch" type="search" placeholder="{{ __('checkout_form.search') }}" aria-label="{{ __('checkout_form.search_label') }}">
                        <select id="odSort" aria-label="{{ __('checkout_form.sort') }}">
                            <option value="low">{{ __('checkout_form.cheapest') }}</option><option value="high">{{ __('checkout_form.dearest') }}</option>
                        </select>
                    </div>
                    <p id="odTerms" hidden>{{ __('checkout_form.bonus_terms') }}</p>
                    <div id="odPacks" aria-label="{{ __('checkout_form.available') }}" role="group"></div>
                    <p id="odEmpty" hidden>{{ __('checkout_form.empty') }}</p>
                    <p id="odPick" role="status"></p>
                    <noscript>{{ __('checkout_form.noscript') }}</noscript>
                </section>

                <section class="od-panel">
                    <div class="od-head"><h2><b>03</b>{{ __('checkout_form.contact') }}</h2></div>
                    <label>{{ __('checkout_form.email') }}
                        <input type="email" id="odEmail" name="customer_email" autocomplete="email" maxlength="255" value="{{ old('customer_email', auth()->user()?->email ?? '') }}" placeholder="{{ __('checkout_form.mail_placeholder') }}" required>
                    </label>
                    <p>{{ __('checkout_form.email_hint') }}</p>
                </section>
            </div>

            <aside class="od-panel od-summary" aria-label="{{ __('checkout.summary') }}">
                <h2>{{ __('checkout.summary') }}</h2>
                <dl>
                    <div><dt>{{ __('checkout_form.pack') }}</dt><dd id="odChosen">{{ __('checkout_form.none') }}</dd></div>
                    @if ($ml)
                        <div><dt>Nickname</dt><dd id="odNick">—</dd></div>
                    @endif
                    <div><dt>{{ $primaryLabel }}</dt><dd id="odDest">—</dd></div>
                    @if ($secondaryLabel)
                        <div><dt>{{ $secondaryLabel }}</dt><dd id="odServer">—</dd></div>
                    @endif
                    <div><dt>Email</dt><dd id="odContact">—</dd></div>
                </dl>
                <div class="od-total"><span>{{ __('checkout_form.total') }}</span><strong id="odTotal" aria-live="polite">Rp0</strong></div>
                <button type="submit" class="od-primary" id="odSubmit" aria-describedby="odNeeded odFeedback" disabled>{{ __('checkout.create') }}</button>
                <p id="odNeeded" role="status"></p>
                <p id="odFeedback" role="alert" tabindex="-1"></p>
                <button type="button" id="odReload" class="od-link" hidden>{{ __('checkout.refresh') }}</button>
                <p class="od-small">{{ __('checkout_form.no_charge') }}</p>
            </aside>
        </form>

        <dialog id="odGuide" aria-labelledby="odGuideTitle">
            <div class="od-head"><h2 id="odGuideTitle" tabindex="-1" autofocus>{{ __('checkout_form.guide_title') }}</h2><button type="button" data-close aria-label="{{ __('checkout_form.close') }}">×</button></div>
            @if ($ml)
                <div class="od-example">
                    <div class="od-profile">
                        <img src="{{ asset('assets/images/checkout/avatar.webp') }}" alt="">
                        <div><strong>HeroContoh</strong><div>ID: <b>12345678</b> <em>(1234)</em></div></div>
                    </div>
                    <div class="od-key"><b>User ID · 12345678</b><em>Zone ID · 1234</em></div>
                    <p>{{ __('checkout_form.example') }}</p>
                </div>
                <ol>
                    <li>{{ __('checkout_form.ml_one') }}</li>
                    <li>{{ __('checkout_form.ml_two') }}</li>
                    <li>{{ __('checkout_form.ml_three') }}</li>
                    <li>{{ __('checkout_form.ml_four') }}</li>
                    <li>{{ __('checkout_form.ml_five') }}</li>
                </ol>
            @elseif ($byName)
                <div class="od-example">
                    <div class="od-profile"><img src="{{ asset('assets/images/checkout/block.webp') }}" alt=""><div><strong>{{ __('checkout_form.display') }}</strong><div><b>&#64;PemainContoh</b></div></div></div>
                    <p>{{ __('checkout_form.sample') }}</p>
                </div>
                <ol><li>{{ __('checkout_form.rb_one') }}</li><li>{{ __('checkout_form.rb_two') }}</li><li>{{ __('checkout_form.rb_three') }}</li></ol>
            @else
                <p>{{ __('checkout_form.general', ['field' => $primaryLabel]) }}</p>
            @endif
            <button type="button" data-close class="od-primary">{{ __('checkout_form.ok') }}</button>
        </dialog>
        @if ($ml)
            <dialog id="odVerify" aria-labelledby="odVerifyTitle" aria-describedby="odFound odFoundId">
                <div class="od-head"><h2 id="odVerifyTitle" tabindex="-1" autofocus>{{ __('checkout_form.is_right') }}</h2><button type="button" data-close aria-label="{{ __('checkout_form.close') }}">×</button></div>
                <div class="od-identity">
            @if ($gameIcon)
                <img src="{{ $gameIcon }}" alt="" width="48" height="48">
            @endif
                    <div><strong id="odFound" dir="auto"></strong><p id="odFoundId"></p></div>
                </div>
                <p>{{ __('checkout_form.match') }}</p>
                <div class="od-confirm">
                    <button type="button" id="odChange">{{ __('checkout_form.edit') }}</button>
                    <button type="button" class="od-primary" id="odYes">{{ __('checkout_form.yes') }}</button>
                </div>
            </dialog>
        @endif
    @else
        <section class="od-panel od-off"><h2>{{ __('checkout_form.sold_out') }}</h2><p>{{ __('checkout_form.browse') }}</p><a class="od-link" href="{{ route('games.index') }}">{{ __('checkout_form.open') }}</a></section>
    @endif
    </div>
</main>
@if ($active)
<script>
(()=>{
const cfg = {{ \Illuminate\Support\Js::from($odData) }};
const t = cfg.copy;
const root = document.getElementById('hrzOrder');
const el = name => root.querySelector('#od'+name);
const form = el('Form'), user = el('User'), zone = el('Zone'), email = el('Email');
const guide = el('Guide'), verify = el('Verify'), retry = el('Retry');
const uid = () => user.value.trim().replace(cfg.byName ? /^@/ : /^$/, '');
const zid = () => zone?.value.trim() || '';
const pair = () => uid()+'|'+zid();
const picker = form.querySelector('[data-hrz-saved]');
const savedChoice = picker?.querySelector('select');
const notifySaved = proof => picker?.dispatchEvent(new CustomEvent('hrz:verified', {detail:{proof}}));
const rupiah = n => 'Rp'+Number(n).toLocaleString('id-ID');
let selected = cfg.items.find(p => p.id === cfg.previous), category = t.all;
let pending, timer, expiry, request, serial = 0, sending = false, frozen = null;
const valid = () => pending && pending.key === pair() && Date.now()<pending.until;
function sync(){
    el('Dest').textContent = uid() || '—';
    if(zone) el('Server').textContent = zid() || '—';
    el('Contact').textContent = email.value.trim() || '—';
    el('Product').value = selected?.id || '';
    el('Price').value = selected?.price ?? '';
    el('Chosen').textContent = selected?.name || t.not_selected;
    el('Total').textContent = rupiah(selected?.price || 0);
    const missing = !uid() || (zone && !zid()) ? t.complete
        : cfg.ml && (!valid() || !pending.confirmed || el('Proof').value!==pending.proof) ? t.confirm_ml
        : cfg.byName && !/^[A-Za-z0-9_]{3,20}$/.test(uid()) ? t.check_username
        : !selected ? t.choose_product : !email.validity.valid || !email.value.trim() ? t.email_needed : '';
    el('Needed').textContent = sending ? t.sending : frozen ? '' : missing;
    el('Submit').disabled = sending || (frozen ? !el('Reload').hidden : !!missing);
    el('Submit').textContent = sending ? t.sending : frozen && el('Reload').hidden ? t.retry : t.create;
    return !missing && !sending;
}
function button(label){
    const b = document.createElement('button');
    b.type='button'; b.textContent=label;
    return b;
}
function mark(){
    for(const b of el('Packs').children) b.setAttribute('aria-pressed',String(b.dataset.id===selected?.id));
    el('Pick').textContent = selected ? selected.name+' '+t.selected+' · '+rupiah(selected.price) : '';
    sync();
}
function render(){
    const term = el('Search').value.trim().toLowerCase();
    const rows = cfg.items.filter(p => (category===t.all||category===p.type) &&
        (p.name+' '+p.amount+' '+p.unit).toLowerCase().includes(term))
        .sort((a,b)=>(a.price-b.price)*(el('Sort').value==='high'?-1:1));
    el('Count').textContent=rows.length+' '+t.packs;
    el('Empty').hidden=rows.length>0;
    el('Terms').hidden=!rows.some(p=>p.type===t.bonus);
    // Keep an intentional selection visible in the summary while browsing other categories.
    el('Packs').replaceChildren();
    for(const p of rows){
        const b=button('');
        b.className='od-pack'; b.dataset.id=p.id;
        const title=document.createElement('span'), cost=document.createElement('small');
        title.textContent=p.name; cost.textContent=rupiah(p.price);
        const art = cfg.rb
            ? '<path fill="#e2ebf7" fill-rule="evenodd" d="M5 0L24 5 19 24 0 19ZM10 9L9 14 14 15 15 10Z"/>'
            : p.type==='Pass' ? '<path fill="#ffcf79" d="M1 5H23V10Q19 12 23 14V19H1V14Q5 12 1 10Z"/><path stroke="#774709" stroke-dasharray="2" d="M16 5V19"/>'
            : '<path fill="#45c5ed" d="M0 9L6 3H18L24 9 12 22Z"/><path fill="#a6f7ff" d="M0 9L6 3H18L24 9Z"/><path fill="#168bbd" d="M7 9L12 3 17 9 12 22Z"/><path fill="#fff" d="M7 9L12 3 17 9Z"/>';
        b.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true">'+art+'</svg>';
        b.prepend(title); b.append(cost,document.createElement('i'));
        b.onclick=()=>{selected=p; mark()};
        el('Packs').append(b);
    }
    mark();
}
for(const t of new Set([cfg.copy.all,...cfg.items.map(p=>p.type)])){
    const b=button(t);
    b.setAttribute('aria-pressed',String(category===t));
    b.onclick=()=>{
        category=t;
        for(const tab of el('Tabs').children) tab.setAttribute('aria-pressed',String(tab===b));
        render();
    };
    el('Tabs').append(b);
}
el('Search').parentElement.hidden=cfg.items.length<5;
el('Tabs').hidden=el('Tabs').children.length<3;
el('Search').oninput=el('Sort').onchange=render;
el('Search').onkeydown=e=>{if(e.key==='Enter') e.preventDefault()};
email.oninput=sync;
el('GuideBtn').onclick=()=>guide.showModal();
root.querySelectorAll('[data-close]').forEach(b=>b.onclick=()=>b.closest('dialog').close());
function status(msg,kind='',again=false){
    el('State').textContent=msg;
    el('State').dataset.kind=kind;
    retry.hidden=!again;
}
function invalidate(){
    serial++; request?.abort(); clearTimeout(timer); clearTimeout(expiry);
    pending=null;
    notifySaved('');
    if(cfg.ml){
        el('Proof').value='';
        el('Nick').textContent=t.not_confirmed;
        if(verify.open) verify.close();
    }
    sync();
}
function reveal(){
    if(!valid() || pending.confirmed || guide.open || verify.open || !root.isConnected) return;
    el('Found').textContent=pending.nickname;
    el('FoundId').textContent='User ID '+uid()+' · Zone ID '+zid();
    verify.showModal();
}
async function lookup(){
    if(!cfg.lookup) return status(t.lookup_off,'error');
    const ticket=serial, key=pair(), controller=new AbortController();
    request=controller;
    const timeout=setTimeout(()=>controller.abort(),15000);
    status(t.checking);
    try{
        const res=await fetch(cfg.lookup,{
            method:'POST',signal:controller.signal,credentials:'same-origin',
            headers:{'X-CSRF-TOKEN':form.elements._token.value,'Accept':'application/json','Content-Type':'application/json'},
            body:JSON.stringify({user_id:uid(),zone_id:zid()})
        });
        const data=await res.json().catch(()=>({}));
        if(ticket!==serial || key!==pair() || !root.isConnected) return;
        if(!res.ok || !data?.nickname || !data.proof || !(data.ttl>0)){
            const reason=res.status===429?t.throttled.replace(':seconds',res.headers.get('Retry-After') || '60'):
                res.status===419 || res.status===401?t.expired:
                data?.error==='not_found'?t.not_found:t.lookup_error;
            return status(reason,'error',true);
        }
        pending={key,nickname:data.nickname,proof:data.proof,until:Date.now()+data.ttl*1000};
        expiry=setTimeout(()=>{if(frozen) return; invalidate();retry.textContent=t.check_again;status(t.stale,'error',true)},data.ttl*1000);
        retry.textContent=t.show_player;
        status(t.found,'',true);
        reveal();
    }catch{
        if(ticket===serial) status(t.lookup_error,'error',true);
    }finally{clearTimeout(timeout)}
}
function change(){
    invalidate();
    if(!cfg.ml) return status(cfg.byName?t.rb_name:t.manual);
    retry.textContent=t.check_again;
    if(!uid() || !zid()) return status(t.paste);
    if(!/^\d{5,15}$/.test(uid()) || !/^\d{3,6}$/.test(zid()))
        return status(t.digits,'error');
    status(t.waiting);
    timer=setTimeout(lookup,750);
}
if(cfg.ml){
    user.inputMode=zone.inputMode='numeric';
    user.onpaste=e=>{
        const m=e.clipboardData?.getData('text')?.trim().match(/^(?:ID\s*:?\s*)?(\d{5,15})\s*\(\s*(\d{3,6})\s*\)$/i);
        if(m){e.preventDefault(); user.value=m[1];zone.value=m[2];change()}
    };
    guide.onclose=reveal;
    retry.onclick=()=>valid()?reveal():change();
    el('Change').onclick=()=>{invalidate();retry.textContent=t.check_again;status(t.change,'',true);user.select()};
    el('Yes').onclick=()=>{
        if(!valid()) return change();
        pending.confirmed=true;
        el('Proof').value=pending.proof;
        notifySaved(pending.proof);
        el('Nick').textContent=pending.nickname;
        status(t.confirmed+' · '+pending.nickname,'ok');
        verify.close();sync();
    };
}
if(cfg.ml){
    for(const field of [user,zone]) field.onkeydown=e=>{
        if(e.key==='Enter'){
            e.preventDefault();
            if(valid() && !pending.confirmed) return reveal();
            if(!valid()) change();
        }
    };
}
const manualChange = () => {
    if(savedChoice && savedChoice.value) {
        savedChoice.value='';
        picker.dispatchEvent(new Event('hrz:manual'));
    }
    change();
};
user.oninput=manualChange;
if(zone) zone.oninput=manualChange;
if(savedChoice){
    const selectSaved=()=>{const option=savedChoice.selectedOptions[0];user.value=option?.dataset.player||'';zone.value=option?.dataset.zone||'';change();};
    savedChoice.addEventListener('change',selectSaved);
    if(savedChoice.value) selectSaved();
}
const feedback = el('Feedback'), reload = el('Reload'), submit = el('Submit');
const controls = form.querySelector('.od-left');
reload.onclick = () => location.reload();
function resetFeedback() {
    if (sending || frozen) return;
    feedback.textContent = '';
    reload.hidden = true;
    form.querySelectorAll('[aria-invalid]').forEach(field => field.removeAttribute('aria-invalid'));
}
form.addEventListener('input', resetFeedback);
el('Retry').addEventListener('click', resetFeedback);
el('Packs').addEventListener('click', resetFeedback);
form.onsubmit = async event => {
    event.preventDefault();
    if (sending || (frozen && !reload.hidden) || (!frozen && !sync())) return;
    if (!frozen) {
        user.value = uid();
        if (zone) zone.value = zid();
        frozen = new FormData(form);
    }
    controls.inert = sending = true;
    submit.setAttribute('aria-busy','true');
    feedback.textContent = '';
    reload.hidden = true;
    sync();
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 20000);
    let focus = feedback;
    try {
        const res = await fetch(form.action, {
            method:'POST', credentials:'same-origin', mode:'same-origin', redirect:'error',
            headers:{Accept:'application/json'}, body:frozen, signal:controller.signal
        });
        const body = await res.json().catch(() => null);
        if (res.ok && typeof body?.url === 'string' && new URL(body.url, location.href).origin === location.origin) {
            location.assign(body.url);
            reload.hidden = false;
            return;
        }
        if (res.status === 422 && body?.errors) {
            frozen = null;
            const first = Object.keys(body.errors)[0];
            feedback.textContent = body.errors[first]?.[0] || t.invalid_details;
            focus = ({user_id:user, zone_id:zone, customer_email:email, product_id:el('Packs').querySelector('button')})[first] || feedback;
            if (focus.matches('input')) focus.setAttribute('aria-invalid','true');
            if (cfg.ml && first === 'user_id') {
                invalidate();
                retry.textContent = t.check_again;
                status(t.verify_again,'error',true);
            }
            reload.hidden = !['expected_price','product_id'].includes(first);
        } else if (res.status === 429) {
            feedback.textContent = t.throttled.replace(':seconds',res.headers.get('Retry-After') || '60');
        } else if ([401,419,409,404].includes(res.status)) {
            feedback.textContent = res.status === 409 ? t.conflict : res.status === 404 ? t.not_available : t.expired;
            reload.hidden = false;
        } else {
            feedback.textContent = t.network;
        }
    } catch {
        feedback.textContent = t.network;
    } finally {
        clearTimeout(timeout);
        sending = false;
        controls.inert = !!frozen;
        submit.removeAttribute('aria-busy');
        sync();
        if (feedback.textContent) focus.focus();
    }
};
window.addEventListener('pageshow', event => {
    if (!event.persisted || !root.isConnected) return;
    sending = false;
    if (frozen) {
        controls.inert = true;
        feedback.textContent = t.network;
        reload.hidden = false;
        submit.removeAttribute('aria-busy');
        sync();
    } else change();
});

render(); change();
})();
</script>
@endif
@endsection
