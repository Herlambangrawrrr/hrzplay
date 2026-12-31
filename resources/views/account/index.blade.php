@extends('account.layout')

@section('title', __('shared.my_account').' — HRZPLAY')
@section('description', __('account.overview_description'))

@section('account.content')
@php
    $hasOrders = $priorityOrder || ! empty($recentOrders);
    $joined = $customer['joined'];
    $hazu = $hasOrders ? 'assets/images/home/hazu-customer-support.webp' : 'assets/images/home/hazu-sambutan.webp';
    $hasHazu = is_file(public_path($hazu));
    // Ikon katalog untuk pesanan dan akun tersimpan. Slug lain tetap divalidasi.
    $coverFor = static function (?string $slug): ?string {
        static $covers = [];
        if (! $slug || ! preg_match('/\A[a-z0-9-]+\z/', $slug)) {
            return null;
        }
        if (! array_key_exists($slug, $covers)) {
            $icon = match ($slug) {
                'roblox' => 'roblox-blue',
                'call-of-duty-mobile' => 'call-of-duty',
                default => $slug,
            };
            $path = 'assets/icon/'.$icon.'.webp';
            if (! is_file(public_path($path))) {
                $path = 'assets/images/games/'.$slug.'.webp';
            }
            $covers[$slug] = is_file(public_path($path)) ? asset($path) : null;
        }

        return $covers[$slug];
    };
@endphp

<header class="ha-profile">
    <span class="ha-initials" aria-hidden="true">{{ $customer['initials'] }}</span>
    <div class="ha-identity">
        <div class="ha-name">
            <h1 id="haTitle"><bdi>{{ $customer['name'] }}</bdi></h1>
            <a class="ha-edit" href="{{ route('account.profile') }}#hp-personal">
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
                    <path d="m15 5 4 4M4 20l5-1L20 8a2.83 2.83 0 0 0-4-4L5 15z"/>
                </svg>
                <span class="ha-sr" data-ha-id="{{ __('account.edit_profile', [], 'id') }}" data-ha-en="{{ __('account.edit_profile', [], 'en') }}">{{ __('account.edit_profile') }}</span>
            </a>
        </div>
        <div class="ha-email">
            <bdi data-ha-masked>{{ $customer['masked_email'] }}</bdi>
            <bdi id="haEmail" hidden>{{ $customer['email'] }}</bdi>
            <button type="button" data-ha-reveal aria-controls="haEmail" aria-pressed="false"
                aria-label="{{ __('account.show_email') }}" data-ha-aria-en="{{ __('account.show_email', [], 'en') }}" hidden>
                <svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18">
                    <path d="M2 12c2-4.4 5.4-7 10-7s8 2.6 10 7c-2 4.4-5.4 7-10 7s-8-2.6-10-7Z"/>
                    <circle cx="12" cy="12" r="3.2"/>
                    <path class="ha-slash" d="M3 3l18 18"/>
                </svg>
            </button>
        </div>
        <noscript><details><summary>{{ __('account.show_email') }}</summary><bdi>{{ $customer['email'] }}</bdi></details></noscript>
    </div>
    <div class="ha-profile-side">
        <div class="ha-membership">
            @if ($customer['email_verified'])
                <span class="ha-verified">
                    <svg width="16" height="16" viewBox="0 0 20 20" aria-hidden="true">
                        <circle cx="10" cy="10" r="8"/><path d="m6.5 10 2.3 2.4 4.8-5"/>
                    </svg>
                    <span data-ha-id="{{ __('account.email_verified', [], 'id') }}" data-ha-en="{{ __('account.email_verified', [], 'en') }}">{{ __('account.email_verified') }}</span>
                </span>
            @else
                <span class="ha-wait" data-ha-id="{{ __('account.email_not_verified', [], 'id') }}" data-ha-en="{{ __('account.email_not_verified', [], 'en') }}">{{ __('account.email_not_verified') }}</span>
            @endif
            @if ($joined)
                @php
                    $joinedId = __('account.member_since', ['month' => $joined->copy()->locale('id')->translatedFormat('F Y')], 'id');
                    $joinedEn = __('account.member_since', ['month' => $joined->format('F Y')], 'en');
                @endphp
                <time datetime="{{ $joined->format('Y-m') }}" data-ha-id="{{ $joinedId }}" data-ha-en="{{ $joinedEn }}">{{ app()->isLocale('en') ? $joinedEn : $joinedId }}</time>
            @endif
        </div>
        <a @class(['ha-primary', 'ha-secondary' => ! empty($priorityOrder['invoice_url'])])
            href="{{ route('games.index') }}" data-ha-id="{{ __('account.top_up_a_game', [], 'id') }}" data-ha-en="{{ __('account.top_up_a_game', [], 'en') }}">{{ __('account.top_up_a_game') }}</a>
    </div>
</header>

<div class="ha-grid">
    <div class="ha-stream">
        @if ($priorityOrder)
            @include('account.partials.order', ['order' => $priorityOrder, 'featured' => true, 'rowKey' => 'focus'])
        @endif

        @if ($recentOrders)
            <section aria-labelledby="haTransactions">
                <div class="ha-section-head">
                    <h2 id="haTransactions" data-ha-id="{{ __('account.recent_orders', [], 'id') }}" data-ha-en="{{ __('account.recent_orders', [], 'en') }}">{{ __('account.recent_orders') }}</h2>
                    <a class="ha-link" href="{{ route('account.transactions') }}" aria-describedby="haTransactions"
                        data-ha-id="{{ __('account.view_all_orders', [], 'id') }}" data-ha-en="{{ __('account.view_all_orders', [], 'en') }}">{{ __('account.view_all_orders') }}</a>
                </div>
                <ul class="ha-recent" role="list">
                    @foreach ($recentOrders as $order)
                        <li>
                            @include('account.partials.order', ['order' => $order, 'featured' => false, 'rowKey' => 'recent-'.$loop->index])
                        </li>
                    @endforeach
                </ul>
            </section>
        @elseif ($priorityOrder)
            <a class="ha-link ha-history-link" href="{{ route('account.transactions') }}"
                data-ha-id="{{ __('account.transaction_history', [], 'id') }}" data-ha-en="{{ __('account.transaction_history', [], 'en') }}">{{ __('account.transaction_history') }}</a>
        @else
            <section @class(['ha-welcome', 'ha-art' => $hasHazu]) aria-labelledby="haWelcome">
                <h2 id="haWelcome" data-ha-id="{{ __('account.no_transactions_yet', [], 'id') }}" data-ha-en="{{ __('account.no_transactions_yet', [], 'en') }}">{{ __('account.no_transactions_yet') }}</h2>
                <p data-ha-id="{{ __('account.pick_a_game_to_get_started_orders_placed_while_signed_in_will_appear_here', [], 'id') }}" data-ha-en="{{ __('account.pick_a_game_to_get_started_orders_placed_while_signed_in_will_appear_here', [], 'en') }}">{{ __('account.pick_a_game_to_get_started_orders_placed_while_signed_in_will_appear_here') }}</p>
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
                <summary><span data-ha-id="{{ __('account.all_time_order_summary', [], 'id') }}" data-ha-en="{{ __('account.all_time_order_summary', [], 'en') }}">{{ __('account.all_time_order_summary') }}</span></summary>
                <div class="ha-modes">
                    @foreach ($summaryByMode as $mode => $counts)
                        @continue($counts['total'] === 0)
                        @php
                            $counts['other'] = $counts['total'] - array_sum(array_intersect_key($counts, $metrics));
                        @endphp
                        <section class="ha-ledger">
                            <h3 data-ha-id="{{ $modeNames[$mode][0] }}" data-ha-en="{{ $modeNames[$mode][1] }}">{{ $modeNames[$mode][app()->isLocale('en') ? 1 : 0] }}</h3>
                            <dl>
                                @foreach ($metrics as $key => $label)
                                    @if ($counts[$key] > 0)
                                        <div>
                                            <dt data-ha-id="{{ $label[0] }}" data-ha-en="{{ $label[1] }}">{{ $label[app()->isLocale('en') ? 1 : 0] }}</dt>
                                            <dd>{{ number_format($counts[$key], 0, ',', '.') }}</dd>
                                        </div>
                                    @endif
                                @endforeach
                                <div class="ha-total"><dt data-ha-id="{{ __('account.total_orders', [], 'id') }}" data-ha-en="{{ __('account.total_orders', [], 'en') }}">{{ __('account.total_orders') }}</dt><dd>{{ number_format($counts['total'], 0, ',', '.') }}</dd></div>
                            </dl>
                        </section>
                    @endforeach
                </div>
            </details>
        @endif
    </div>

    <aside class="ha-rail" aria-label="{{ __('account.accounts_and_help') }}" data-ha-aria-en="{{ __('account.accounts_and_help', [], 'en') }}">
        <section aria-labelledby="haSaved">
            <div class="ha-section-head">
                <h2 id="haSaved" data-ha-id="{{ __('account.saved_game_accounts', [], 'id') }}" data-ha-en="{{ __('account.saved_game_accounts', [], 'en') }}">{{ __('account.saved_game_accounts') }}</h2>
                <a class="ha-link" href="{{ route('account.game-accounts') }}" aria-describedby="haSaved"
                    data-ha-id="{{ __('account.manage', [], 'id') }}" data-ha-en="{{ __('account.manage', [], 'en') }}">{{ __('account.manage') }}</a>
            </div>
            @if ($savedAccounts)
                <ul class="ha-players" role="list">
                    @foreach ($savedAccounts as $account)
                        @php
                            $art = $coverFor($account['game_slug']);
                            $handle = $account['username'] ? '@'.ltrim($account['username'], '@') : 'ID '.$account['masked_id'];
                            $player = $account['label'] ?: $account['display_name'] ?: $handle;
                        @endphp
                        <li class="ha-player">
                            @if ($art)
                                <img class="ha-cover" src="{{ $art }}" alt="" width="44" height="44" loading="lazy" decoding="async">
                            @else
                                <span class="ha-cover" aria-hidden="true">{{ mb_strtoupper(mb_substr($account['game'] ?: 'G', 0, 1)) }}</span>
                            @endif
                            <div>
                                <strong><bdi>{{ $player }}</bdi></strong>
                                <p>
                                    <bdi>{{ $account['game'] ?: 'Game' }}</bdi>
                                    @if ($player !== $handle)
                                        · <bdi>{{ $handle }}</bdi>
                                    @endif
                                </p>
                            </div>
                            @if ($account['is_favorite'])
                                <svg class="ha-star" width="16" height="16" viewBox="0 0 24 24" role="img">
                                    <title data-ha-id="{{ __('account.favorite', [], 'id') }}" data-ha-en="{{ __('account.favorite', [], 'en') }}">{{ __('account.favorite') }}</title>
                                    <path d="m12 2.5 2.96 6 6.62.96-4.79 4.67 1.13 6.59L12 17.6l-5.92 3.12 1.13-6.59-4.79-4.67 6.62-.96z"/>
                                </svg>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="ha-none" data-ha-id="{{ __('account.you_haven_t_saved_any_game_accounts_yet', [], 'id') }}" data-ha-en="{{ __('account.you_haven_t_saved_any_game_accounts_yet', [], 'en') }}">{{ __('account.you_haven_t_saved_any_game_accounts_yet') }}</p>
            @endif
        </section>
        <section @class(['ha-guest', 'ha-art' => $hasOrders && $hasHazu]) data-ha-guest aria-labelledby="haGuestTitle" hidden>
            <h2 id="haGuestTitle" data-ha-id="{{ __('account.ordered_as_a_guest', [], 'id') }}" data-ha-en="{{ __('account.ordered_as_a_guest', [], 'en') }}">{{ __('account.ordered_as_a_guest') }}</h2>
            <p data-ha-id="{{ __('account.enter_the_order_code_to_check_its_status', [], 'id') }}" data-ha-en="{{ __('account.enter_the_order_code_to_check_its_status', [], 'en') }}">{{ __('account.enter_the_order_code_to_check_its_status') }}</p>
            <button type="button" class="ha-link" aria-haspopup="dialog" aria-controls="htOrder" data-ha-id="{{ __('account.track_order', [], 'id') }}" data-ha-en="{{ __('account.track_order', [], 'en') }}">{{ __('account.track_order') }}</button>
            @if ($hasOrders && $hasHazu)
                <img src="{{ asset($hazu) }}" alt="" width="1280" height="1232" loading="lazy" decoding="async">
            @endif
        </section>
    </aside>
</div>
@endsection
