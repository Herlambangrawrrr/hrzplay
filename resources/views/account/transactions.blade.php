@extends('account.layout')
@section('title', 'Riwayat transaksi — HRZPLAY')
@section('account.titleEn', 'Transaction history — HRZPLAY')
@section('account.breadcrumb', 'Riwayat transaksi')
@push('styles')
<link rel="stylesheet"
    href="{{ asset('assets/account/transactions.css') }}?v=3.3.7.7">
@endpush

@push('scripts')
<script
    src="{{ asset('assets/account/transactions.js') }}?v=3.3.7.7"
    defer>
</script>
@endpush
@section('account.content')
@php
    $coverFor = static function (?string $slug): ?string {
        if (!$slug || !preg_match('/\A[a-z0-9-]+\z/', $slug)) return null;
        $path = 'assets/images/games/'.$slug.'.webp';
        return is_file(public_path($path)) ? asset($path) : null;
    };
    $months = $transactions->getCollection()->groupBy(fn ($order) => $order['created_at']?->format('Y-m') ?? 'unknown');
@endphp
<section class="ha-history">
    <header class="ha-history-head">
    <div>
        <h1 id="haTitle" data-ha-en="Transaction history">{{ request()->cookie('hrz_locale') === 'en' ? ('Transaction history') : ('Riwayat transaksi') }}</h1>

        <p data-ha-en="Track and manage your orders.">{{ request()->cookie('hrz_locale') === 'en' ? ('Track and manage your orders.') : ('Pantau seluruh pesananmu.') }}</p>
    </div>
</header>
    @php
    $filterActive = $q !== ''
        || $status !== 'all'
        || $period !== 'all';

    $statusLabels = [
        'all' => ['Semua', 'All'],
        'awaiting_payment' => ['Belum bayar', 'Unpaid'],
        'paid' => ['Lunas', 'Paid'],
        'processing' => ['Diproses', 'Processing'],
        'completed' => ['Selesai', 'Completed'],
        'on_review' => ['Ditinjau', 'Under review'],
        'refunded' => ['Dikembalikan', 'Refunded'],
        'cancelled' => ['Dibatalkan', 'Cancelled'],
        'failed' => ['Pesanan gagal', 'Order failed'],
        'payment_failed' => ['Pembayaran gagal', 'Payment failed'],
        'expired' => ['Kedaluwarsa', 'Expired'],
        'check' => ['Cek pembayaran', 'Check payment'],
    ];

    $periodLabels = [
        'all' => ['Semua waktu', 'All time'],
        '7' => ['7 hari terakhir', 'Last 7 days'],
        '30' => ['30 hari terakhir', 'Last 30 days'],
        '90' => ['90 hari terakhir', 'Last 90 days'],
    ];
@endphp

<form class="ha-history-filter"
    method="GET"
    action="{{ route('account.transactions') }}"
    data-ha-history-filter>

    <div class="ha-filter-toolbar">

        <div class="ha-filter-search">
            <svg width="20" height="20"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round"
                aria-hidden="true">
                <circle cx="11" cy="11" r="7"/>
                <path d="m16 16 4 4"/>
            </svg>

            <input
                name="q"
                type="search"
                maxlength="100"
                value="{{ $q }}"
                placeholder="Cari kode pesanan, game, produk"
                data-placeholder-en="Search order code, game, product"
                aria-label="Cari transaksi"
                data-ha-aria-en="Search transactions"
                autocomplete="off">

            <button type="button"
                class="ha-search-clear"
                data-ha-search-clear
                aria-label="Hapus pencarian"
                data-ha-aria-en="Clear search"
                hidden>
                <svg width="16" height="16"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    aria-hidden="true">
                    <path d="m6 6 12 12M18 6 6 18"/>
                </svg>
            </button>
        </div>

        <div class="ha-filter-period">
            <svg width="18" height="18"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round"
                aria-hidden="true">
                <rect x="3" y="5" width="18" height="16" rx="2"/>
                <path d="M16 3v4M8 3v4M3 10h18"/>
            </svg>

            <select name="period"
                aria-label="Periode transaksi"
                data-ha-aria-en="Transaction period">

                @foreach($periodLabels as $key => $labels)
                    <option value="{{ $key }}"
                        data-ha-en="{{ $labels[1] }}"
                        @selected((string) $period === (string) $key)>{{ request()->cookie('hrz_locale') === 'en' ? (($labels[1])) : (($labels[0])) }}</option>
                @endforeach

            </select>
        </div>

        <button class="ha-primary ha-filter-apply"
            type="submit"
            data-ha-en="Apply">{{ request()->cookie('hrz_locale') === 'en' ? ('Apply') : ('Terapkan') }}</button>

    </div>

    @php
    $primaryStates = [
        'all',
        'awaiting_payment',
        'paid',
        'processing',
        'completed',
    ];

    $secondaryStates = array_diff(
        array_keys($states),
        $primaryStates
    );

    $secondaryActive = in_array(
        $status,
        $secondaryStates,
        true
    );
@endphp

<fieldset class="ha-status-tabs">

    <legend class="ha-filter-sr-only"
        data-ha-en="Transaction status">{{ request()->cookie('hrz_locale') === 'en' ? ('Transaction status') : ('Status transaksi') }}</legend>

    <div class="ha-status-primary">

        @foreach($primaryStates as $key)
            @continue(!array_key_exists($key, $states))

            @php
                $labels = $statusLabels[$key]
                    ?? [$states[$key], $states[$key]];
            @endphp

            <label class="ha-status-tab">
                <input
                    type="radio"
                    name="status"
                    value="{{ $key }}"
                    @checked($status === $key)>

                <span data-ha-en="{{ $labels[1] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($labels[1])) : (($labels[0])) }}</span>
            </label>
        @endforeach

    </div>

    @if(count($secondaryStates))
        <details class="ha-status-more
            {{ $secondaryActive ? 'is-active' : '' }}"
            data-ha-status-more>

            <summary class="ha-status-more-trigger">

                <svg width="17" height="17"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"
                    stroke-linecap="round"
                    aria-hidden="true">

                    <path d="M4 7h16M4 17h16"/>
                    <circle cx="9" cy="7" r="2.5"
                        fill="currentColor" stroke="none"/>
                    <circle cx="15" cy="17" r="2.5"
                        fill="currentColor" stroke="none"/>
                </svg>

                @if($secondaryActive)
                    <span data-ha-en="{{ $statusLabels[$status][1] ?? $states[$status] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($statusLabels[$status][1] ?? $states[$status])) : (($statusLabels[$status][0] ?? $states[$status])) }}</span>
                @else
                    <span data-ha-en="More statuses">{{ request()->cookie('hrz_locale') === 'en' ? ('More statuses') : ('Status lainnya') }}</span>
                @endif

            </summary>

            <div class="ha-status-menu">

                @foreach($secondaryStates as $key)

                    @php
                        $labels = $statusLabels[$key]
                            ?? [$states[$key], $states[$key]];
                    @endphp

                    <label class="ha-status-option">

                        <input
                            type="radio"
                            name="status"
                            value="{{ $key }}"
                            @checked($status === $key)>

                        <span data-ha-en="{{ $labels[1] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($labels[1])) : (($labels[0])) }}</span>

                        <svg class="ha-status-check"
                            width="16" height="16"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true">
                            <path d="m5 12 4 4 10-10"/>
                        </svg>

                    </label>

                @endforeach

            </div>

        </details>
    @endif

</fieldset>

    <div class="ha-filter-meta">
        <p class="ha-history-count">
            {{ $transactions->total() }}
            <span data-ha-en="transactions found">{{ request()->cookie('hrz_locale') === 'en' ? ('transactions found') : ('transaksi ditemukan') }}</span>
        </p>

        @if($filterActive)
            <a class="ha-filter-reset"
                href="{{ route('account.transactions') }}"
                data-ha-en="Reset filters">{{ request()->cookie('hrz_locale') === 'en' ? ('Reset filters') : ('Reset filter') }}</a>
        @endif
    </div>

</form>
    <div class="ha-history-results" data-ha-history-results>
    @forelse($months as $month=>$rows)
        <section class="ha-history-month">
            <h2>{{ $rows->first()['created_at']?->copy()->locale('id')->translatedFormat('F Y') ?? 'Tanggal tidak tersedia' }}</h2>
            <ul class="ha-orders" role="list">
                @foreach($rows as $order)
                    <li>@include('account.partials.transaction-row', ['order'=>$order,'rowKey'=>'history-'.$month.'-'.$loop->index])</li>
                @endforeach
            </ul>
        </section>
    @empty
        <div class="ha-history-empty">
            @if($filterActive || $transactions->total() > 0)
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5M8 8l5 5m0-5-5 5"/></svg>
                <h2 data-ha-en="No transactions found">{{ request()->cookie('hrz_locale') === 'en' ? ('No transactions found') : ('Transaksi tidak ditemukan') }}</h2>
                <p data-ha-en="Try another search or filter.">{{ request()->cookie('hrz_locale') === 'en' ? ('Try another search or filter.') : ('Coba kata kunci atau filter yang berbeda.') }}</p>
                <a class="ha-empty-action" href="{{ route('account.transactions') }}" data-ha-en="Reset filters">{{ request()->cookie('hrz_locale') === 'en' ? ('Reset filters') : ('Reset filter') }}</a>
            @else
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 3l3 2 4-2 4 2 3-2v18l-3-2-4 2-4-2-3 2zM9 9h6M9 13h6"/></svg>
                <h2 data-ha-en="No transactions yet">{{ request()->cookie('hrz_locale') === 'en' ? ('No transactions yet') : ('Belum ada transaksi') }}</h2>
                <p data-ha-en="Your orders will appear here.">{{ request()->cookie('hrz_locale') === 'en' ? ('Your orders will appear here.') : ('Pesanan yang kamu buat akan muncul di sini.') }}</p>
                <a class="ha-empty-action ha-empty-primary" href="{{ route('games.index') }}" data-ha-en="Explore games">{{ request()->cookie('hrz_locale') === 'en' ? ('Explore games') : ('Jelajahi game') }}</a>
            @endif
        </div>
    @endforelse
    @if($transactions->hasPages())
        <nav class="ha-history-pages" aria-label="Halaman transaksi">
            @if($transactions->previousPageUrl())<a href="{{ $transactions->previousPageUrl() }}">Sebelumnya</a>@endif
            <span>Halaman {{ $transactions->currentPage() }} / {{ $transactions->lastPage() }}</span>
            @if($transactions->nextPageUrl())<a href="{{ $transactions->nextPageUrl() }}">Berikutnya</a>@endif
        </nav>
    @endif
    </div>
    <div class="ha-history-loading" data-ha-history-loading hidden>
        <p role="status" data-ha-en="Loading transactions…">{{ request()->cookie('hrz_locale') === 'en' ? ('Loading transactions…') : ('Memuat transaksi…') }}</p>
        <div aria-hidden="true">
            @for($i = 0; $i < 3; $i++)
                <div class="ha-skeleton-row">
                    <div class="ha-skeleton-line"><i></i><i></i></div>
                    <div class="ha-skeleton-main"><i></i><div><i></i><i></i></div><i></i></div>
                    <div class="ha-skeleton-line"><i></i><i></i></div>
                </div>
            @endfor
        </div>
    </div>
    <p class="ha-history-guest">Pesanan tanpa login? Gunakan fitur Cek pesanan di topbar untuk mengakses invoice tamu.</p>
</section>
@endsection
