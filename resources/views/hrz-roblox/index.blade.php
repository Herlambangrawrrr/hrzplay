@extends('layouts.storefront')
@section('title', __('robux.title'))
@section('description', __('robux.desc'))
@section('content')
@php
    $qtyFmt = static fn($n) => number_format($n, 0, app()->getLocale() === 'en' ? '.' : ',', app()->getLocale() === 'en' ? ',' : '.');
    $fmt = static fn($n) => number_format($n, 0, ',', '.');
    $min = $qtyFmt($settings['min']);
    $max = $qtyFmt($settings['max']);
    $promo = $settings['rate'] < $settings['normal'];
    $range = $settings['allowed'] === null ? "{$min}–{$max} Robux" : implode(', ', array_map($qtyFmt, $settings['allowed'])).' Robux';
    $preview = $preview ?? false;
    $feedback = array_merge(
        \Illuminate\Support\Arr::only(__('checkout'), ['network', 'expired', 'invalid_details', 'throttled', 'sending', 'create']),
        __('robux_feedback'),
        \Illuminate\Support\Arr::only(__('robux'), ['unchecked', 'price', 'unit', 'empty', 'discount', 'apply', 'complete']),
    );
@endphp
<link rel="stylesheet" href="{{ asset('hrz-roblox/form.css') }}?v=4.2.1.6-rc1">
<style>
    #hrzRx { margin-top: 0; }
    #hrzRx .od-crumb {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        padding: 25px 0;
        color: var(--steel-grey);
        font: 500 var(--type-small)/1.5 var(--font-sans);
    }
    #hrzRx .od-crumb a { color: inherit; }
    #hrzRx .od-crumb a:is(:hover, :focus-visible) { color: var(--ice-blue); }
    #hrzRx .od-crumb [aria-current] { color: var(--off-white); }
    @media (max-width: 830px) {
        #hrzRx .od-crumb { padding: 16px 0; gap: 8px; font-size: 12px; }
    }
</style>
<div id="hrzRx" lang="{{ app()->getLocale() }}" data-copy="{{ json_encode($feedback) }}">
    <nav class="od-crumb" aria-label="{{ __('checkout_form.location') }}">
        <a href="{{ route('home') }}">{{ __('checkout_form.home') }}</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('games.index') }}">{{ __('checkout_form.catalogue') }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ $game->name ?? 'Roblox' }}</span>
    </nav>
    @include('hrz-roblox.icons')
    <div class="rx-layout">
        <div class="rx-aside">
            <article class="rx-box rx-product">
                <div class="rx-cover">
                    <img src="{{ asset('hrz-roblox/arena.webp') }}" width="1500" height="500" fetchpriority="high" alt="">
                    <svg class="rx-logo" aria-hidden="true"><use href="#rx-game"/></svg>
                </div>
                <div class="rx-copy">
                    <h1>Roblox Robux <span>{{ __('checkout_form.rb_title') }}</span></h1>
                    <p class="rx-company">Roblox Corporation</p>
                    <h3>{{ __('robux.about') }}</h3>
                    <p>{{ __('robux.text') }}</p>
                    @include('hrz-roblox.product-information')
                </div>
            </article>
        </div>
        @if (!$available)
            <div class="rx-box" role="status">{{ __('robux.off') }}</div>
        @else
        <form id="rxForm" method="post" action="{{ route('hrz.rbx.store',[],false) }}" novalidate
              data-profile="{{ route('hrz.rbx.profile',[],false) }}" data-quote="{{ route('hrz.rbx.quote',[],false) }}"
              data-settings="{{ json_encode($settings) }}">
            @if(!$preview)
                @csrf
            @endif
            <noscript>{{ __('robux.scripts') }}</noscript>
            <section class="rx-box" aria-labelledby="rxStep1">
                <div class="rx-heading">
                    <h2 id="rxStep1"><i>01</i>{{ __('robux.find') }}</h2>
                    <button type="button" class="rx-text" id="rxGuideOpen" aria-haspopup="dialog" aria-controls="rxGuide">{{ __('robux.help') }}</button>
                </div>
                @if(!$preview)
                    @include('games.partials.saved-account-picker')
                @endif
                <div class="rx-row">
                    <label class="rx-field">
                        <svg aria-hidden="true" class="ri"><use href="#rx-user"/></svg>
                        <input id="rxName" type="text" name="username" aria-label="{{ __('robux.username') }}" placeholder="{{ __('robux.username') }}" required
                               maxlength="20" autocomplete="off" autocapitalize="none" spellcheck="false" aria-describedby="rxProfile">
                    </label>
                    <button type="button" class="rx-secondary" id="rxLook"><svg aria-hidden="true" class="ri"><use href="#rx-search"/></svg><span id="rxLookLabel">{{ __('robux.look') }}</span></button>
                </div>
                <p hidden id="rxProfile" role="status"></p>
            </section>
            <section class="rx-box rx-amount" aria-labelledby="rxStep2">
                <div class="rx-heading">
                    <h2 id="rxStep2"><i>02</i>{{ __('robux.amount') }}</h2>
                    <span class="rx-idr">IDR</span>
                </div>
                <div class="rx-amountLine">
                    <label class="rx-coin" for="rxQty">
                        <svg aria-hidden="true" viewBox="0 0 48 48"><use href="#rbMetal" width="48" height="48"/></svg>
                        <span>Roblox Robux<small>{{ $range }}</small></span>
                    </label>
                    <div class="rx-stepper">
                        <button id="rxLess" type="button" aria-label="{{ __('robux.minus') }}">−</button>
                        <input id="rxQty" name="robux" type="text" inputmode="numeric" autocomplete="off" aria-label="{{ __('robux.qty') }}"
                               aria-describedby="rxHintQty rxErrorQty" placeholder="{{ __('robux.type') }}" required>
                        <button id="rxMore" type="button" aria-label="{{ __('robux.plus') }}">+</button>
                    </div>
                </div>
                <p class="rx-hint" id="rxHintQty">{{ __('robux.whole', ['example' => (int) ($settings['allowed'][0] ?? min(max(137,$settings['min']),$settings['max']))]) }}</p>
                <p id="rxErrorQty" class="rx-error" role="status" hidden></p>
                <div id="rxPrice" class="rx-price">
                    <div><span id="rxKind">{{ $promo ? __('robux.price') : __('robux.unit') }}</span>
                        <strong><s id="rxBefore" @if(!$promo) hidden @endif>Rp{{ $fmt($settings['normal']) }}</s> <b id="rxRate">Rp{{ $fmt($settings['rate']) }}</b> / Robux</strong>
                    </div>
                    <div><label for="rxQty">{{ __('robux.total') }}</label>
                        <output id="rxTotal" for="rxQty" aria-live="polite" aria-atomic="true">Rp0</output>
                    </div>
                    <p id="rxPriceSaving" class="rx-price-saving" hidden></p>
                </div>
            </section>
            @if($settings['voucherEnabled'])
            <section class="rx-box" aria-labelledby="rxStep3">
                <div class="rx-heading">
                    <h2 id="rxStep3"><i>03</i>{{ __('robux.voucher') }}</h2>
                    <span class="rx-opt">{{ __('robux.optional') }}</span>
                </div>
                <div class="rx-row">
                    <label class="rx-field"><svg aria-hidden="true" class="ri"><use href="#rx-ticket"/></svg>
                        <input id="rxCode" aria-label="{{ __('robux.voucher') }}" type="text" autocomplete="off" placeholder="{{ __('robux.enter') }}" maxlength="40" spellcheck="false">
                    </label>
                    <button type="button" class="rx-secondary" id="rxApply">{{ __('robux.apply') }}</button>
                </div>
                <p id="rxDiscount" class="rx-note" role="status">
                    <svg class="ri" aria-hidden="true"><use href="#rx-ticket"/></svg>
                    <span>{{ $promo ? __('robux.auto') : __('robux.promo') }}</span>
                </p>
            </section>
            @endif
            <section class="rx-box" aria-labelledby="rxStep4">
                <div class="rx-heading"><h2 id="rxStep4"><i>0{{ $settings['voucherEnabled'] ? 4 : 3 }}</i>{{ __('robux.payment') }}</h2><span class="rx-opt">Midtrans</span></div>
                <div class="rx-methods" role="radiogroup" aria-labelledby="rxStep4">
                    @foreach ($methods as $key => $option)
                        <label>
                            <input type="radio" name="payment_choice" value="{{ $key }}" @checked($key === 'all')>
                            <svg class="ri" aria-hidden="true"><use href="#rx-{{ $key }}"/></svg>
                            <span>{{ in_array($key, ['all','wallet','card','cash'], true) ? __('robux.'.$key) : $option[0] }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="rx-hint">{{ __('robux.snap') }}</p>
            </section>
            <section class="rx-box" aria-labelledby="rxStep5">
                <div class="rx-heading"><h2 id="rxStep5"><i>0{{ $settings['voucherEnabled'] ? 5 : 4 }}</i>{{ __('robux.contact') }}</h2></div>
                <div class="rx-pair">
                    <div>
                        <label class="rx-label" for="rxMail">Email</label>
                        <div class="rx-field"><input type="email" id="rxMail" aria-describedby="rxContactError" name="customer_email" placeholder="{{ __('checkout_form.mail_placeholder') }}" autocomplete="{{ $preview ? 'off' : 'email' }}" maxlength="255" required></div>
                    </div>
                    <div>
                        <label class="rx-label" for="rxPhone">{{ __('robux.phone') }} <span>{{ __('robux.phone_opt') }}</span></label>
                        <div class="rx-field"><span class="rx-prefix">+62</span><input id="rxPhone" aria-describedby="rxContactError" name="contact_phone" type="tel" placeholder="812 3456 7890" maxlength="24" autocomplete="{{ $preview ? 'off' : 'tel-national' }}"></div>
                    </div>
                </div>
                <p class="rx-error" id="rxContactError" tabindex="-1" hidden role="status"></p>
                <p class="rx-hint">{{ __('robux.email_hint') }}</p>
            </section>
            <section class="rx-box" id="rxSummary" tabindex="-1" aria-labelledby="rxHeadingSummary">
                <h2 id="rxHeadingSummary">{{ __('checkout.summary') }}</h2>
                <div class="rx-recipient">
                    <svg aria-hidden="true"><use href="#rx-game"/></svg>
                    <div><strong data-sum="user">{{ __('robux.unchecked') }}</strong><span>Roblox Robux</span></div>
                </div>
                <dl class="rx-lines">
                    <div><dt>{{ __('robux.qty') }}</dt><dd data-sum="qty">{{ __('robux.empty') }}</dd></div>
                    <div><dt>{{ __('robux.rate') }}</dt><dd data-sum="rate">Rp{{ $fmt($settings['rate']) }}</dd></div>
                    <div><dt>{{ __('robux.normal') }}</dt><dd data-sum="regular">Rp0</dd></div>
                    <div class="rx-savings" hidden><dt data-sum="source">{{ __('robux.discount') }}</dt><dd data-sum="discount"></dd></div>
                    <div><dt>{{ __('robux.method') }}</dt><dd data-sum="method">{{ __('robux.all') }}</dd></div>
                    <div class="rx-grand"><dt>{{ __('robux.due') }}</dt><dd data-sum="total">Rp0</dd></div>
                </dl>
                @if($sandbox)
                    <p class="rx-notice">{{ __('robux.sandbox') }}</p>
                @endif
                <button type="submit" class="rx-primary" id="rxNext" aria-describedby="rxMissing" disabled>{{ __('robux.complete') }}</button>
                <p class="rx-hint" id="rxMissing" role="status">{{ __('robux.todo') }}</p>
                <button class="rx-text" type="button" data-info="rxRules" aria-controls="rxAbout">{{ __('robux.rules') }}</button>
            </section>
            <div class="rx-dock" id="rxDock" hidden>
                <div><span data-sum="qty">{{ __('robux.qty') }}</span><strong data-sum="total">Rp0</strong></div>
                <button class="rx-primary" type="button" id="rxJump">{{ __('robux.jump') }}</button>
            </div>
        </form>
        @endif
    </div>
    @include('hrz-roblox.details')
</div>
<script defer src="{{ asset('hrz-roblox/form.js') }}?v=4.2.1.6-rc1"></script>
@endsection
