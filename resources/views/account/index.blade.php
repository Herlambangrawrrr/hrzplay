@extends('account.layout')

@section('title', 'Akun Saya — HRZPLAY')
@section('description', 'Lihat pesanan dan akun game yang kamu simpan di HRZPLAY.')

@section('account.content')
@php
    $hasOrders = $priorityOrder || ! empty($recentOrders);
    $joined = $customer['joined'];
    $hazu = $hasOrders ? 'assets/images/home/hazu-customer-support.webp' : 'assets/images/home/hazu-sambutan.webp';
    $hasHazu = is_file(public_path($hazu));
    $coverFor = static function (?string $slug): ?string {
        static $covers = [];
        if (! $slug || ! preg_match('/\A[a-z0-9-]+\z/', $slug)) {
            return null;
        }
        if (! array_key_exists($slug, $covers)) {
            $path = 'assets/images/games/'.$slug.'.webp';
            $covers[$slug] = is_file(public_path($path)) ? asset($path) : null;
        }

        return $covers[$slug];
    };
@endphp

<header class="ha-profile">
    <span class="ha-initials" aria-hidden="true">{{ $customer['initials'] }}</span>
    <div class="ha-identity">
        <h1 id="haTitle"><bdi>{{ $customer['name'] }}</bdi></h1>
        <div class="ha-contact">
            <span class="ha-email">
                <bdi data-ha-masked>{{ $customer['masked_email'] }}</bdi>
                <bdi id="haEmail" hidden>{{ $customer['email'] }}</bdi>
                <button type="button" data-ha-reveal aria-controls="haEmail" aria-pressed="false"
                    aria-label="Tampilkan email lengkap" data-ha-aria-en="Show full email" hidden>
                    <svg aria-hidden="true" viewBox="0 0 24 24" width="17" height="17">
                        <path d="M2 12c2-4.4 5.4-7 10-7s8 2.6 10 7c-2 4.4-5.4 7-10 7s-8-2.6-10-7Z"/>
                        <circle cx="12" cy="12" r="3.2"/>
                        <path class="ha-slash" d="M3 3l18 18"/>
                    </svg>
                </button>
            </span>
            <span class="ha-verified">
                @if ($customer['email_verified'])
                    <svg width="16" height="16" viewBox="0 0 20 20" aria-hidden="true">
                        <circle cx="10" cy="10" r="8"/><path d="m6.5 10 2.3 2.4 4.8-5"/>
                    </svg>
                    <span data-ha-en="Email verified">{{ request()->cookie('hrz_locale') === 'en' ? ('Email verified') : ('Email terverifikasi') }}</span>
                @else
                    <span data-ha-en="Email not verified">{{ request()->cookie('hrz_locale') === 'en' ? ('Email not verified') : ('Email belum terverifikasi') }}</span>
                @endif
            </span>
        </div>
        <noscript><details><summary>Lihat email lengkap</summary><bdi>{{ $customer['email'] }}</bdi></details></noscript>
    </div>
    <div class="ha-profile-side">
        @if ($joined)
            <time datetime="{{ $joined->format('Y-m') }}" data-ha-en="Member since {{ $joined->format('F Y') }}">Bergabung sejak {{ $joined->copy()->locale('id')->translatedFormat('F Y') }}</time>
        @endif
        @if ($hasOrders)
            <a @class(['ha-primary', 'ha-secondary' => $priorityOrder !== null])
                href="{{ route('games.index') }}" data-ha-en="Top up a game">{{ request()->cookie('hrz_locale') === 'en' ? ('Top up a game') : ('Top up game') }}</a>
        @endif
    </div>
</header>
<div class="ha-grid">
    <div class="ha-stream">
        @if ($priorityOrder)
            @include('account.partials.order', ['order' => $priorityOrder, 'featured' => true, 'rowKey' => 'focus'])
        @endif

        @if ($recentOrders)
            <section aria-labelledby="haTransactions">
                <h2 id="haTransactions" data-ha-en="Recent orders">{{ request()->cookie('hrz_locale') === 'en' ? ('Recent orders') : ('Transaksi terbaru') }}</h2>
                <ul class="ha-orders" role="list">
                    @foreach ($recentOrders as $order)
                        <li>
                            @include('account.partials.order', ['order' => $order, 'featured' => false, 'rowKey' => 'recent-'.$loop->index])
                        </li>
                    @endforeach
                </ul>
            </section>
        @elseif (! $priorityOrder)
            <section @class(['ha-welcome', 'ha-art' => $hasHazu]) aria-labelledby="haWelcome">
                <h2 id="haWelcome" data-ha-en="Ready for your first top-up?">{{ request()->cookie('hrz_locale') === 'en' ? ('Ready for your first top-up?') : ('Mau top up game apa?') }}</h2>
                <p data-ha-en="Pick a game to get started. Orders placed while signed in will appear here.">{{ request()->cookie('hrz_locale') === 'en' ? ('Pick a game to get started. Orders placed while signed in will appear here.') : ('Pilih game untuk mulai. Pesanan yang kamu buat saat login akan muncul di sini.') }}</p>
                <a class="ha-primary" href="{{ route('games.index') }}" data-ha-en="Browse games">{{ request()->cookie('hrz_locale') === 'en' ? ('Browse games') : ('Lihat katalog game') }}</a>
                @if ($hasHazu)
                    <img src="{{ asset($hazu) }}" alt="" width="597" height="768" decoding="async">
                @endif
            </section>
        @endif

        @if ($hasOrders)
            @php
                $modeNames = [
                    'production' => ['Transaksi utama', 'Live orders'],
                    'unclassified' => ['Mode pembayaran belum tercatat', 'Payment mode not recorded'],
                    'sandbox' => ['Simulasi (Sandbox)', 'Sandbox orders'],
                ];
                $metrics = [
                    'awaiting_payment' => ['Menunggu pembayaran', 'Awaiting payment'],
                    'paid' => ['Lunas, menunggu proses', 'Paid, awaiting processing'],
                    'processing' => ['Diproses', 'Processing'],
                    'completed' => ['Selesai', 'Completed'],
                    'on_review' => ['Sedang ditinjau', 'Under review'],
                    'other' => ['Status lainnya', 'Other statuses'],
                ];
            @endphp
            <details class="ha-summary">
                <summary><span data-ha-en="All-time order summary">{{ request()->cookie('hrz_locale') === 'en' ? ('All-time order summary') : ('Ringkasan semua transaksi') }}</span></summary>
                <div class="ha-modes">
                    @foreach ($summaryByMode as $mode => $counts)
                        @continue($counts['total'] === 0)
                        @php
                            $counts['other'] = $counts['total'] - array_sum(array_intersect_key($counts, $metrics));
                        @endphp
                        <section class="ha-ledger">
                            <h3 data-ha-en="{{ $modeNames[$mode][1] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($modeNames[$mode][1])) : (($modeNames[$mode][0])) }}</h3>
                            <dl>
                                @foreach ($metrics as $key => $label)
                                    @if ($counts[$key] > 0)
                                        <div><dt data-ha-en="{{ $label[1] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($label[1])) : (($label[0])) }}</dt><dd>{{ number_format($counts[$key], 0, ',', '.') }}</dd></div>
                                    @endif
                                @endforeach
                                <div class="ha-total"><dt data-ha-en="Total orders">{{ request()->cookie('hrz_locale') === 'en' ? ('Total orders') : ('Total pesanan') }}</dt><dd>{{ number_format($counts['total'], 0, ',', '.') }}</dd></div>
                            </dl>
                        </section>
                    @endforeach
                </div>
            </details>
        @endif
    </div>

    <aside class="ha-rail" aria-label="Akun game dan bantuan" data-ha-aria-en="Game accounts and help">
        <section aria-labelledby="haSaved">
            <h2 id="haSaved" data-ha-en="Saved game accounts">{{ request()->cookie('hrz_locale') === 'en' ? ('Saved game accounts') : ('Akun game tersimpan') }}</h2>
            @if ($savedAccounts)
                <ul class="ha-players" role="list">
                    @foreach ($savedAccounts as $account)
                        @php
                            $art = $coverFor($account['game_slug']);
                            $player = $account['label'] ?: $account['display_name'] ?: $account['username'];
                            $handle = $account['username'] ? '@'.ltrim($account['username'], '@') : 'ID '.$account['masked_id'];
                        @endphp
                        <li class="ha-player">
                            @if ($art)
                                <img class="ha-cover" src="{{ $art }}" alt="" width="42" height="42" loading="lazy" decoding="async">
                            @else
                                <span class="ha-cover" aria-hidden="true">{{ mb_strtoupper(mb_substr($account['game'] ?: 'G', 0, 1)) }}</span>
                            @endif
                            <div>
                                <strong><bdi>{{ $player ?: $handle }}</bdi></strong>
                                <p>
                                    <bdi>{{ $account['game'] ?: 'Game' }}</bdi>
                                    @if ($player && $player !== $account['username'])
                                        · <bdi>{{ $handle }}</bdi>
                                    @endif
                                </p>
                            </div>
                            @if ($account['is_favorite'])
                                <svg class="ha-star" width="16" height="16" viewBox="0 0 24 24" role="img">
                                    <title data-ha-en="Favorite">{{ request()->cookie('hrz_locale') === 'en' ? ('Favorite') : ('Favorit') }}</title>
                                    <path d="m12 2.5 2.96 6 6.62.96-4.79 4.67 1.13 6.59L12 17.6l-5.92 3.12 1.13-6.59-4.79-4.67 6.62-.96z"/>
                                </svg>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="ha-none" data-ha-en="You haven’t saved any game accounts yet.">{{ request()->cookie('hrz_locale') === 'en' ? ('You haven’t saved any game accounts yet.') : ('Belum ada akun game yang kamu simpan.') }}</p>
            @endif
            <a class="ha-link" href="{{ route('account.game-accounts') }}" data-ha-en="Manage game accounts">{{ request()->cookie('hrz_locale') === 'en' ? ('Manage game accounts') : ('Kelola akun game') }}</a>
        </section>
        <section @class(['ha-guest', 'ha-art' => $hasOrders && $hasHazu]) data-ha-guest aria-labelledby="haGuestTitle" hidden>
            <h2 id="haGuestTitle" data-ha-en="Ordered as a guest?">{{ request()->cookie('hrz_locale') === 'en' ? ('Ordered as a guest?') : ('Pesan tanpa login?') }}</h2>
            <p data-ha-en="Enter the order code to check its status.">{{ request()->cookie('hrz_locale') === 'en' ? ('Enter the order code to check its status.') : ('Gunakan kode pesanan untuk mengecek statusnya.') }}</p>
            <button type="button" class="ha-link" aria-haspopup="dialog" aria-controls="htOrder" data-ha-en="Track order">{{ request()->cookie('hrz_locale') === 'en' ? ('Track order') : ('Cek pesanan') }}</button>
            @if ($hasOrders && $hasHazu)
                <img src="{{ asset($hazu) }}" alt="" width="1280" height="1232" loading="lazy" decoding="async">
            @endif
        </section>
    </aside>
</div>
@endsection
