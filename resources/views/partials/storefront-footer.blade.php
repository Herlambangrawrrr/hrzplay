{{-- HRZPLAY · Footer global. Letakkan satu kali di dalam .storefront-main. --}}
@php
    $hfHome = route('home');
    $hfLogo = 'assets/images/HRZPLAY LOGO.webp';
    $hfStreet = "Jl. Brigjen Katamso 1 No.122, Kedungrejo,";
    $hfCity = "Waru, Sidoarjo, Jawa Timur 61256";
    $hfAddress = $hfStreet . " " . $hfCity;
    $hfMap = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($hfAddress);
    $hfGames = [
        'mobile-legends' => 'Mobile Legends',
        'free-fire' => 'Free Fire',
        'pubg-mobile' => 'PUBG Mobile',
        'genshin-impact' => 'Genshin Impact',
        'honor-of-kings' => 'Honor of Kings',
        'valorant' => 'Valorant',
        'roblox' => 'Roblox',
        'call-of-duty-mobile' => 'Call of Duty Mobile',
    ];
    // Prioritaskan game aktif. Game lain tetap dapat dibuka untuk melihat detail.
    $hfFeatured = collect($hfGames)->sortByDesc(
        fn ($name, $slug) => (int) filter_var(config('games.availability.' . $slug, false), FILTER_VALIDATE_BOOLEAN)
    )->take(4);

    // URL akun resmi opsional, misalnya config('hrzplay.social.instagram').
    $hfSocial = [];
    foreach (['whatsapp', 'instagram', 'discord'] as $hfChannel) {
        $hfUrl = trim((string) config('hrzplay.social.' . $hfChannel, ''));
        if (filter_var($hfUrl, FILTER_VALIDATE_URL) && parse_url($hfUrl, PHP_URL_SCHEME) === 'https'
            && trim((string) parse_url($hfUrl, PHP_URL_PATH), '/') !== '') {
            $hfSocial[$hfChannel] = $hfUrl;
        }
    }
@endphp

<style>
/* Terpisah dari aturan .hrz-footer lama. */
.hfp {
    --hf-bg: #0b121c;
    --hf-ink: var(--off-white, #e8edf2);
    --hf-ice: var(--ice-blue, #35b9d6);
    --hf-secondary: #b0bfce;
    --hf-line: rgba(167, 187, 204, .16);
    flex: none;
    width: 100%;
    min-width: 0;
    margin-top: auto;
    border-top: 1px solid var(--hf-line);
    background: linear-gradient(
        180deg,
        #0d1117 0%,
        #101820 55%,
        #090e15 100%
    );
    color: var(--hf-ink);
    font: 500 14px/1.6 var(--font-sans, 'Plus Jakarta Sans', Arial, sans-serif);
    -webkit-font-smoothing: antialiased;
}
.hfp *, .hfp *::after { box-sizing: border-box; }
.hfp :is(h2,p,address,ul,li) { margin: 0; padding: 0; }
.hfp a { color: inherit; text-decoration: none; }
.hfp :is(a, summary) {
    -webkit-tap-highlight-color: transparent;
    overflow-wrap: anywhere;
    text-underline-offset: 4px;
}
.hfp :is(a,summary):focus-visible { outline: 2px solid var(--hf-ice); outline-offset: 3px; border-radius: 3px; }
.hfp .hfp-wrap {
    width: min(1200px, 100% - 2 * clamp(16px, 4vw, 48px));
    margin-inline: auto;
}
.hfp .hfp-grid {
    display: grid;
    grid-template-columns:
        minmax(0, 1.65fr)
        repeat(3, minmax(0, 1fr))
        minmax(152px, 1fr);

    align-items: start;
    gap: 16px 20px;
    padding-block: clamp(24px, 3vw, 32px);
    position: relative;
    z-index: 1;
}
.hfp .hfp-grid > * { min-width: 0; }
.hfp .hfp-brand {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    max-width: 100%;
    min-height: 40px;
    font: italic 900 clamp(24px, 2.2vw, 31px)/1 Arial, sans-serif;
    letter-spacing: -.06em;
    color: #f2f7fc;
    vertical-align: top;
}
.hfp .hfp-brand img { width: 68px; height: 36px; object-fit: contain; flex: none; }
.hfp .hfp-brand span span { color: var(--hf-ice); }
.hfp address {
    color: var(--hf-secondary);
    max-width: 40ch;
    font-size: 14px;
    line-height: 1.78;
    font-style: normal;
    margin-top: 17px;
    text-wrap: pretty;
}
.hfp .hfp-map {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: var(--hf-ice);
    font-size: 13px;
    font-weight: 700;
    min-height: 42px;
    margin-top: 4px;
}
.hfp .hfp-map svg { width: 17px; height: 17px; flex: none; }
.hfp .hfp-column h2 {
    font-size: clamp(18px, 1.5vw, 22px);
    font-weight: 800;
    letter-spacing: -.035em;
    line-height: 1.3;
    padding-top: 5px;
    margin-bottom: 14px;
    color: var(--hf-ink);
}
.hfp .hfp-column ul { list-style: none; }
.hfp .hfp-column li { color: var(--hf-secondary); }
.hfp .hfp-column :is(a, summary) {
    display: inline-flex;
    align-items: center;
    min-height: 32px;
    gap: 6px;
    font-size: 14px;
    font-weight: 500;
    line-height: 1.5;
}
/* Social media — compact icon buttons */
.hfp .hfp-social-column ul {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 16px;
}
.hfp .hfp-social-column li { display: flex; }
.hfp .hfp-social-column :is(a, .hfp-social-pending) {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    min-height: 44px;
    padding: 0;
    border: 1px solid rgba(167, 187, 204, .12);
    border-radius: 13px;
    background: rgba(255, 255, 255, .025);
    color: var(--hf-secondary);
    transition: background .2s ease, border-color .2s ease, color .2s ease, transform .2s ease;
}
.hfp .hfp-social-column svg { display: block; width: 21px; height: 21px; flex: none; }
.hfp .hfp-social-pending { opacity: .55; cursor: default; }
@media (prefers-reduced-motion: reduce) {
    .hfp .hfp-social-column a { transition: none; }
    .hfp .hfp-social-column a:hover { transform: none; }
}
.hfp summary { cursor: pointer; list-style: none; }
.hfp summary::-webkit-details-marker { display: none; }
.hfp summary::after {
    content: "+";
    color: var(--hf-ice);
    font: 18px/1 Arial, sans-serif;
}
.hfp details[open] summary::after { content: "−"; }
.hfp details[open] summary { color: var(--hf-ink); }
.hfp details p { max-width: 42ch; font-size: 13px; line-height: 1.7; padding: 3px 0 12px; }
/* Centered matrix: dekorasi di belakang seluruh navigasi. */
.hfp .hfp-matrix-area {
    position: relative;
    isolation: isolate;
    overflow: hidden;
}
.hfp .hfp-matrix {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 0;
}

.hfp .hfp-base {
    background: #090e15;
    border-top: 1px solid rgba(167, 187, 204, .08);
}
.hfp .hfp-legal {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 2px 16px;
    min-height: 44px;
    padding-block: 6px;
    color: #a1b3c4;
    font-size: 12px;
}

.hfp .hfp-legal a {
    display: inline-flex;
    align-items: center;
    min-height: 32px;
    color: var(--hf-ink);
    font-weight: 700;
}
@media (hover:hover) {
    .hfp :is(.hfp-column a,summary,.hfp-legal a,.hfp-map):hover { text-decoration: underline; color: var(--hf-ice); }
    .hfp .hfp-social-column a:hover { color: var(--hf-ice); text-decoration: none; background: rgba(53, 185, 214, .06); border-color: rgba(53, 185, 214, .25); }
    @media (prefers-reduced-motion: no-preference) {
        .hfp .hfp-social-column a:hover { transform: translateY(-2px); }
    }
}
@media (max-width: 1100px) {
    .hfp .hfp-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 24px 20px;
    }

    .hfp .hfp-company {
        grid-column: 1 / -1;
    }
}

@media (max-width: 640px) {
    .hfp .hfp-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px 16px;
    }

    .hfp .hfp-company {
        grid-column: 1 / -1;
    }

    .hfp .hfp-help,
    .hfp .hfp-social-column {
        grid-column: auto;
        border-top: none;
        padding-top: 0;
    }

    .hfp .hfp-help ul {
        display: block;
    }

    .hfp .hfp-column h2 { font-size: 18px; margin-bottom: 10px; }
    .hfp .hfp-column :is(a, summary),
    .hfp .hfp-social-column :is(a, .hfp-social-pending) { min-height: 44px; }
    .hfp .hfp-brand { font-size: 24px; gap: 9px; }
    .hfp .hfp-brand img { width: 58px; height: 32px; }
    .hfp address { margin-top: 10px; font-size: 13px; }
}
@media (max-width: 455px) {
    .hfp .hfp-legal { justify-content: center; flex-direction: column; text-align: center; padding-top: 18px; }
}
@media (max-width: 355px) {
    .hfp .hfp-grid { grid-template-columns: 1fr; }
    .hfp .hfp-column summary { display: flex; justify-content: space-between; }
}

</style>

<footer class="hfp" aria-label="Informasi HRZPLAY" lang="id">
    <div class="hfp-matrix-area" data-footer-matrix>
        <canvas class="hfp-matrix" aria-hidden="true"></canvas>
        <div class="hfp-wrap hfp-grid">
            <div class="hfp-company">
                <a class="hfp-brand" href="{{ $hfHome }}" aria-label="HRZPLAY, kembali ke beranda">
                    @if (is_file(public_path($hfLogo)))
                        <img src="{{ asset($hfLogo) }}" alt="" width="76" height="38" loading="lazy" decoding="async">
                    @endif
                    <span>HRZ<span>PLAY</span></span>
                </a>
                <address>
                    {{ $hfStreet }}<br>
                    {{ $hfCity }}
                </address>
                <a class="hfp-map" href="{{ $hfMap }}" target="_blank" rel="noopener noreferrer" aria-label="Lihat alamat usaha di Google Maps, buka tab baru">
                    <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/>
                        <circle cx="12" cy="10" r="2.4"/>
                    </svg>{{ request()->cookie('hrz_locale') === 'en' ? 'View on Google Maps' : 'Lihat di Google Maps' }}</a>

            </div>

            <nav class="hfp-column" aria-labelledby="hfpGames">
                <h2 id="hfpGames">Game Populer</h2>
                <ul>
                    @foreach ($hfFeatured as $hfSlug => $hfName)
                        <li><a href="{{ route('games.show', $hfSlug) }}">{{ $hfName }}</a></li>
                    @endforeach
                </ul>
            </nav>
            <nav class="hfp-column hfp-docs" aria-labelledby="hfpDocs">
                <h2 id="hfpDocs">Developer</h2>
                <ul>
                    <li><a href="{{ route('developer.docs.roblox') }}">Roblox Lookup API</a></li>
                    @if (app()->environment('local', 'testing') && config('hrz_api.enabled') && \Illuminate\Support\Facades\Route::has('developer.overview'))<li><a href="{{ route('developer.overview') }}">Developer Console</a></li>@endif
                </ul>
            </nav>
            <section class="hfp-column hfp-help" aria-labelledby="hfpHelp">
                <h2 id="hfpHelp">Pusat Bantuan</h2>
                <ul>
                    <li><a href="{{ $hfHome }}#cara-topup">{{ request()->cookie('hrz_locale') === 'en' ? 'How to top up' : 'Cara top up' }}</a></li>
                    <li><a href="{{ $hfHome }}#faq">{{ request()->cookie('hrz_locale') === 'en' ? 'FAQ' : 'Pertanyaan umum' }}</a></li>
                    <li>
                        <details>
                            <summary>{{ request()->cookie('hrz_locale') === 'en' ? 'Order tracking' : 'Cara cek pesanan' }}</summary>
                            <p>{{ request()->cookie('hrz_locale') === 'en' ? 'Reopen the details link shown after placing your order. It contains your order code and status.' : 'Buka kembali tautan detail yang muncul setelah kamu membuat pesanan. Kode dan status pesanan ada di halaman tersebut.' }}</p>
                        </details>
                    </li>
                    <li>
                        <details>
                            <summary>{{ request()->cookie('hrz_locale') === 'en' ? 'Account safety' : 'Keamanan akun' }}</summary>
                            <p>{{ request()->cookie('hrz_locale') === 'en' ? 'Check your player ID and server before ordering. Never share your password or one-time code.' : 'Cek ID pemain dan server sebelum memesan. Jangan berikan kata sandi atau kode OTP kepada siapa pun.' }}</p>
                        </details>
                    </li>
                </ul>
            </section>
            <nav class="hfp-column hfp-social-column" aria-labelledby="hfpSocial">
                <h2 id="hfpSocial">Social Media</h2>
                <ul>
                    @foreach (['whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'discord' => 'Discord'] as $hfChannel => $hfLabel)
                        <li>
                            @if (isset($hfSocial[$hfChannel]))
                                <a href="{{ $hfSocial[$hfChannel] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $hfLabel }} HRZPLAY, buka tab baru" title="{{ $hfLabel }}">
                            @else
                                <span class="hfp-social-pending" role="img" aria-disabled="true" aria-label="{{ $hfLabel }} belum tersedia" title="{{ $hfLabel }} belum tersedia">
                            @endif
                                @switch($hfChannel)
                                    @case('instagram')
                                        <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7"> <rect x="3.2" y="3.2" width="17.6" height="17.6" rx="5"/> <circle cx="12" cy="12" r="4"/> <circle cx="17.7" cy="6.6" r="1" fill="currentColor" stroke="none"/> </svg>
                                        @break
                                    @case('whatsapp')
                                        <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"> <path d="M20 11.7a8 8 0 0 1-11.8 7L4 20l1.3-4A8 8 0 1 1 20 11.7Z"/> <path d="M9 8.5c.3-.5.6-.5.9-.1l.8 1.2c.2.3.1.6-.1.9l-.5.6c.7 1.3 1.5 2.1 2.8 2.8l.6-.5c.3-.2.6-.3.9-.1l1.2.8c.4.3.4.6-.1.9-.6.5-1.3.7-2 .5-2.4-.7-4.8-3.1-5.5-5.5-.2-.7 0-1.4.5-2Z"/> </svg>
                                        @break
                                    @case('discord')
                                        <svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"> <path d="M19.7 5.1A18 18 0 0 0 15.2 3.7l-.6 1.2a16.5 16.5 0 0 0-5.2 0l-.6-1.2a18 18 0 0 0-4.5 1.4C1.5 9.3.7 13.4 1.1 17.4a18 18 0 0 0 5.5 2.8l1.2-2a11.7 11.7 0 0 1-1.8-.9l.4-.3a12.9 12.9 0 0 0 11.2 0l.4.3a11.7 11.7 0 0 1-1.8.9l1.2 2a18 18 0 0 0 5.5-2.8c.5-4.7-.8-8.7-3.2-12.3ZM8.7 14.8c-1 0-1.8-.9-1.8-2s.8-2 1.8-2 1.8.9 1.8 2-.8 2-1.8 2Zm6.6 0c-1 0-1.8-.9-1.8-2s.8-2 1.8-2 1.8.9 1.8 2-.8 2-1.8 2Z"/> </svg>
                                        @break
                                @endswitch
                            @if (isset($hfSocial[$hfChannel]))
                                </a>
                            @else
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>

        </div>
    </div>

    <div class="hfp-base">
        <div class="hfp-wrap hfp-legal">
            <p>© {{ date('Y') }} HRZPLAY. Hak cipta dilindungi.</p>
            <a href="#top">{{ request()->cookie('hrz_locale') === 'en' ? 'Back to top' : 'Kembali ke atas' }}</a>
        </div>
    </div>
</footer>