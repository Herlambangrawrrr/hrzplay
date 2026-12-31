@php
    $art = $coverFor($order['game_slug']);
    $first = $order['items'][0] ?? null;
    $more = count($order['items']) - 1;
    $created = $order['created_at'];
    $state = match ($order['state']) {
        'awaiting_payment' => ['Belum bayar', 'Unpaid', 'wait'],
        'paid' => ['Lunas', 'Paid', 'ok'],
        'processing' => ['Diproses', 'Processing', 'ice'],
        'completed' => ['Selesai', 'Completed', 'ok'],
        'on_review' => ['Ditinjau', 'Under review', 'wait'],
        'refunded' => ['Dikembalikan', 'Refunded', 'muted'],
        'cancelled' => ['Dibatalkan', 'Cancelled', 'muted'],
        'failed' => ['Pesanan gagal', 'Order failed', 'alert'],
        'payment_failed' => ['Pembayaran gagal', 'Payment failed', 'alert'],
        'expired' => ['Kedaluwarsa', 'Expired', 'muted'],
        default => ['Cek pembayaran', 'Check payment', 'muted'],
    };
@endphp
<article class="ha-tx-row" aria-labelledby="haGame-{{ $rowKey }}">
    <div class="ha-tx-main">
        @if ($art)
            <img class="ha-cover" src="{{ $art }}" width="48" height="48" alt="" loading="lazy" decoding="async">
        @else
            <span class="ha-cover" aria-hidden="true">{{ mb_strtoupper(mb_substr($order['game'] ?: 'G', 0, 1)) }}</span>
        @endif
        <div class="ha-tx-product">
            <h3 id="haGame-{{ $rowKey }}"><bdi>{{ $order['game'] ?: 'Game' }}</bdi></h3>
            <div class="ha-tx-detail">
                @if ($first)
                    <p><bdi>{{ $first['name'] }}</bdi>@if ($first['quantity'] > 1) × {{ $first['quantity'] }} @endif
                    @if ($more > 0)<span data-ha-en="+{{ $more }} more">{{ request()->cookie('hrz_locale') === 'en' ? ('+' . ($more) . ' more') : ('+' . ($more) . ' lainnya') }}</span>@endif</p>
                @endif
                @if ($order['payment_mode'] === 'sandbox')<span class="ha-sandbox">Sandbox</span>@endif
            </div>
        </div>
        <strong @class(['ha-tx-amount', 'ha-tx-wide' => $order['total_amount'] >= 10000000]) id="haAmount-{{ $rowKey }}">Rp{{ number_format($order['total_amount'], 0, ',', '.') }}</strong>
    </div>
    <div class="ha-tx-meta">
        @if ($created)
            <time datetime="{{ $created->toIso8601String() }}" data-ha-en="{{ $created->format('d M Y, H:i') }} WIB">{{ $created->copy()->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WIB</time>
        @else
            <span class="ha-tx-date" data-ha-en="Date unavailable">{{ __('account.date_unavailable') }}</span>
        @endif
        <span class="ha-tx-status ha-{{ $state[2] }}"><span data-ha-en="{{ $state[1] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($state[1])) : (($state[0])) }}</span></span>
    </div>
    <div class="ha-tx-footer">
        <span class="ha-code">
            <bdi id="haCode-{{ $rowKey }}" data-ha-code>{{ $order['code'] }}</bdi>
            <button type="button" class="ha-copy" data-ha-copy aria-describedby="haCode-{{ $rowKey }}" hidden>{{ __('account.copy') }}</button>
            <span class="ha-copy-help" role="status" aria-atomic="true"></span>
        </span>
        @if ($order['invoice_url'])
            <a class="ha-tx-action" href="{{ $order['invoice_url'] }}" aria-describedby="haGame-{{ $rowKey }} haAmount-{{ $rowKey }} haCode-{{ $rowKey }}" data-ha-en="View invoice">{{ __('account.view_invoice') }}</a>
        @endif
    </div>
</article>
