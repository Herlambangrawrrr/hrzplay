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
@endphp

<article @class(['ha-order', 'ha-featured' => $featured]) aria-labelledby="haGame-{{ $rowKey }}">
    @if ($featured)
        <div class="ha-due">
            <h2>
                <svg width="17" height="17" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="9.25"/><path d="M12 6.5V12l3.5 2"/>
                </svg>
                <span data-ha-en="{{ $payment[1] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($payment[1])) : (($payment[0])) }}</span>
            </h2>
            @if ($deadline)
                <span>
                    <span data-ha-en="Due">{{ request()->cookie('hrz_locale') === 'en' ? ('Due') : ('Batas bayar') }}</span>
                    <time datetime="{{ $deadline->toIso8601String() }}" data-ha-en="{{ $deadline->format('d M Y, H:i') }} WIB">{{ $deadline->copy()->locale('id')->translatedFormat('d M Y, H:i') }} WIB</time>
                </span>
            @elseif ($created)
                <span>
                    <span data-ha-en="Ordered">{{ request()->cookie('hrz_locale') === 'en' ? ('Ordered') : ('Dipesan') }}</span>
                    <time datetime="{{ $created->toIso8601String() }}" data-ha-en="{{ $created->format('d M Y, H:i') }} WIB">{{ $created->copy()->locale('id')->translatedFormat('d M Y, H:i') }} WIB</time>
                </span>
            @endif
        </div>
    @endif

    <div class="ha-purchase">
        @if ($art)
            <img class="ha-cover" src="{{ $art }}" width="48" height="48" alt="" decoding="async">
        @else
            <span class="ha-cover" aria-hidden="true">{{ mb_strtoupper(mb_substr($order['game'] ?: 'G', 0, 1)) }}</span>
        @endif
        <div class="ha-product">
            <h3 id="haGame-{{ $rowKey }}">
                @if (! $featured && $order['invoice_url'])
                    <a class="ha-invoice" href="{{ $order['invoice_url'] }}" aria-describedby="haAmount-{{ $rowKey }} haState-{{ $rowKey }} haCode-{{ $rowKey }}">
                        <span class="ha-sr" data-ha-en="View invoice for">{{ request()->cookie('hrz_locale') === 'en' ? ('View invoice for') : ('Lihat invoice') }}</span>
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
                        <span data-ha-en="+{{ $more }} more">{{ request()->cookie('hrz_locale') === 'en' ? ('+' . ($more) . ' more') : ('+' . ($more) . ' lainnya') }}</span>
                    @endif
                </p>
            @endif
        </div>
        <strong class="ha-amount" id="haAmount-{{ $rowKey }}">{{ $amount }}</strong>
        @if (! $featured)
            <p class="ha-state" id="haState-{{ $rowKey }}">
                <span class="ha-{{ $payment[2] }}" data-ha-en="{{ $payment[1] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($payment[1])) : (($payment[0])) }}</span>
                @if ($fulfilment)
                    <span aria-hidden="true">·</span>
                    <span class="ha-{{ $fulfilment[2] }}" data-ha-en="{{ $fulfilment[1] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($fulfilment[1])) : (($fulfilment[0])) }}</span>
                @endif
            </p>
        @endif
    </div>

    <div class="ha-reference">
        @if ($created && ! $featured)
            <time datetime="{{ $created->toIso8601String() }}" data-ha-en="{{ $created->format('d M Y, H:i') }} WIB">{{ $created->copy()->locale('id')->translatedFormat('d M Y, H:i') }} WIB</time>
        @endif
        <span class="ha-code">
            <bdi id="haCode-{{ $rowKey }}" data-ha-code>{{ $order['code'] }}</bdi>
            <button type="button" class="ha-copy" data-ha-copy aria-describedby="haCode-{{ $rowKey }}" hidden>Salin</button>
            <span class="ha-copy-help" role="status" aria-atomic="true"></span>
        </span>
        @if (($featured || ($showInvoice ?? false)) && $order['invoice_url'])
            <a class="ha-primary" href="{{ $order['invoice_url'] }}" aria-describedby="haGame-{{ $rowKey }} haAmount-{{ $rowKey }}" data-ha-en="View invoice">{{ request()->cookie('hrz_locale') === 'en' ? ('View invoice') : ('Lihat invoice') }}</a>
        @endif
    </div>
</article>
