{{-- Satu komponen untuk tagihan utama dan transaksi terbaru. --}}
@php
    $art = $coverFor($order['game_slug']);
    $first = $order['items'][0] ?? null;
    $more = count($order['items']) - 1;
    $created = $order['created_at'];
    $deadline = $order['expires_at'];
    $held = $order['on_review'];
    $payment = match (true) {
        $held => ['Pembayaran ditinjau', 'Payment under review', 'wait'],
        $order['state'] === 'expired' => ['Kedaluwarsa', 'Expired', 'muted'],
        $order['state'] === 'check' => ['Cek pembayaran', 'Check payment', 'muted'],
        $order['payment_status'] === 'refunded' => ['Dana dikembalikan', 'Refunded', 'muted'],
        $order['payment_status'] === 'failed' => ['Pembayaran gagal', 'Payment failed', 'alert'],
        $order['payment_status'] === 'paid' => ['Lunas', 'Paid', 'ok'],
        $order['state'] === 'awaiting_payment' => ['Menunggu pembayaran', 'Awaiting payment', 'wait'],
        $order['payment_status'] === 'unpaid' => ['Belum dibayar', 'Unpaid', 'muted'],
        default => ['Cek pembayaran', 'Check payment', 'muted'],
    };
    $fulfilment = match ($order['status']) {
        'completed' => ['Selesai', 'Completed', 'ok'],
        'processing' => ['Diproses', 'Processing', 'ice'],
        'cancelled' => ['Dibatalkan', 'Cancelled', 'muted'],
        'failed' => ['Pesanan gagal', 'Order failed', 'alert'],
        'pending' => $order['state'] === 'paid' ? ['Menunggu proses', 'Awaiting processing', 'ice'] : null,
        default => null,
    };
    $amount = 'Rp'.number_format($order['total_amount'], 0, ',', '.');
    $date = $featured ? ($deadline ?? $created) : $created;
    if ($date) {
        $dateId = $date->copy()->locale('id')->translatedFormat('d M Y, H:i').' WIB';
        $dateEn = $date->format('d M Y, H:i').' WIB';
    }
    $localeIndex = app()->isLocale('en') ? 1 : 0;
@endphp

<article @class([
    'ha-order',
    'ha-featured' => $featured,
    'ha-wide-amount' => strlen($amount) > strlen('Rp9.999.999'),
]) aria-labelledby="haGame-{{ $rowKey }}">
    @if ($featured)
        <div class="ha-due">
            <h2>
                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="9.25"/><path d="M12 6.5V12l3.5 2"/>
                </svg>
                <span data-ha-id="{{ $payment[0] }}" data-ha-en="{{ $payment[1] }}">{{ $payment[$localeIndex] }}</span>
            </h2>
            @if ($date)
                @php($dateLabel = $deadline ? 'account.due' : 'account.ordered')
                <span>
                    <span data-ha-id="{{ __($dateLabel, [], 'id') }}" data-ha-en="{{ __($dateLabel, [], 'en') }}">{{ __($dateLabel) }}</span>
                    <time datetime="{{ $date->toIso8601String() }}" data-ha-id="{{ $dateId }}" data-ha-en="{{ $dateEn }}">{{ $localeIndex ? $dateEn : $dateId }}</time>
                </span>
            @endif
        </div>
    @endif

    @if ($art)
        <img class="ha-cover" src="{{ $art }}" width="48" height="48" alt="" decoding="async">
    @else
        <span class="ha-cover" aria-hidden="true">{{ mb_strtoupper(mb_substr($order['game'] ?: 'G', 0, 1)) }}</span>
    @endif
    <div class="ha-product">
        <h3 id="haGame-{{ $rowKey }}">
            @if (! $featured && $order['invoice_url'])
                <a class="ha-invoice" href="{{ $order['invoice_url'] }}" aria-describedby="haAmount-{{ $rowKey }} haState-{{ $rowKey }} haCode-{{ $rowKey }}">
                    <span class="ha-sr" data-ha-id="{{ __('account.view_invoice_for', [], 'id') }}" data-ha-en="{{ __('account.view_invoice_for', [], 'en') }}">{{ __('account.view_invoice_for') }}</span>
                    <bdi>{{ $order['game'] ?: 'Game' }}</bdi>
                </a>
            @else
                <bdi>{{ $order['game'] ?: 'Game' }}</bdi>
            @endif
            @if ($order['payment_mode'] === 'sandbox')
                <span class="ha-sandbox">Sandbox</span>
            @endif
        </h3>
        @if ($first)
            <p>
                <bdi>{{ $first['name'] }}</bdi>
                @if ($first['quantity'] > 1)
                    × {{ $first['quantity'] }}
                @endif
                @if ($more > 0)
                    <span data-ha-id="{{ __('account.more_items', ['count' => $more], 'id') }}"
                        data-ha-en="{{ __('account.more_items', ['count' => $more], 'en') }}">{{ __('account.more_items', ['count' => $more]) }}</span>
                @endif
            </p>
        @endif
    </div>
    <strong class="ha-amount" id="haAmount-{{ $rowKey }}">{{ $amount }}</strong>
    @if (! $featured)
        <div class="ha-order-meta">
            <p class="ha-state" id="haState-{{ $rowKey }}">
                <span class="ha-{{ $payment[2] }}" data-ha-id="{{ $payment[0] }}" data-ha-en="{{ $payment[1] }}">{{ $payment[$localeIndex] }}</span>
                @if ($fulfilment)
                    <span aria-hidden="true">·</span>
                    <span class="ha-{{ $fulfilment[2] }}" data-ha-id="{{ $fulfilment[0] }}" data-ha-en="{{ $fulfilment[1] }}">{{ $fulfilment[$localeIndex] }}</span>
                @endif
            </p>
            @if ($date)
                <time datetime="{{ $date->toIso8601String() }}" data-ha-id="{{ $dateId }}" data-ha-en="{{ $dateEn }}">{{ $localeIndex ? $dateEn : $dateId }}</time>
            @else
                <span data-ha-id="{{ __('account.date_unavailable', [], 'id') }}" data-ha-en="{{ __('account.date_unavailable', [], 'en') }}">{{ __('account.date_unavailable') }}</span>
            @endif
        </div>
    @endif

    <span class="ha-code">
        <bdi id="haCode-{{ $rowKey }}" data-ha-code>{{ $order['code'] }}</bdi>
        <button type="button" class="ha-copy" data-ha-copy aria-describedby="haCode-{{ $rowKey }}" hidden>{{ __('account.copy') }}</button>
        <span class="ha-copy-help" role="status" aria-atomic="true"></span>
    </span>
    @if ($featured && $order['invoice_url'])
        <a class="ha-primary" href="{{ $order['invoice_url'] }}" aria-describedby="haGame-{{ $rowKey }} haAmount-{{ $rowKey }}"
            data-ha-id="{{ __('account.view_invoice', [], 'id') }}" data-ha-en="{{ __('account.view_invoice', [], 'en') }}">{{ __('account.view_invoice') }}</a>
    @endif
</article>
