@push('styles')
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <link rel="stylesheet" href="{{ asset('assets/invoice/receipt.css') }}?v=3.7.3-rc1">
@endpush
@push('scripts')
    <script src="{{ asset('assets/invoice/receipt.js') }}?v=3.3.7.9" defer></script>
@endpush
@php
    $money = static fn (int $value): string => 'Rp'.number_format($value, 0, ',', '.');
    $when = static fn ($value): string => $value->format('d/m/Y, H:i').' WIB';
    $hasHistory = auth('web')->user()?->role === 'customer' && $order->user_id !== null;
    $feedback = $bill->roblox ? null : (session('error') ?? session('success'));
    $adjustment = $bill->subtotal === null ? 0 : $bill->total - $bill->subtotal;
@endphp
<main id="hrzInvoice" aria-labelledby="hi-title" data-state="{{ $bill->state }}">
    <nav class="hi-crumb" aria-label="Lokasi halaman" data-hi-label="Breadcrumb">
        <a href="{{ route('home') }}" data-hi-en="Home">Beranda</a>
        <span aria-hidden="true">/</span>
        @if ($hasHistory)
            <a href="{{ route('account.transactions') }}" data-hi-en="Transaction history">Riwayat transaksi</a>
        @else
            <a href="{{ route('games.index') }}" data-hi-en="Games">Katalog game</a>
        @endif
        <span aria-hidden="true">/</span>
        <span aria-current="page" data-hi-en="Order details">Detail pesanan</span>
    </nav>

    <div class="hi-identity">
        <div class="hi-title-line">
            <h1 id="hi-title" data-hi-en="Order details">Detail pesanan</h1>
            @if ($bill->sandbox)
                <span class="hi-mode">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M8 3h8m-6 0v6L4 19q-1 2 2 2h12q3 0 2-2L14 9V3M8 13h8"/></svg>
                    Sandbox
                </span>
            @endif
        </div>
        <div class="hi-byline">
            <div class="hi-code">
                <bdi id="orderCode" dir="ltr">{{ $bill->code }}</bdi>
                <button type="button" data-hi-copy hidden aria-describedby="orderCode">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="8" y="8" width="12" height="13" rx="2"/><path d="M15 5V4a1 1 0 0 0-1-1H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2"/></svg>
                    <span data-hi-en="Copy">Salin</span>
                </button>
                <span class="hi-sr" role="status" data-hi-copied></span>
            </div>
            @if ($bill->created)
                <time datetime="{{ $bill->created->toIso8601String() }}">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18"/></svg>
                    <span data-hi-en="Created">Dibuat</span> {{ $when($bill->created) }}
                </time>
            @endif
        </div>
    </div>

    @if (is_string($feedback) && $feedback !== '')
        <div class="hi-feedback" role="{{ session()->has('error') ? 'alert' : 'status' }}">
            <p>{{ $feedback }}</p>
            <button hidden type="button" data-hi-dismiss aria-label="Tutup pesan" data-hi-label="Dismiss message">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>
    @endif

    <div class="hi-grid">
        <div class="hi-main">
            <section class="hi-status" aria-labelledby="hi-state" data-tone="{{ $bill->tone }}">
                <div class="hi-state-line">
                    <span class="hi-symbol">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            @if ($bill->tone === 'ok')
                                <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>
                            @elseif ($bill->state === 'awaiting_payment' || $bill->state === 'expired')
                                <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>
                            @elseif ($bill->tone === 'active')
                                <path d="m12 2 9 5v10l-9 5-9-5V7l9-5ZM3 7l9 5 9-5M12 12v10M8 4.25l9 5"/>
                            @elseif ($bill->state === 'on_review')
                                <circle cx="10" cy="10" r="7"/><path d="m15 15 6 6M10 7v4m0 2v.1"/>
                            @else
                                <circle cx="12" cy="12" r="9"/><path d="M12 7v6m0 3v.1"/>
                            @endif
                        </svg>
                    </span>
                    <div>
                        <h2 id="hi-state" data-hi-en="{{ $bill->title[1] }}">{{ $bill->title[0] }}</h2>
                        <p data-hi-en="{{ $bill->description[1] }}">{{ $bill->description[0] }}</p>
                    </div>
                </div>
                @if ($bill->steps)
                    <ol class="hi-steps" aria-label="Progres pesanan" data-hi-label="Order progress">
                        @foreach ($bill->steps as $step)
                            <li data-phase="{{ $step['phase'] }}" @if ($step['phase'] === 'current') aria-current="step" @endif>
                                <span class="hi-dot" aria-hidden="true">
                                    @if ($step['phase'] === 'done')
                                        <svg viewBox="0 0 16 16"><path d="m3 8 3 3 7-7"/></svg>
                                    @endif
                                </span>
                                <span data-hi-en="{{ $step['label'][1] }}">{{ $step['label'][0] }}</span>
                                @if ($step['phase'] === 'done')
                                    <span class="hi-sr" data-hi-en="complete">selesai</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            <section class="hi-purchase" aria-labelledby="hi-purchase-title">
                <h2 id="hi-purchase-title" data-hi-en="Purchase details">Detail pembelian</h2>
                <div class="hi-game">
                    @if ($bill->icon)
                        <img alt="" src="{{ $bill->icon }}" width="54" height="54">
                    @else
                        <span aria-hidden="true" class="hi-initial">{{ mb_strtoupper(mb_substr($bill->game, 0, 1)) }}</span>
                    @endif
                    <div>
                        <h3><bdi>{{ $bill->game }}</bdi></h3>
                        @if (count($bill->items) === 1)
                            <p><bdi>{{ $bill->items[0]['name'] }}</bdi></p>
                        @elseif ($bill->items)
                            <p>{{ count($bill->items) }} <span data-hi-en="products">produk</span> · {{ $bill->quantity }} item</p>
                        @else
                            <p data-hi-en="No product details recorded.">Rincian produk tidak tercatat.</p>
                        @endif
                    </div>
                </div>
                <dl class="hi-target">
                    <div><dt>{{ $bill->target }}</dt><dd><bdi>{{ $bill->account ?: '—' }}</bdi></dd></div>
                    @if (filled($bill->secondaryValue))
                        <div><dt>{{ $bill->secondary }}</dt><dd><bdi>{{ $bill->secondaryValue }}</bdi></dd></div>
                    @endif
                    @if ($bill->email !== '')
                        <div class="hi-email">
                            <dt data-hi-en="Contact email">Email kontak</dt>
                            <dd>
                                <details data-hi-contact>
                                    <summary>
                                        <bdi>{{ $bill->mask }}</bdi>
                                        <span data-hi-en="Show">Lihat</span>
                                        <span data-hi-en="Hide">Tutup</span>
                                    </summary>
                                    <bdi>{{ $bill->email }}</bdi>
                                </details>
                            </dd>
                        </div>
                    @endif
                </dl>
            </section>
        </div>

        <aside class="hi-side" aria-labelledby="hi-summary">
            <div class="hi-summary">
                <h2 id="hi-summary" data-hi-en="Payment summary">Ringkasan pembayaran</h2>
                <dl class="hi-costs">
                    @foreach ($bill->items as $item)
                        <div>
                            <dt>
                                <bdi>{{ $item['name'] }}</bdi> × {{ $item['quantity'] }}
                                @if ($item['units'] !== $item['name'])
                                    <small>{{ $item['units'] }}</small>
                                @endif
                            </dt>
                            <dd>{{ $money($bill->roblox ? $bill->subtotal : $item['amount']) }}</dd>
                        </div>
                    @endforeach
                    @if (count($bill->items) > 1)
                        <div><dt>Subtotal</dt><dd>{{ $money($bill->subtotal) }}</dd></div>
                    @endif
                    @if ($adjustment !== 0)
                        <div class="{{ $adjustment < 0 ? 'hi-discount' : '' }}">
                            <dt>
                                @if ($bill->roblox && $bill->voucher)
                                    <span data-hi-en="Promo discount">Diskon kode promo</span>
                                @elseif ($bill->roblox)
                                    <span data-hi-en="Launch discount">Diskon peluncuran</span>
                                @else
                                    <span data-hi-en="Adjustment">Penyesuaian biaya</span>
                                @endif
                            </dt>
                            <dd>{{ $adjustment < 0 ? '−' : '+' }}{{ $money(abs($adjustment)) }}</dd>
                        </div>
                    @endif
                    <div class="hi-total"><dt data-hi-en="Order total">Total pesanan</dt><dd>{{ $money($bill->total) }}</dd></div>
                </dl>
                <dl class="hi-facts">
                    <div><dt data-hi-en="Payment status">Status pembayaran</dt><dd data-hi-en="{{ $bill->payment[1] }}">{{ $bill->payment[0] }}</dd></div>
                    @if ($bill->method)
                        <div><dt data-hi-en="Method">Metode</dt><dd>{{ $bill->method }}</dd></div>
                    @endif
                    @if ($bill->confirmed && $bill->paidAt)
                        <div><dt data-hi-en="Paid at">Dibayar</dt><dd>{{ $when($bill->paidAt) }}</dd></div>
                    @endif
                    @if ($bill->deadline)
                        <div><dt data-hi-en="Due by">Batas bayar</dt><dd>{{ $when($bill->deadline) }}</dd></div>
                    @endif
                    @if ($bill->attempt)
                        <div><dt data-hi-en="Last payment attempt">Transaksi terakhir</dt><dd data-hi-en="{{ $bill->attempt[1] }}">{{ $bill->attempt[0] }}</dd></div>
                    @endif
                    @if ($bill->reference)
                        <div><dt data-hi-en="Reference">Referensi</dt><dd><bdi>{{ $bill->reference }}</bdi></dd></div>
                    @endif
                </dl>

                @if ($bill->sandbox)
                    <p class="hi-notice" data-hi-en="Test order. No real charge or item delivery.">Pesanan uji. Tidak ada tagihan atau pengiriman item sungguhan.</p>
                @endif

                @if ($bill->roblox)
                    @include('orders.partials.roblox-actions')
                @elseif ($bill->pay)
                    <form method="POST" action="{{ route('orders.payment.create', ['orderCode' => $bill->code]) }}" class="od-pay-form">
                        @csrf
                        <button type="submit" class="hi-primary">
                            @if ($bill->resume)
                                <span data-hi-en="Continue payment">Lanjutkan pembayaran</span>
                            @elseif ($bill->sandbox)
                                <span data-hi-en="Pay in Sandbox">Bayar di Sandbox</span>
                            @else
                                <span data-hi-en="Pay now">Bayar sekarang</span>
                            @endif
                        </button>
                        <p class="hi-method" data-hi-en="Only pay on the Midtrans page opened by this button.">Bayar hanya di halaman Midtrans yang terbuka dari tombol ini.</p>
                    </form>
                @endif
                @if ($bill->repeat)
                    <a class="hi-secondary" href="{{ $bill->repeat }}" data-hi-en="Top up again">Top up lagi</a>
                @endif
            </div>

            <div class="hi-help">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 13v-2a9 9 0 0 1 18 0v5a5 5 0 0 1-5 5h-4"/><rect x="3" y="11" width="4" height="7" rx="2"/><rect x="17" y="11" width="4" height="7" rx="2"/></svg>
                <span data-hi-en="Need help?">Butuh bantuan?</span>
                @if ($bill->whatsapp)
                    <a rel="noopener noreferrer" target="_blank" href="{{ $bill->help }}" data-hi-en="Contact support">Hubungi CS</a>
                @else
                    <a href="{{ $bill->help }}" data-hi-en="Read the FAQ">Lihat FAQ</a>
                @endif
            </div>
        </aside>
    </div>
    <div class="hi-return">
        @if ($bill->roblox && !$bill->repeat)
            <a href="{{ route('games.show', 'roblox') }}" data-hi-en="Back to Roblox">Kembali ke Roblox</a>
        @else
            <a href="{{ route('games.index') }}" data-hi-en="Browse games">Lihat katalog game</a>
        @endif
        @if ($hasHistory)
            <a href="{{ route('account.transactions') }}" data-hi-en="Back to transactions">Kembali ke riwayat transaksi</a>
        @endif
    </div>
</main>
