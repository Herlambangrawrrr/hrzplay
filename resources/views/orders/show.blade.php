@extends('layouts.storefront')

@section('title', 'Detail Pesanan — HRZPLAY')
@section('description', 'Cek status pesanan dan lihat kembali rincian top up kamu di HRZPLAY.')

@section('content')
@php
    $game = $order->game;
    $gameIdType = trim((string) ($game?->id_type ?? 'User ID'));
    $idTypeParts = preg_split('/\s+dan\s+/i', $gameIdType);
    $primaryLabel = trim($idTypeParts[0] ?? 'User ID');
    $idTypeLower = strtolower($gameIdType);
    $secondaryLabel = str_contains($idTypeLower, 'zone')
        ? 'Zone ID'
        : (str_contains($idTypeLower, 'server') ? 'Server ID' : null);

    $statusLabels = [
        'pending' => 'Menunggu',
        'processing' => 'Sedang diproses',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'failed' => 'Gagal',
    ];

    $paymentLabels = [
        'unpaid' => 'Belum dibayar',
        'paid' => 'Sudah dibayar',
        'failed' => 'Pembayaran gagal',
        'expired' => 'Kedaluwarsa',
        'cancelled' => 'Dibatalkan',
        'refunded' => 'Dikembalikan',
    ];

    $paymentMethodLabels = [
        'qris' => 'QRIS',
        'gopay' => 'GoPay',
        'shopeepay' => 'ShopeePay',
        'bank_transfer' => 'Virtual Account',
        'echannel' => 'Mandiri Bill',
        'cstore' => 'Gerai Retail',
        'akulaku' => 'Akulaku',
        'kredivo' => 'Kredivo',
    ];

    $status = (string) $order->status;
    $paymentStatusValue = (string) $order->payment_status;
    $isCancelled = in_array($status, ['cancelled', 'failed'], true);
    $isPaid = $paymentStatusValue === 'paid';
    $isProcessing = $status === 'processing';
    $isCompleted = $status === 'completed';
    $canPay = $status === 'pending'
        && $paymentStatusValue === 'unpaid'
        && filled($order->customer_email);

    $heroTitle = match (true) {
        $status === 'cancelled' => 'Pesanan ini dibatalkan',
        $status === 'failed' => 'Pesanan belum berhasil diproses',
        $status === 'processing' => 'Pesanan sedang diproses',
        $status === 'completed' => 'Pesanan sudah selesai',
        $isPaid => 'Pembayaran berhasil dikonfirmasi',
        default => 'Pesanan berhasil dibuat',
    };

    $heroDescription = match (true) {
        $status === 'cancelled' => 'Pesanan ini tidak dilanjutkan. Kode dan detailnya tetap bisa kamu lihat di halaman ini.',
        $status === 'failed' => 'Pesanan ini tidak dapat dilanjutkan. Hubungi tim HRZPLAY bila kamu membutuhkan bantuan.',
        $status === 'processing' => 'Pembayaran sudah diterima dan pesananmu sedang ditangani oleh admin HRZPLAY.',
        $status === 'completed' => 'Pesanan sudah ditandai selesai oleh admin HRZPLAY. Terima kasih sudah berbelanja!',
        $isPaid => 'Pembayaranmu sudah diterima. Pesanan menunggu proses top-up oleh admin HRZPLAY.',
        default => 'Pesananmu sudah masuk ke HRZPLAY. Simpan kode pesanan ini untuk mengecek perkembangannya.',
    };

    $gameIcons = [
        'mobile-legends' => 'mobile-legends.webp',
        'roblox' => 'roblox.webp',
        'free-fire' => 'free-fire.webp',
        'pubg-mobile' => 'pubg-mobile.webp',
        'genshin-impact' => 'genshin-impact.webp',
        'honor-of-kings' => 'honor-of-kings.webp',
        'valorant' => 'valorant.webp',

        'call-of-duty-mobile' => 'call-of-duty.webp',
    ];
    $gameIcon = $gameIcons[$game?->slug ?? ''] ?? null;
    $gameIconExists = $gameIcon && file_exists(public_path('assets/icon/' . $gameIcon));

    $itemsSubtotal = (int) $order->items->sum('subtotal');
    $totalAmount = (int) $order->total_amount;
    $orderCreatedAt = $order->created_at?->timezone('Asia/Jakarta');
    $latestPayment = $order->payments->first();
    $paidAt = ($order->paid_at ?? $latestPayment?->paid_at)?->timezone('Asia/Jakarta');
    $paymentMethod = $latestPayment?->payment_type
        ? ($paymentMethodLabels[strtolower($latestPayment->payment_type)] ?? ucfirst(str_replace('_', ' ', $latestPayment->payment_type)))
        : null;
    $latestPaymentStatus = $latestPayment?->status;
    $latestPaymentStatusLabel = $latestPaymentStatus
        ? ($paymentLabels[$latestPaymentStatus] ?? ucfirst($latestPaymentStatus))
        : null;

    $timelineSteps = [
        [
            'title' => 'Pesanan dibuat',
            'description' => $orderCreatedAt ? $orderCreatedAt->format('d M Y, H:i') . ' WIB' : 'Pesanan tercatat di HRZPLAY',
            'state' => 'done',
        ],
        [
            'title' => 'Pembayaran',
            'description' => $isPaid
                ? ($paidAt ? 'Dikonfirmasi pada ' . $paidAt->format('d M Y, H:i') . ' WIB' : 'Pembayaran sudah dikonfirmasi')
                : 'Menunggu pembayaran dikonfirmasi',
            'state' => $isPaid ? 'done' : ($status === 'pending' ? 'current' : 'upcoming'),
        ],
        [
            'title' => 'Pesanan diproses',
            'description' => $isProcessing
                ? 'Pesanan sedang ditangani oleh admin'
                : ($isCompleted ? 'Tahap pemrosesan sudah selesai' : ($isPaid ? 'Menunggu admin memulai proses' : 'Dilakukan setelah pembayaran dikonfirmasi')),
            'state' => $isCompleted ? 'done' : ($isProcessing ? 'current' : ($isPaid && $status === 'pending' ? 'current' : 'upcoming')),
        ],
        [
            'title' => 'Pesanan selesai',
            'description' => $isCompleted ? 'Pesanan ditandai selesai oleh admin' : 'Belum selesai',
            'state' => $isCompleted ? 'done' : 'upcoming',
        ],
    ];
@endphp

<style>
    /* HRZPLAY · Customer order detail refresh */
    .od-page {
        --od-bg: #101820;
        --od-panel: #192832;
        --od-panel-soft: #1e303b;
        --od-panel-deep: #121f28;
        --od-line: rgba(159,185,199,.14);
        --od-text: #edf4f7;
        --od-muted: #91a6b2;
        --od-dim: #708793;
        --od-cyan: #35b9d6;
        --od-cyan-light: #62d4eb;
        --od-green: #48c99a;
        --od-amber: #e9b65a;
        --od-red: #e47c83;
        min-height: 75vh;
        padding: 0 0 76px;
        color: var(--od-text);
        background:
            radial-gradient(ellipse at 72% 0%, rgba(53,185,214,.085), transparent 34%),
            var(--od-bg);
    }

    .od-page *, .od-page *::before, .od-page *::after { box-sizing: border-box; }
    .od-container { width: min(1220px, calc(100% - 48px)); margin: 0 auto; }
    .od-breadcrumb { display:flex; flex-wrap:wrap; align-items:center; gap:10px; padding:22px 0 20px; color:var(--od-dim); font-size:11px; }
    .od-breadcrumb a { color:inherit; text-decoration:none; transition:color .18s ease; }
    .od-breadcrumb a:hover { color:var(--od-cyan-light); }
    .od-breadcrumb strong { color:#dce8ed; font-weight:750; }

    .od-hero {
        display:flex; align-items:center; justify-content:space-between; gap:24px;
        margin:3px 0 20px; padding:24px 26px;
        border:1px solid rgba(53,185,214,.18); border-radius:18px;
        background:
            radial-gradient(circle at 88% 10%, rgba(53,185,214,.13), transparent 28%),
            linear-gradient(125deg, #1b303c, #182630 72%);
        box-shadow:0 16px 40px rgba(0,0,0,.13);
    }
    .od-hero-main { display:flex; align-items:center; gap:17px; min-width:0; }
    .od-hero-mark { display:grid; place-items:center; flex:0 0 54px; width:54px; height:54px; border:1px solid rgba(98,212,235,.25); border-radius:16px; color:var(--od-cyan-light); background:rgba(53,185,214,.11); font-size:25px; font-weight:850; }
    .od-hero-copy { min-width:0; }
    .od-kicker { display:block; color:var(--od-cyan); font-size:9px; font-weight:900; letter-spacing:1.7px; text-transform:uppercase; }
    .od-hero-copy h1 { margin:5px 0 5px; color:#f3f8fa; font-size:clamp(21px,2.5vw,29px); line-height:1.18; letter-spacing:-.8px; font-weight:850; }
    .od-hero-copy p { max-width:720px; margin:0; color:#9db1bc; font-size:11px; line-height:1.65; }
    .od-hero-status { display:flex; flex-direction:column; align-items:flex-end; gap:8px; flex:0 0 auto; }
    .od-status-chip, .od-payment-chip { display:inline-flex; align-items:center; gap:7px; padding:8px 11px; border:1px solid transparent; border-radius:9px; font-size:10px; font-weight:850; white-space:nowrap; }
    .od-status-chip::before, .od-payment-chip::before { content:""; width:6px; height:6px; border-radius:50%; background:currentColor; }
    .od-status-chip.pending { color:#efc36f; border-color:rgba(233,182,90,.2); background:rgba(233,182,90,.09); }
    .od-status-chip.processing { color:#69d2e8; border-color:rgba(53,185,214,.22); background:rgba(53,185,214,.09); }
    .od-status-chip.completed { color:#65d5a9; border-color:rgba(72,201,154,.22); background:rgba(72,201,154,.09); }
    .od-status-chip.cancelled, .od-status-chip.failed { color:#ef9ca2; border-color:rgba(228,124,131,.22); background:rgba(228,124,131,.09); }
    .od-payment-chip { color:var(--od-muted); border-color:var(--od-line); background:rgba(255,255,255,.025); }
    .od-payment-chip.paid { color:#65d5a9; border-color:rgba(72,201,154,.2); background:rgba(72,201,154,.07); }
    .od-payment-chip.unpaid { color:#efc36f; border-color:rgba(233,182,90,.18); background:rgba(233,182,90,.06); }

    .od-codebar { display:flex; align-items:center; justify-content:space-between; gap:20px; margin-bottom:22px; padding:16px 20px; border:1px solid var(--od-line); border-radius:14px; background:rgba(25,40,50,.84); }
    .od-code-left { display:flex; flex-direction:column; gap:6px; min-width:0; }
    .od-label { color:var(--od-dim); font-size:8px; font-weight:900; letter-spacing:1.4px; text-transform:uppercase; }
    .od-code-row { display:flex; align-items:center; flex-wrap:wrap; gap:11px; }
    .od-code { color:var(--od-cyan-light); font-size:clamp(14px,1.6vw,18px); font-weight:900; letter-spacing:.3px; overflow-wrap:anywhere; }
    .od-copy { display:inline-flex; align-items:center; gap:6px; min-height:30px; padding:0 10px; border:1px solid rgba(53,185,214,.28); border-radius:8px; color:var(--od-cyan-light); background:rgba(53,185,214,.07); font-size:9px; font-weight:850; cursor:pointer; transition:.18s ease; }
    .od-copy:hover { border-color:var(--od-cyan-light); background:rgba(53,185,214,.14); }
    .od-created { display:flex; flex-direction:column; align-items:flex-end; gap:5px; flex:0 0 auto; }
    .od-created strong { color:#dce8ed; font-size:11px; font-weight:750; }

    .od-layout { display:grid; grid-template-columns:minmax(0,1fr) 330px; align-items:start; gap:20px; }
    .od-main { display:grid; gap:16px; min-width:0; }
    .od-card { min-width:0; overflow:hidden; border:1px solid var(--od-line); border-radius:16px; background:linear-gradient(145deg, rgba(28,44,54,.98), rgba(23,36,45,.98)); box-shadow:0 12px 30px rgba(0,0,0,.09); }
    .od-card-head { display:flex; align-items:center; justify-content:space-between; gap:14px; padding:17px 20px; border-bottom:1px solid var(--od-line); }
    .od-card-title { margin:4px 0 0; color:#eef5f7; font-size:15px; font-weight:850; letter-spacing:-.3px; }
    .od-card-subtitle { margin:4px 0 0; color:var(--od-dim); font-size:9px; line-height:1.5; }
    .od-card-body { padding:18px 20px; }

    .od-progress { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:0; padding:20px 20px 18px; }
    .od-step { position:relative; display:flex; flex-direction:column; align-items:center; min-width:0; text-align:center; }
    .od-step:not(:last-child)::after { content:""; position:absolute; z-index:0; top:15px; left:calc(50% + 17px); width:calc(100% - 34px); height:2px; background:rgba(145,166,178,.18); }
    .od-step.done:not(:last-child)::after { background:rgba(72,201,154,.55); }
    .od-step-dot { position:relative; z-index:1; display:grid; place-items:center; width:32px; height:32px; border:1px solid rgba(145,166,178,.2); border-radius:50%; color:#7d929d; background:#172630; font-size:10px; font-weight:900; }
    .od-step.done .od-step-dot { color:#10231d; border-color:var(--od-green); background:var(--od-green); }
    .od-step.current .od-step-dot { color:#10202a; border-color:var(--od-cyan-light); background:var(--od-cyan-light); box-shadow:0 0 0 5px rgba(53,185,214,.11); }
    .od-step strong { margin-top:9px; color:#dce7ec; font-size:9px; font-weight:850; }
    .od-step span { margin-top:3px; color:var(--od-dim); font-size:8px; line-height:1.45; }
    .od-step.upcoming strong { color:#8ca0ab; font-weight:700; }
    .od-cancelled-note { display:flex; align-items:flex-start; gap:11px; margin:17px 20px 20px; padding:13px 14px; border:1px solid rgba(228,124,131,.22); border-radius:11px; color:#eab4b8; background:rgba(228,124,131,.07); }
    .od-cancelled-note strong { display:block; color:#f0c4c7; font-size:11px; }
    .od-cancelled-note p { margin:4px 0 0; color:#b8999d; font-size:9px; line-height:1.6; }
    .od-payment-note { display:flex; align-items:flex-start; gap:10px; margin:0 20px 18px; padding:12px 13px; border:1px solid rgba(233,182,90,.18); border-radius:10px; color:#d5c49c; background:rgba(233,182,90,.065); }
    .od-note-icon { display:grid; place-items:center; flex:0 0 20px; width:20px; height:20px; border-radius:7px; color:#14232a; background:var(--od-amber); font-size:11px; font-weight:900; }
    .od-payment-note strong { display:block; color:#ecd8a8; font-size:10px; }
    .od-payment-note p { margin:3px 0 0; color:#ad9f7d; font-size:9px; line-height:1.6; }
    .od-payment-note-success { border-color:rgba(72,201,154,.22); color:#b8e7d2; background:rgba(72,201,154,.065); }
    .od-payment-note-success strong { color:#a8e8ca; }
    .od-payment-note-success p { color:#91bba8; }
    .od-payment-note-success .od-note-icon { color:#10231d; background:var(--od-green); }
    /* HRZPLAY toast notification */
    .od-feedback-toast {
        position:fixed; top:22px; right:24px; z-index:10050;
        display:grid; grid-template-columns:38px minmax(0,1fr) 26px; align-items:start; gap:12px;
        width:min(410px,calc(100vw - 32px)); padding:15px 14px 18px;
        overflow:hidden; border:1px solid var(--od-line); border-radius:14px;
        color:var(--od-text); background:linear-gradient(145deg,rgba(29,45,56,.98),rgba(17,29,38,.98));
        box-shadow:0 18px 48px rgba(0,0,0,.38),0 3px 12px rgba(0,0,0,.18);
        backdrop-filter:blur(16px); -webkit-backdrop-filter:blur(16px);
        animation:odFeedbackIn .32s cubic-bezier(.2,.75,.25,1) both;
    }
    .od-feedback-toast.success { border-color:rgba(72,201,154,.3); }
    .od-feedback-toast.error { border-color:rgba(228,124,131,.34); }
    .od-feedback-icon { display:grid; place-items:center; width:36px; height:36px; border-radius:11px; color:#10231d; background:var(--od-green); font-size:16px; font-weight:950; }
    .od-feedback-toast.error .od-feedback-icon { color:#2b1518; background:var(--od-red); }
    .od-feedback-copy { min-width:0; padding-top:1px; }
    .od-feedback-copy > span { display:block; margin-bottom:4px; color:var(--od-muted); font-size:8px; font-weight:900; letter-spacing:1.25px; text-transform:uppercase; }
    .od-feedback-copy > strong { display:block; color:#f0f6f8; font-size:12px; font-weight:900; }
    .od-feedback-copy p { margin:4px 0 0; color:#a9bbc4; font-size:10px; line-height:1.55; overflow-wrap:anywhere; }
    .od-feedback-close { display:grid; place-items:center; width:26px; height:26px; padding:0; border:1px solid rgba(159,185,199,.13); border-radius:8px; color:#91a6b2; background:rgba(255,255,255,.035); font-size:17px; line-height:1; cursor:pointer; transition:.18s ease; }
    .od-feedback-close:hover { color:#f0f6f8; border-color:rgba(159,185,199,.28); background:rgba(255,255,255,.08); }
    .od-feedback-progress { position:absolute; right:0; bottom:0; left:0; height:2px; background:rgba(159,185,199,.12); }
    .od-feedback-progress::after { content:""; display:block; width:100%; height:100%; transform-origin:left; background:var(--od-cyan); animation:odFeedbackProgress 6.5s linear forwards; }
    .od-feedback-toast.error .od-feedback-progress::after { background:var(--od-red); }
    .od-feedback-toast.success .od-feedback-progress::after { background:var(--od-green); }
    .od-feedback-toast.is-hiding { opacity:0; transform:translateY(-8px); transition:opacity .22s ease,transform .22s ease; }
    @keyframes odFeedbackIn { from { opacity:0; transform:translateY(-10px); } to { opacity:1; transform:translateY(0); } }
    @keyframes odFeedbackProgress { from { transform:scaleX(1); } to { transform:scaleX(0); } }
    @media (max-width:560px) { .od-feedback-toast { top:12px; right:12px; width:calc(100vw - 24px); } }
    @media (prefers-reduced-motion:reduce) {
        .od-feedback-toast { animation:none; }
        .od-feedback-progress::after { animation:none; }
    }
    .od-pay-form { margin-top:13px; }
    .od-pay-button { display:flex; align-items:center; justify-content:center; gap:9px; width:100%; min-height:46px; padding:0 16px; border:1px solid rgba(98,212,235,.4); border-radius:10px; color:#10202a; background:linear-gradient(120deg,#62d4eb,#35b9d6); font:inherit; font-size:11px; font-weight:950; cursor:pointer; transition:filter .18s ease,transform .18s ease,box-shadow .18s ease; box-shadow:0 8px 22px rgba(53,185,214,.12); }
    .od-pay-button:hover { filter:brightness(1.06); transform:translateY(-1px); box-shadow:0 11px 26px rgba(53,185,214,.18); }
    .od-pay-button:focus-visible { outline:2px solid var(--od-cyan-light); outline-offset:3px; }
    .od-pay-help { margin:8px 2px 0; color:var(--od-dim); font-size:8px; line-height:1.55; text-align:center; }

    .od-game-row { display:flex; align-items:center; gap:12px; margin-bottom:16px; }
    .od-game-art { display:grid; place-items:center; flex:0 0 48px; width:48px; height:48px; overflow:hidden; border:1px solid rgba(98,212,235,.18); border-radius:13px; color:var(--od-cyan-light); background:rgba(53,185,214,.09); font-size:14px; font-weight:950; }
    .od-game-art img { display:block; width:100%; height:100%; object-fit:cover; }
    .od-game-meta strong { display:block; color:#eef5f7; font-size:12px; font-weight:850; }
    .od-game-meta span { display:block; margin-top:3px; color:var(--od-dim); font-size:9px; }
    .od-account-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
    .od-data-box { min-width:0; padding:13px 14px; border:1px solid rgba(159,185,199,.1); border-radius:11px; background:rgba(13,25,33,.48); }
    .od-data-box span { display:block; color:var(--od-dim); font-size:8px; font-weight:850; letter-spacing:.8px; text-transform:uppercase; }
    .od-data-box strong { display:block; margin-top:6px; color:#edf4f7; font-size:12px; font-weight:850; overflow-wrap:anywhere; }
    .od-email-box { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-top:10px; padding:12px 14px; border:1px solid rgba(53,185,214,.15); border-radius:11px; background:rgba(53,185,214,.045); }
    .od-email-copy span { display:block; color:var(--od-dim); font-size:8px; font-weight:850; letter-spacing:.8px; text-transform:uppercase; }
    .od-email-copy strong { display:block; margin-top:5px; color:#dce8ed; font-size:11px; overflow-wrap:anywhere; }
    .od-email-copy small { display:block; margin-top:4px; color:var(--od-dim); font-size:8px; line-height:1.45; }
    .od-email-state { flex:0 0 auto; padding:5px 8px; border:1px solid var(--od-line); border-radius:7px; color:#a6bac4; font-size:8px; font-weight:800; }

    .od-product-row { display:flex; align-items:center; gap:13px; padding:4px 0; }
    .od-product-mark { display:grid; place-items:center; flex:0 0 44px; width:44px; height:44px; border:1px solid rgba(53,185,214,.18); border-radius:12px; color:var(--od-cyan-light); background:rgba(53,185,214,.09); font-size:12px; font-weight:950; }
    .od-product-info { min-width:0; flex:1; }
    .od-product-info strong { display:block; color:#eef5f7; font-size:11px; font-weight:850; }
    .od-product-info span { display:block; margin-top:4px; color:var(--od-dim); font-size:9px; }
    .od-product-price { color:#edf4f7; font-size:11px; font-weight:900; white-space:nowrap; }
    .od-product-divider { height:1px; margin:14px 0; background:var(--od-line); }
    .od-product-foot { display:flex; align-items:center; justify-content:space-between; gap:12px; color:var(--od-muted); font-size:9px; }
    .od-product-foot strong { color:#dbe7ec; font-size:10px; }

    .od-side { position:sticky; top:102px; display:grid; gap:13px; min-width:0; }
    .od-summary { padding:19px; border:1px solid rgba(53,185,214,.18); border-radius:16px; background:radial-gradient(circle at 95% 0%,rgba(53,185,214,.1),transparent 32%),linear-gradient(145deg,#1d303b,#192832); box-shadow:0 16px 38px rgba(0,0,0,.14); }
    .od-summary h2 { margin:5px 0 15px; color:#f0f6f8; font-size:15px; font-weight:850; }
    .od-summary-game { display:flex; align-items:center; gap:10px; padding:10px; border:1px solid var(--od-line); border-radius:11px; background:rgba(255,255,255,.025); }
    .od-summary-game .od-game-art { flex-basis:38px; width:38px; height:38px; border-radius:10px; }
    .od-summary-game strong { display:block; color:#e7f0f4; font-size:10px; }
    .od-summary-game small { display:block; margin-top:3px; color:var(--od-dim); font-size:8px; }
    .od-summary-lines { display:grid; gap:10px; padding:15px 0; }
    .od-summary-line { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; color:var(--od-muted); font-size:9px; }
    .od-summary-line strong { max-width:62%; color:#dfe9ed; text-align:right; font-size:9px; font-weight:800; overflow-wrap:anywhere; }
    .od-summary-total { padding:14px 0 15px; border-top:1px solid var(--od-line); border-bottom:1px solid var(--od-line); }
    .od-summary-total span { display:block; color:var(--od-muted); font-size:9px; }
    .od-summary-total strong { display:block; margin-top:5px; color:var(--od-cyan-light); font-size:27px; line-height:1.2; font-weight:950; letter-spacing:-.8px; }
    .od-payment-state { margin-top:14px; padding:12px; border:1px solid var(--od-line); border-radius:11px; background:rgba(13,25,33,.48); }
    .od-payment-state-head { display:flex; justify-content:space-between; align-items:center; gap:10px; }
    .od-payment-state-head span { color:var(--od-dim); font-size:8px; font-weight:850; letter-spacing:.8px; text-transform:uppercase; }
    .od-payment-state-head strong { color:#efc36f; font-size:9px; }
    .od-payment-state.paid .od-payment-state-head strong { color:#65d5a9; }
    .od-payment-state p { margin:7px 0 0; color:#8ca2ad; font-size:8px; line-height:1.55; }
    .od-payment-details { display:grid; gap:8px; margin-top:12px; padding-top:11px; border-top:1px solid var(--od-line); }
    .od-payment-detail-row { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; font-size:8px; }
    .od-payment-detail-row span { color:var(--od-dim); }
    .od-payment-detail-row strong { color:#dce8ed; text-align:right; font-weight:800; overflow-wrap:anywhere; }
    .od-payment-detail-row strong.payment-success { color:#65d5a9; }
    .od-back-link { display:flex; align-items:center; justify-content:space-between; gap:10px; min-height:44px; margin-top:13px; padding:0 13px; border:1px solid rgba(53,185,214,.32); border-radius:10px; color:#10202a; background:linear-gradient(120deg,#62d4eb,#35b9d6); text-decoration:none; font-size:10px; font-weight:900; transition:filter .18s ease,transform .18s ease; }
    .od-back-link:hover { color:#10202a; filter:brightness(1.06); transform:translateY(-1px); }
    .od-back-link span { font-size:16px; }
    .od-safety { padding:12px 13px; border:1px solid rgba(233,182,90,.15); border-radius:11px; color:#b8a77e; background:rgba(233,182,90,.055); font-size:8px; line-height:1.6; }
    .od-safety strong { color:#e3cf9f; }

    .od-copy-toast { position:fixed; right:24px; bottom:24px; z-index:9999; display:flex; align-items:center; gap:9px; max-width:calc(100vw - 32px); padding:11px 14px; border:1px solid rgba(72,201,154,.23); border-radius:11px; color:#d4f4e7; background:rgba(23,40,47,.96); box-shadow:0 12px 35px rgba(0,0,0,.28); font-size:10px; font-weight:800; opacity:0; transform:translateY(8px); pointer-events:none; transition:opacity .2s ease,transform .2s ease; }
    .od-copy-toast.show { opacity:1; transform:translateY(0); }
    .od-copy-toast::before { content:"✓"; display:grid; place-items:center; width:19px; height:19px; border-radius:50%; color:#10231d; background:var(--od-green); }

    @media (max-width: 980px) {
        .od-layout { grid-template-columns:minmax(0,1fr) 300px; gap:14px; }
        .od-container { width:min(100% - 36px,1220px); }
        .od-card-head,.od-card-body { padding-left:17px; padding-right:17px; }
        .od-progress { padding-left:15px; padding-right:15px; }
    }
    @media (max-width: 800px) {
        .od-layout { grid-template-columns:1fr; }
        .od-side { position:static; grid-row:1; }
        .od-summary { order:0; }
        .od-main { order:1; }
        .od-hero { align-items:flex-start; flex-direction:column; }
        .od-hero-status { align-items:flex-start; flex-direction:row; flex-wrap:wrap; }
    }
    @media (max-width: 560px) {
        .od-container { width:calc(100% - 26px); }
        .od-breadcrumb { padding:15px 0; font-size:10px; }
        .od-hero { margin-top:2px; padding:17px; border-radius:14px; }
        .od-hero-main { align-items:flex-start; gap:12px; }
        .od-hero-mark { flex-basis:43px; width:43px; height:43px; border-radius:13px; font-size:20px; }
        .od-hero-copy h1 { font-size:21px; }
        .od-codebar { align-items:flex-start; flex-direction:column; gap:12px; padding:14px; }
        .od-created { align-items:flex-start; }
        .od-layout { gap:13px; }
        .od-card { border-radius:13px; }
        .od-card-head { padding:14px; }
        .od-card-body { padding:14px; }
        .od-card-title { font-size:13px; }
        .od-progress { padding:17px 8px 15px; }
        .od-step:not(:last-child)::after { top:13px; left:calc(50% + 14px); width:calc(100% - 28px); }
        .od-step-dot { width:28px; height:28px; font-size:9px; }
        .od-step strong { max-width:76px; font-size:8px; line-height:1.35; }
        .od-step span { display:none; }
        .od-payment-note { margin:0 12px 13px; }
        .od-account-grid { grid-template-columns:1fr 1fr; gap:8px; }
        .od-data-box { padding:11px; }
        .od-data-box strong { font-size:11px; }
        .od-email-box { align-items:flex-start; flex-direction:column; }
        .od-product-row { gap:10px; }
        .od-product-price { font-size:10px; }
        .od-summary { padding:16px; border-radius:14px; }
        .od-summary-total strong { font-size:24px; }
        .od-copy-toast { right:13px; bottom:13px; }
    }
    @media (max-width: 360px) {
        .od-account-grid { grid-template-columns:1fr; }
        .od-hero-status { gap:6px; }
        .od-status-chip,.od-payment-chip { padding:7px 9px; font-size:9px; }
    }
</style>

<header class="navbar">
    <div class="container navbar-inner">
        <a href="{{ route('home') }}" class="brand">HRZ<span>PLAY</span></a>
        <nav class="nav-links" aria-label="Navigasi utama">
            <a href="{{ route('home') }}">Beranda</a>
            <a href="{{ route('games.index') }}">Top Up Game</a>
            <a href="{{ route('home') }}#kategori">Produk Digital</a>
            <a href="{{ route('home') }}#cara-topup">Cara Top Up</a>
        </nav>
        <div class="nav-actions">
            <a href="{{ route('games.index') }}" class="btn-outline">Katalog Game</a>
        </div>
    </div>
</header>

<main class="od-page">
    <div class="od-container">
        <nav class="od-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Beranda</a><span>/</span>
            <a href="{{ route('games.index') }}">Top Up Game</a><span>/</span>
            <strong>Detail pesanan</strong>
        </nav>

        <section class="od-hero">
            <div class="od-hero-main">
                <div class="od-hero-mark" aria-hidden="true">{{ $isCancelled ? '!' : ($isCompleted ? '✓' : ($isProcessing ? '↻' : '✓')) }}</div>
                <div class="od-hero-copy">
                    <span class="od-kicker">PESANAN HRZPLAY</span>
                    <h1>{{ $heroTitle }}</h1>
                    <p>{{ $heroDescription }}</p>
                </div>
            </div>
            <div class="od-hero-status">
                <span class="od-status-chip {{ $status }}">{{ $statusLabels[$status] ?? ucfirst($status) }}</span>
                <span class="od-payment-chip {{ $isPaid ? 'paid' : ($paymentStatusValue === 'unpaid' ? 'unpaid' : '') }}">{{ $paymentLabels[$paymentStatusValue] ?? ucfirst($paymentStatusValue) }}</span>
            </div>
        </section>

        @if (session('success') || session('error'))
            @php($feedbackIsSuccess = session()->has('success'))
            <aside
                class="od-feedback-toast {{ $feedbackIsSuccess ? 'success' : 'error' }}"
                id="orderFeedbackToast"
                role="{{ $feedbackIsSuccess ? 'status' : 'alert' }}"
                aria-live="{{ $feedbackIsSuccess ? 'polite' : 'assertive' }}"
            >
                <span class="od-feedback-icon" aria-hidden="true">{{ $feedbackIsSuccess ? '✓' : '!' }}</span>
                <div class="od-feedback-copy">
                    <span>{{ $feedbackIsSuccess ? 'INFORMASI PESANAN' : 'PEMBAYARAN' }}</span>
                    <strong>{{ $feedbackIsSuccess ? 'Informasi berhasil diperbarui' : 'Pembayaran belum siap' }}</strong>
                    <p>{{ session('success') ?? session('error') }}</p>
                </div>
                <button type="button" class="od-feedback-close" id="closeOrderFeedback" aria-label="Tutup notifikasi">×</button>
                <span class="od-feedback-progress" aria-hidden="true"></span>
            </aside>
        @endif

        <section class="od-codebar" aria-label="Kode dan waktu pesanan">
            <div class="od-code-left">
                <span class="od-label">KODE PESANAN</span>
                <div class="od-code-row">
                    <strong class="od-code" id="orderCode">{{ $order->order_code }}</strong>
                    <button type="button" class="od-copy" id="copyOrderButton">⧉ <span id="copyOrderText">Salin kode</span></button>
                </div>
            </div>
            <div class="od-created">
                <span class="od-label">DIBUAT PADA</span>
                <strong>{{ $orderCreatedAt ? $orderCreatedAt->format('d M Y, H:i') . ' WIB' : '—' }}</strong>
            </div>
        </section>

        <div class="od-layout">
            <div class="od-main">
                <section class="od-card">
                    <div class="od-card-head">
                        <div>
                            <span class="od-kicker">STATUS PESANAN</span>
                            <h2 class="od-card-title">Perjalanan pesanan</h2>
                            <p class="od-card-subtitle">Kamu bisa melihat tahap pesanan dari sini.</p>
                        </div>
                    </div>

                    @if ($isCancelled)
                        <div class="od-cancelled-note">
                            <span class="od-note-icon" style="background:var(--od-red)">!</span>
                            <div>
                                <strong>{{ $status === 'failed' ? 'Pesanan tidak berhasil diproses' : 'Pesanan sudah dibatalkan' }}</strong>
                                <p>{{ $status === 'failed' ? 'Pesanan ini tidak bisa dilanjutkan. Hubungi HRZPLAY jika kamu perlu bantuan.' : 'Pesanan ini tidak akan dilanjutkan. Detail transaksi tetap tersimpan di halaman ini.' }}</p>
                            </div>
                        </div>
                    @else
                        <div class="od-progress">
                            @foreach ($timelineSteps as $step)
                                <div class="od-step {{ $step['state'] }}">
                                    <div class="od-step-dot">{{ $step['state'] === 'done' ? '✓' : $loop->iteration }}</div>
                                    <strong>{{ $step['title'] }}</strong>
                                    <span>{{ $step['description'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($isPaid)
                        <div class="od-payment-note od-payment-note-success">
                            <span class="od-note-icon">✓</span>
                            <div>
                                <strong>Pembayaran berhasil diterima</strong>
                                <p>
                                    @if ($paymentMethod)
                                        Pembayaran melalui {{ $paymentMethod }}
                                    @else
                                        Pembayaran
                                    @endif
                                    @if ($paidAt)
                                        telah dikonfirmasi pada {{ $paidAt->format('d M Y, H:i') }} WIB.
                                    @else
                                        telah dikonfirmasi oleh Midtrans.
                                    @endif
                                    Pesananmu menunggu proses top-up oleh admin HRZPLAY.
                                </p>
                            </div>
                        </div>
                    @elseif ($paymentStatusValue === 'unpaid' && !$isCancelled)
                        <div class="od-payment-note">
                            <span class="od-note-icon">!</span>
                            <div>
                                <strong>Pesanan menunggu pembayaran</strong>
                                @if ($latestPaymentStatus === 'expired')
                                    <p>Transaksi pembayaran sebelumnya sudah kedaluwarsa. Kamu bisa memulai pembayaran baru melalui tombol Bayar Sekarang.</p>
                                @elseif ($latestPaymentStatus === 'failed' || $latestPaymentStatus === 'cancelled')
                                    <p>Percobaan pembayaran sebelumnya tidak berhasil. Periksa kembali metode pembayaran atau mulai pembayaran baru.</p>
                                @elseif ($order->customer_email)
                                    <p>Selesaikan pembayaran melalui halaman pembayaran resmi Midtrans. Pesanan akan diproses setelah pembayaran berhasil dikonfirmasi.</p>
                                @else
                                    <p>Email kontak pesanan belum tersedia, sehingga pembayaran online belum dapat dimulai. Hubungi tim HRZPLAY untuk bantuan.</p>
                                @endif
                            </div>
                        </div>
                    @endif
                </section>

                <section class="od-card">
                    <div class="od-card-head">
                        <div>
                            <span class="od-kicker">AKUN GAME</span>
                            <h2 class="od-card-title">Detail akun tujuan</h2>
                            <p class="od-card-subtitle">Pastikan data ini sesuai dengan akun game yang kamu maksud.</p>
                        </div>
                    </div>
                    <div class="od-card-body">
                        <div class="od-game-row">
                            <div class="od-game-art">
                                @if ($gameIconExists)
                                    <img src="{{ asset('assets/icon/' . $gameIcon) }}" alt="Ikon {{ $game?->name }}">
                                @else
                                    {{ strtoupper(substr($game?->initial ?? $game?->name ?? 'G', 0, 2)) }}
                                @endif
                            </div>
                            <div class="od-game-meta">
                                <strong>{{ $game?->name ?? 'Game tidak tersedia' }}</strong>
                                <span>{{ $game?->category ?? 'Game' }}</span>
                            </div>
                        </div>

                        <div class="od-account-grid">
                            <div class="od-data-box">
                                <span>{{ $primaryLabel }}</span>
                                <strong>{{ $order->game_user_id ?: '—' }}</strong>
                            </div>
                            @if ($order->game_zone_id && $secondaryLabel)
                                <div class="od-data-box">
                                    <span>{{ $secondaryLabel }}</span>
                                    <strong>{{ $order->game_zone_id }}</strong>
                                </div>
                            @endif
                        </div>

                        <div class="od-email-box">
                            <div class="od-email-copy">
                                <span>Email kontak</span>
                                @if ($order->customer_email)
                                    <strong>{{ $order->customer_email }}</strong>
                                    <small>Email ini tersimpan sebagai kontak pesanan. Notifikasi otomatis belum tersedia.</small>
                                @else
                                    <strong>Belum dicantumkan</strong>
                                    <small>Pesanan ini dibuat sebelum email kontak ditambahkan ke checkout.</small>
                                @endif
                            </div>
                            <span class="od-email-state">{{ $order->customer_email ? 'Tersimpan' : 'Tidak ada email' }}</span>
                        </div>
                    </div>
                </section>

                <section class="od-card">
                    <div class="od-card-head">
                        <div>
                            <span class="od-kicker">PRODUK PESANAN</span>
                            <h2 class="od-card-title">Produk yang kamu pilih</h2>
                            <p class="od-card-subtitle">Rincian paket yang tercatat saat pesanan dibuat.</p>
                        </div>
                        <span class="od-email-state">{{ $order->items->count() }} item</span>
                    </div>
                    <div class="od-card-body">
                        @forelse ($order->items as $item)
                            <div class="od-product-row">
                                <div class="od-product-mark">{{ strtoupper(substr((string) $item->unit, 0, 1)) }}</div>
                                <div class="od-product-info">
                                    <strong>{{ $item->product_name }}</strong>
                                    <span>{{ number_format((float) $item->amount, 0, ',', '.') }} {{ $item->unit }} × {{ $item->quantity }}</span>
                                </div>
                                <strong class="od-product-price">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong>
                            </div>
                        @empty
                            <p style="margin:0;color:var(--od-muted);font-size:10px">Rincian produk tidak tersedia.</p>
                        @endforelse
                        <div class="od-product-divider"></div>
                        <div class="od-product-foot">
                            <span>Total item dalam pesanan</span>
                            <strong>{{ $order->items->sum('quantity') }} item</strong>
                        </div>
                    </div>
                </section>
            </div>

            <aside class="od-side">
                <section class="od-summary">
                    <span class="od-kicker">RINGKASAN BIAYA</span>
                    <h2>Total pesanan</h2>
                    <div class="od-summary-game">
                        <div class="od-game-art">
                            @if ($gameIconExists)
                                <img src="{{ asset('assets/icon/' . $gameIcon) }}" alt="">
                            @else
                                {{ strtoupper(substr($game?->initial ?? $game?->name ?? 'G', 0, 2)) }}
                            @endif
                        </div>
                        <div>
                            <strong>{{ $game?->name ?? 'Game' }}</strong>
                            <small>{{ $order->items->count() }} produk dalam pesanan</small>
                        </div>
                    </div>
                    <div class="od-summary-lines">
                        <div class="od-summary-line"><span>Harga produk</span><strong>Rp {{ number_format($itemsSubtotal, 0, ',', '.') }}</strong></div>
                        @if ($totalAmount !== $itemsSubtotal)
                            <div class="od-summary-line"><span>Penyesuaian biaya</span><strong>Rp {{ number_format($totalAmount - $itemsSubtotal, 0, ',', '.') }}</strong></div>
                        @endif
                    </div>
                    <div class="od-summary-total">
                        <span>Total yang tercatat</span>
                        <strong>Rp {{ number_format($totalAmount, 0, ',', '.') }}</strong>
                    </div>
                    <div class="od-payment-state {{ $isPaid ? 'paid' : '' }}">
                        <div class="od-payment-state-head">
                            <span>Status pembayaran</span>
                            <strong>{{ $paymentLabels[$paymentStatusValue] ?? ucfirst($paymentStatusValue) }}</strong>
                        </div>
                        <p>{{ $isPaid ? 'Pembayaran telah dikonfirmasi oleh Midtrans. Pesanan menunggu proses top-up oleh admin HRZPLAY.' : ($paymentStatusValue === 'unpaid' ? 'Belum ada pembayaran berhasil yang tercatat untuk pesanan ini.' : 'Lihat status pembayaran di atas untuk informasi terbaru.') }}</p>
                        @if ($latestPayment)
                            <div class="od-payment-details">
                                @if ($paymentMethod)
                                    <div class="od-payment-detail-row">
                                        <span>Metode pembayaran</span>
                                        <strong>{{ $paymentMethod }}</strong>
                                    </div>
                                @endif
                                @if ($isPaid && $paidAt)
                                    <div class="od-payment-detail-row">
                                        <span>Dibayar pada</span>
                                        <strong>{{ $paidAt->format('d M Y, H:i') }} WIB</strong>
                                    </div>
                                @endif
                                <div class="od-payment-detail-row">
                                    <span>Status transaksi</span>
                                    <strong class="{{ $isPaid ? 'payment-success' : '' }}">{{ $latestPaymentStatusLabel ?? 'Menunggu' }}</strong>
                                </div>
                                <div class="od-payment-detail-row">
                                    <span>Referensi pembayaran</span>
                                    <strong>{{ $latestPayment->gateway_order_id }}</strong>
                                </div>
                            </div>
                        @endif
                    </div>

                    @if ($canPay)
                        <form method="POST" action="{{ route('orders.payment.create', ['orderCode' => $order->order_code]) }}" class="od-pay-form">
                            @csrf
                            <button type="submit" class="od-pay-button">
                                <span>Bayar Sekarang</span>
                                <span aria-hidden="true">→</span>
                            </button>
                        </form>
                        <p class="od-pay-help">Kamu akan diarahkan ke halaman pembayaran aman Midtrans.</p>
                    @endif

                    <a href="{{ route('games.index') }}" class="od-back-link"><span>Lanjut lihat game lainnya</span><span aria-hidden="true">→</span></a>
                </section>

                <div class="od-safety"><strong>Keamanan pembayaran:</strong> lakukan pembayaran hanya melalui halaman resmi Midtrans yang dibuka dari tombol Bayar Sekarang. Jangan transfer ke rekening pribadi atau pihak yang mengatasnamakan HRZPLAY.</div>
            </aside>
        </div>
    </div>
</main>

<div class="od-copy-toast" id="copyToast" role="status" aria-live="polite">Kode pesanan berhasil disalin</div>

<footer class="footer">
    <div class="container footer-main">
        <div class="footer-brand">
            <a href="{{ route('home') }}" class="brand">HRZ<span>PLAY</span></a>
            <p>Power Up Your Play.</p>
        </div>
        <div class="footer-links">
            <a href="{{ route('home') }}">Beranda</a>
            <a href="{{ route('games.index') }}">Top Up Game</a>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>© {{ date('Y') }} HRZPLAY. All rights reserved.</p>
        <span>GAMING & DIGITAL STORE</span>
    </div>
</footer>

<script>
(() => {
    const feedback = document.getElementById('orderFeedbackToast');
    const closeFeedback = document.getElementById('closeOrderFeedback');

    if (feedback) {
        let feedbackTimer;
        const dismissFeedback = () => {
            feedback.classList.add('is-hiding');
            window.setTimeout(() => feedback.remove(), 240);
        };

        feedbackTimer = window.setTimeout(dismissFeedback, 6500);
        closeFeedback?.addEventListener('click', () => {
            window.clearTimeout(feedbackTimer);
            dismissFeedback();
        });
    }
})();

(() => {
    const button = document.getElementById('copyOrderButton');
    const code = document.getElementById('orderCode');
    const toast = document.getElementById('copyToast');
    if (!button || !code || !toast) return;

    let toastTimer;
    const showToast = (message) => {
        toast.textContent = message;
        toast.classList.add('show');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => toast.classList.remove('show'), 2600);
    };

    button.addEventListener('click', async () => {
        const value = code.textContent.trim();
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(value);
            } else {
                const temporary = document.createElement('textarea');
                temporary.value = value;
                temporary.setAttribute('readonly', '');
                temporary.style.position = 'fixed';
                temporary.style.opacity = '0';
                document.body.appendChild(temporary);
                temporary.select();
                const copied = document.execCommand('copy');
                temporary.remove();
                if (!copied) throw new Error('Copy failed');
            }
            button.querySelector('span').textContent = 'Tersalin';
            showToast('Kode pesanan berhasil disalin');
            window.setTimeout(() => button.querySelector('span').textContent = 'Salin kode', 2000);
        } catch (error) {
            showToast('Kode pesanan: ' + value);
        }
    });
})();
</script>
@endsection
