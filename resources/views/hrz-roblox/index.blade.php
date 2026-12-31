@extends('layouts.storefront')
@section('title', 'Top Up Robux via Username — HRZPLAY')
@section('description', 'Tentukan sendiri jumlah Robux dan lihat harga langsung sebelum membuat pesanan di HRZPLAY.')
@section('content')
@php
    $fmt = static fn($n) => number_format($n, 0, ',', '.');
    $min = $fmt($settings['min']);
    $max = $fmt($settings['max']);
    $promo = $settings['rate'] < $settings['normal'];
    $range = $settings['allowed'] === null ? "{$min}–{$max} Robux" : implode(', ', array_map($fmt, $settings['allowed'])).' Robux';
    $preview = $preview ?? false;
@endphp
<link rel="stylesheet" href="{{ asset('hrz-roblox/form.css') }}?v=custom3">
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
<div id="hrzRx" lang="id">
    <nav class="od-crumb" aria-label="Lokasi halaman">
        <a href="{{ route('home') }}">Beranda</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('games.index') }}">Top up game</a>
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
                    <h1>Roblox Robux <span>by Username</span></h1>
                    <p class="rx-company">Roblox Corporation</p>
                    <div class="rx-tags">
                        <span><svg class="ri" aria-hidden="true"><use href="#rx-user"/></svg>Top up langsung</span>
                        <span><svg class="ri" aria-hidden="true"><use href="#rx-shield"/></svg>Tanpa password</span>
                    </div>
                    <h3>Tentang produk</h3>
                    <p>Isi Robux ke akun tujuan dengan username Roblox. Kamu bisa menentukan sendiri jumlahnya dan langsung melihat harga sebelum bayar.</p>
                    <button type="button" data-info="rxAbout" class="rx-text" aria-haspopup="dialog"><svg class="ri" aria-hidden="true"><use href="#rx-info"/></svg>Baca selengkapnya</button>
                </div>
            </article>
            <nav class="rx-box rx-related" aria-label="Pilihan lain">
                <h3>Kamu mungkin juga suka</h3>
                <div>
                    @if(config('games.availability.mobile-legends',true))
                        <a href="{{ route('games.show','mobile-legends') }}">Mobile Legends</a>
                    @endif
                    <a href="{{ url('/games') }}">Katalog game</a>
                </div>
            </nav>
        </div>
        @if (!$available)
            <div class="rx-box" role="status">Top up Robux sedang tidak tersedia. Coba lagi nanti.</div>
        @else
        <form id="rxForm" method="post" action="{{ route('hrz.rbx.store',[],false) }}" novalidate
              data-profile="{{ route('hrz.rbx.profile',[],false) }}" data-quote="{{ route('hrz.rbx.quote',[],false) }}"
              data-settings="{{ json_encode($settings) }}">
            @if(!$preview)
                @csrf
            @endif
            <noscript>Aktifkan JavaScript untuk menghitung harga dan memeriksa akun.</noscript>
            <section class="rx-box" aria-labelledby="rxStep1">
                <div class="rx-heading">
                    <h2 id="rxStep1"><i>1</i>Cari akun Roblox</h2>
                    <button type="button" class="rx-text" data-info="rxFind" aria-haspopup="dialog">Petunjuk</button>
                </div>
                @if(!$preview)
                    @include('games.partials.saved-account-picker')
                @endif
                <div class="rx-row">
                    <label class="rx-field">
                        <svg aria-hidden="true" class="ri"><use href="#rx-user"/></svg>
                        <input id="rxName" type="text" name="username" aria-label="Username Roblox" placeholder="Username Roblox" required
                               maxlength="20" autocomplete="off" autocapitalize="none" spellcheck="false" aria-describedby="rxNameHint rxProfile">
                    </label>
                    <button type="button" class="rx-secondary" id="rxLook"><svg aria-hidden="true" class="ri"><use href="#rx-search"/></svg>Cek akun</button>
                </div>
                <p class="rx-hint" id="rxNameHint">Masukkan username tanpa tanda &#64;. Nama tampilan bisa sama dengan akun lain.</p>
                <p hidden id="rxProfile" role="status"></p>
            </section>
            <section class="rx-box rx-amount" aria-labelledby="rxStep2">
                <div class="rx-heading">
                    <h2 id="rxStep2"><i>2</i>Tentukan jumlah Robux</h2>
                    <span class="rx-idr"><span aria-hidden="true"></span>IDR</span>
                </div>
                <div class="rx-amountLine">
                    <label class="rx-coin" for="rxQty">
                        <svg aria-hidden="true" viewBox="0 0 48 48"><use href="#rbMetal" width="48" height="48"/></svg>
                        <span>Roblox Robux<small>{{ $range }}</small></span>
                    </label>
                    <div class="rx-stepper">
                        <button id="rxLess" type="button" aria-label="Kurangi satu Robux">−</button>
                        <input id="rxQty" name="robux" type="text" inputmode="numeric" autocomplete="off" aria-label="Jumlah Robux"
                               aria-describedby="rxHintQty rxErrorQty" placeholder="Ketik jumlah" required>
                        <button id="rxMore" type="button" aria-label="Tambah satu Robux">+</button>
                    </div>
                </div>
                <p class="rx-hint" id="rxHintQty">Ketik angka bulat, misalnya {{ (int) ($settings['allowed'][0] ?? min(max(137,$settings['min']),$settings['max'])) }}. Harga langsung mengikuti jumlahnya.</p>
                <p id="rxErrorQty" class="rx-error" role="status" hidden></p>
                <div id="rxPrice" class="rx-price">
                    <div><span id="rxKind">{{ $promo ? 'Harga peluncuran' : 'Harga satuan' }}</span>
                        <strong><s id="rxBefore" @if(!$promo) hidden @endif>Rp{{ $fmt($settings['normal']) }}</s> <b id="rxRate">Rp{{ $fmt($settings['rate']) }}</b> / Robux</strong>
                    </div>
                    <div><label for="rxQty">Total harga</label>
                        <output id="rxTotal" for="rxQty" aria-live="polite" aria-atomic="true">Rp0</output>
                    </div>
                </div>
            </section>
            <section class="rx-box" aria-labelledby="rxStep3">
                <div class="rx-heading">
                    <h2 id="rxStep3"><i>3</i>Kode diskon</h2>
                    <span class="rx-opt">Opsional</span>
                </div>
                @if($settings['voucherEnabled'])
                    <div class="rx-row">
                        <label class="rx-field"><svg aria-hidden="true" class="ri"><use href="#rx-ticket"/></svg>
                            <input id="rxCode" aria-label="Kode diskon" type="text" autocomplete="off" placeholder="Masukkan kode" maxlength="40" spellcheck="false">
                        </label>
                        <button type="button" class="rx-secondary" id="rxApply">Terapkan</button>
                    </div>
                @endif
                <p id="rxDiscount" class="rx-note" role="status">
                    <svg class="ri" aria-hidden="true"><use href="#rx-ticket"/></svg>
                    <span>{{ $promo ? 'Diskon peluncuran otomatis berlaku tanpa kode.' : ($settings['voucherEnabled'] ? 'Masukkan kode untuk melihat potongan harga.' : 'Belum ada kode diskon yang aktif.') }}</span>
                </p>
            </section>
            <section class="rx-box" aria-labelledby="rxStep4">
                <div class="rx-heading"><h2 id="rxStep4"><i>4</i>Pilih cara bayar</h2><span class="rx-opt">Midtrans</span></div>
                <div class="rx-methods" role="radiogroup" aria-labelledby="rxStep4">
                    @foreach ($methods as $key => $option)
                        <label>
                            <input type="radio" name="payment_choice" value="{{ $key }}" @checked($key === 'all')>
                            <svg class="ri" aria-hidden="true"><use href="#rx-{{ $key }}"/></svg>
                            <span>{{ $option[0] }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="rx-hint">Opsi yang tersedia untuk total pesananmu akan muncul di Midtrans Snap.</p>
            </section>
            <section class="rx-box" aria-labelledby="rxStep5">
                <div class="rx-heading"><h2 id="rxStep5"><i>5</i>Kontak pemesan</h2></div>
                <div class="rx-pair">
                    <div>
                        <label class="rx-label" for="rxMail">Email</label>
                        <div class="rx-field"><input type="email" id="rxMail" name="customer_email" placeholder="nama@email.com" autocomplete="{{ $preview ? 'off' : 'email' }}" maxlength="255" required></div>
                    </div>
                    <div>
                        <label class="rx-label" for="rxPhone">Nomor HP <span>(opsional)</span></label>
                        <div class="rx-field"><span class="rx-prefix">+62</span><input id="rxPhone" name="contact_phone" type="tel" placeholder="812 3456 7890" maxlength="24" autocomplete="{{ $preview ? 'off' : 'tel-national' }}"></div>
                    </div>
                </div>
                <p class="rx-error" id="rxContactError" hidden role="status"></p>
                <p class="rx-hint">Gunakan email aktif agar kamu bisa dihubungi terkait pesanan.</p>
            </section>
            <section class="rx-box" id="rxSummary" aria-labelledby="rxHeadingSummary">
                <h2 id="rxHeadingSummary">Ringkasan pesanan</h2>
                <div class="rx-recipient">
                    <svg aria-hidden="true"><use href="#rx-game"/></svg>
                    <div><strong data-sum="user">Akun belum dicek</strong><span>Roblox Robux by Username</span></div>
                </div>
                <dl class="rx-lines">
                    <div><dt>Jumlah Robux</dt><dd data-sum="qty">Belum diisi</dd></div>
                    <div><dt>Harga reguler</dt><dd data-sum="regular">Rp0</dd></div>
                    <div class="rx-savings" hidden><dt data-sum="source">Diskon peluncuran</dt><dd data-sum="discount"></dd></div>
                    <div><dt>Pembayaran</dt><dd data-sum="method">Semua metode</dd></div>
                    <div class="rx-grand"><dt>Total bayar</dt><dd data-sum="total">Rp0</dd></div>
                </dl>
                @if($sandbox)
                    <p class="rx-notice">Midtrans Sandbox · Simulasi pembayaran tanpa tagihan atau pengiriman Robux asli.</p>
                @endif
                <button type="submit" class="rx-primary" id="rxNext" disabled>Lengkapi formulir</button>
                <p class="rx-hint" id="rxMissing">Cek akun, isi jumlah Robux dan lengkapi email.</p>
                <button class="rx-text" type="button" data-info="rxRules">Ketentuan pesanan</button>
            </section>
            <div class="rx-trust">
                <span><svg class="ri" aria-hidden="true"><use href="#rx-shield"/></svg>Cek akun</span>
                <span><svg class="ri" aria-hidden="true"><use href="#rx-ticket"/></svg>Harga transparan</span>
                <span><svg class="ri" aria-hidden="true"><use href="#rx-lock"/></svg>Midtrans Snap</span>
            </div>
            <div class="rx-dock" id="rxDock" hidden>
                <div><span data-sum="qty">Jumlah Robux</span><strong data-sum="total">Rp0</strong></div>
                <button class="rx-primary" type="button" id="rxJump">Ringkasan</button>
            </div>
        </form>
        @endif
    </div>
    @include('hrz-roblox.details')
</div>
<script defer src="{{ asset('hrz-roblox/form.js') }}?v=3472"></script>
@endsection
