@extends('layouts.admin')

@section('title', 'Manajemen Pesanan')

@section('breadcrumb')
    Workspace <span class="breadcrumb-separator">/</span> Operasional toko <span class="breadcrumb-separator">/</span><strong>Pesanan</strong>
@endsection

@push('styles')
<style>
input,
select {font:inherit}

.page-heading {display:flex;align-items:flex-end;justify-content:space-between;gap:18px;margin-bottom:22px}

.eyebrow {color:var(--cyan);font-size:9px;font-weight:850;letter-spacing:1.7px}

.page-heading h1 {margin:8px 0 5px;color:#f1f6f8;font-size:clamp(24px,2.3vw,31px);font-weight:820;letter-spacing:-1.2px}

.page-heading p {margin:0;color:var(--muted);font-size:11px;line-height:1.6}

.heading-actions {display:flex;align-items:center;gap:9px}

.date-chip {display:inline-flex;align-items:center;gap:8px;padding:10px 13px;border:1px solid var(--line);border-radius:11px;color:#a9bbc5;background:rgba(25,38,48,.72);font-size:10px;white-space:nowrap}

.date-chip svg {width:14px;height:14px;stroke:var(--cyan)}

.summary-grid {display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px;margin-bottom:20px}

.summary-card {position:relative;padding:16px 17px;overflow:hidden;border:1px solid var(--line);border-radius:16px;background:linear-gradient(145deg,rgba(29,44,55,.96),rgba(24,37,47,.96));box-shadow:0 9px 26px rgba(0,0,0,.1)}

.summary-card:after {position:absolute;right:-28px;bottom:-44px;width:104px;height:104px;border:1px solid rgba(98,212,235,.055);border-radius:50%;content:""}

.summary-top {display:flex;align-items:center;justify-content:space-between}

.summary-icon {display:grid;place-items:center;width:35px;height:35px;border-radius:12px;color:var(--cyan);background:var(--cyan-soft)}

.summary-icon svg {width:17px;height:17px;stroke:currentColor}

.summary-label {margin-top:13px;color:#9aadb9;font-size:10px;font-weight:650}

.summary-value {margin-top:5px;color:#f0f5f7;font-size:25px;font-weight:850;letter-spacing:-1px}

.summary-note {margin-top:5px;color:#738895;font-size:9px}

.summary-card.amber .summary-icon {color:var(--amber);background:var(--amber-soft)}

.summary-card.blue .summary-icon {color:var(--cyan-bright);background:var(--cyan-soft)}

.summary-card.green .summary-icon {color:var(--green);background:var(--green-soft)}

.summary-insights {display:flex;align-items:center;flex-wrap:wrap;gap:10px 22px;margin:-5px 0 22px;padding:12px 15px;border:1px solid var(--line);border-radius:13px;background:rgba(25,38,48,.56)}

.insights-caption {color:#8298a5;font-size:9px;font-weight:800;letter-spacing:.65px;text-transform:uppercase}

.insight-item {display:inline-flex;align-items:center;gap:7px;color:#a8bac4;font-size:10px}

.insight-item strong {color:#eaf2f5;font-size:11px;font-weight:850}

.insight-dot {width:7px;height:7px;border-radius:50%;background:var(--amber);box-shadow:0 0 0 3px var(--amber-soft)}

.insight-dot.paid {background:var(--green);box-shadow:0 0 0 3px var(--green-soft)}

.insight-dot.cancelled {background:var(--red);box-shadow:0 0 0 3px var(--red-soft)}

.toolbar {display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:13px}

.toolbar-title h2 {margin:0;color:#eaf1f4;font-size:13px;font-weight:780}

.toolbar-title p {margin:5px 0 0;color:var(--muted-2);font-size:10px}

.filter-panel {margin-bottom:17px;padding:15px;border:1px solid var(--line);border-radius:16px;background:linear-gradient(145deg,rgba(27,41,51,.94),rgba(24,37,47,.97));box-shadow:var(--shadow-card)}

.filter-form {display:grid;grid-template-columns:minmax(220px,1.5fr) minmax(145px,.75fr) minmax(145px,.8fr) auto auto;align-items:end;gap:10px}

.field {display:grid;gap:7px;min-width:0}

.field label {color:#91a6b3;font-size:9px;font-weight:750;letter-spacing:.55px}

.field input,
.field select {width:100%;height:40px;padding:0 12px;outline:none;border:1px solid var(--line-strong);border-radius:10px;color:#e2edf2;background:#14212b;font-size:11px;transition:border-color .2s,box-shadow .2s}

.field input::placeholder {color:#617783}

.field input:focus,
.field select:focus {border-color:rgba(53,185,214,.65);box-shadow:0 0 0 3px rgba(53,185,214,.09)}

.filter-button,
.reset-button {display:inline-flex;align-items:center;justify-content:center;gap:7px;height:40px;padding:0 14px;border:1px solid transparent;border-radius:10px;font-size:10px;font-weight:800;white-space:nowrap;cursor:pointer;transition:.2s}

.filter-button {color:#10202a;background:linear-gradient(135deg,#62d4eb,#35b9d6)}

.filter-button:hover {filter:brightness(1.08);transform:translateY(-1px)}

.reset-button {border-color:var(--line-strong);color:#a8bac5;background:rgba(255,255,255,.025)}

.reset-button:hover {color:var(--cyan-bright);border-color:rgba(53,185,214,.4)}

.table-panel {overflow:hidden;border:1px solid var(--line);border-radius:17px;background:linear-gradient(145deg,rgba(27,41,51,.96),rgba(24,37,47,.97));box-shadow:var(--shadow-card)}

.table-heading {display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 20px;border-bottom:1px solid var(--line)}

.table-heading h3 {margin:0;color:#e8f0f4;font-size:12px;font-weight:780}

.table-heading p {margin:5px 0 0;color:var(--muted-2);font-size:9px}

.result-count {padding:6px 9px;border:1px solid var(--line);border-radius:8px;color:#9eb2be;background:rgba(255,255,255,.035);font-size:8px;font-weight:800;letter-spacing:.5px;white-space:nowrap}

.table-wrap {width:100%;overflow-x:auto;overscroll-behavior-x:contain;scrollbar-width:thin;scrollbar-color:#426778 #14212b}

/* HRZPLAY dark horizontal scrollbar — Chromium / Edge / Safari */

.table-wrap::-webkit-scrollbar {height:9px}

.table-wrap::-webkit-scrollbar-track {background:#14212b;border-top:1px solid rgba(159,185,199,.08);border-radius:999px}

.table-wrap::-webkit-scrollbar-thumb {min-width:42px;border:2px solid #14212b;border-radius:999px;background:linear-gradient(90deg,#315565,#4a788b)}

.table-wrap::-webkit-scrollbar-thumb:hover {background:linear-gradient(90deg,#3d7184,#62c5dc)}

.table-wrap::-webkit-scrollbar-corner {background:#14212b}

.table-wrap:focus-visible {outline:2px solid rgba(53,185,214,.55);outline-offset:-2px}

table {width:100%;border-collapse:collapse;white-space:nowrap}

thead th {padding:12px 16px;color:#7f96a4;background:rgba(255,255,255,.018);text-align:left;font-size:8px;font-weight:850;letter-spacing:.8px;text-transform:uppercase}

tbody td {padding:14px 16px;border-top:1px solid rgba(159,185,199,.075);color:#b2c2cb;font-size:10px;vertical-align:middle}

tbody tr {transition:background .18s}

tbody tr:hover {background:rgba(255,255,255,.025)}

.order-cell {display:flex;align-items:center;gap:10px;min-width:205px}

.game-mark {display:grid;place-items:center;flex:0 0 35px;width:35px;height:35px;border:1px solid rgba(53,185,214,.14);border-radius:11px;color:var(--cyan-bright);background:var(--cyan-soft);font-size:10px;font-weight:850}

.order-code {color:#e4edf1;font-size:10px;font-weight:800}

.table-sub {display:block;max-width:220px;margin-top:4px;overflow:hidden;color:#728895;font-size:8px;text-overflow:ellipsis}

.customer-main {color:#d4e0e6;font-size:10px;font-weight:650}

.customer-id {color:#748a97;font-size:9px}

.amount {color:#edf4f7;font-size:10px;font-weight:800}

.payment-sub {display:block;margin-top:4px;color:#7e929e;font-size:8px;font-weight:600}

.status-badge,
.payment-badge {display:inline-flex;align-items:center;gap:6px;padding:6px 8px;border-radius:7px;font-size:8px;font-weight:800}

.status-badge:before,
.payment-badge:before {width:5px;height:5px;border-radius:50%;background:currentColor;content:""}

.status-badge.pending {color:var(--amber);background:var(--amber-soft)}

.status-badge.processing {color:var(--cyan-bright);background:var(--cyan-soft)}

.status-badge.completed {color:var(--green);background:var(--green-soft)}

.status-badge.cancelled,
.status-badge.failed {color:var(--red);background:var(--red-soft)}

.payment-badge.unpaid {color:var(--amber);background:var(--amber-soft)}

.payment-badge.paid {color:var(--green);background:var(--green-soft)}

.payment-badge.failed,
.payment-badge.refunded {color:var(--red);background:var(--red-soft)}

.date-main {color:#c1cfd6;font-size:9px}

.date-sub {display:block;margin-top:4px;color:#728895;font-size:8px}

.detail-link {display:inline-flex;align-items:center;gap:6px;padding:7px 9px;border:1px solid rgba(53,185,214,.18);border-radius:8px;color:var(--cyan-bright);background:rgba(53,185,214,.07);font-size:9px;font-weight:800;transition:.2s}

.detail-link:hover {border-color:rgba(53,185,214,.48);background:rgba(53,185,214,.14)}

.empty-state {padding:48px 20px;text-align:center}

.empty-icon {display:grid;place-items:center;width:48px;height:48px;margin:0 auto 13px;border:1px solid var(--line);border-radius:15px;color:var(--cyan);background:var(--cyan-soft)}

.empty-icon svg {width:22px;height:22px;stroke:currentColor}

.empty-state strong {display:block;color:#dbe6eb;font-size:12px}

.empty-state p {margin:7px 0 0;color:var(--muted);font-size:10px}

.pagination-wrap {display:flex;align-items:center;justify-content:space-between;gap:12px;padding:15px 18px;border-top:1px solid var(--line);color:var(--muted);font-size:9px}

.pagination-wrap nav {display:flex;align-items:center;gap:5px}

.pagination-wrap nav a,
.pagination-wrap nav span {display:inline-flex;align-items:center;justify-content:center;min-width:31px;height:31px;padding:0 9px;border:1px solid var(--line);border-radius:8px;color:#a8bac5;background:rgba(255,255,255,.025);font-size:9px}

.pagination-wrap nav a:hover {color:var(--cyan-bright);border-color:rgba(53,185,214,.4)}

.pagination-wrap nav span[aria-current="page"] {color:#10202a;border-color:transparent;background:var(--cyan);font-weight:850}

.pagination-wrap nav svg {width:13px;height:13px}

@media (max-width:1370px) {
.summary-grid {grid-template-columns:repeat(2,minmax(0,1fr))}
}

@media (max-width:820px) {
.filter-form {grid-template-columns:repeat(2,minmax(0,1fr))}
.search-field {grid-column:1/-1}
.filter-button,
.reset-button {width:100%}
}

@media (max-width:620px) {
.page-heading {align-items:flex-start;flex-direction:column;gap:11px}
.heading-actions {width:100%}
.date-chip {width:100%;justify-content:center}
.summary-grid {gap:9px}
.summary-card {padding:13px;border-radius:14px}
.summary-value {font-size:22px}
.filter-panel {padding:12px}
.filter-form {grid-template-columns:1fr 1fr}
.search-field {grid-column:1/-1}
.filter-button,
.reset-button {padding:0 9px}
.table-heading {padding:16px}
.pagination-wrap {align-items:flex-start;flex-direction:column}
.pagination-wrap nav {flex-wrap:wrap}
}

@media (max-width:360px) {
.summary-grid {grid-template-columns:1fr}
.filter-form {grid-template-columns:1fr}
}

/* ==========================================================
           HRZPLAY TYPOGRAPHY SYSTEM
           Display / headings : Manrope
           Body / interface  : DM Sans
           Keep consistent with the Admin Dashboard.
           ========================================================== */

.page-heading h1,
.summary-value,
.toolbar-title h2,
.table-heading h3,
.amount,
.empty-state strong {
            font-family: "Manrope", ui-sans-serif, system-ui, sans-serif;
            font-optical-sizing: auto;
        }

.page-heading h1 {
            font-weight: 800;
            letter-spacing: -.9px;
            line-height: 1.18;
        }

.summary-value,
.amount {
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            letter-spacing: -.65px;
        }

.toolbar-title h2,
.table-heading h3 {
            font-weight: 700;
            letter-spacing: -.2px;
            line-height: 1.35;
        }

/* Improve readability of frequently used interface elements. */

.page-heading p { font-size: 12px; }

.date-chip { font-size: 11px; }

.summary-label { font-size: 11px; }

.summary-value { font-size: 27px; }

.summary-note { font-size: 10px; line-height: 1.5; }

.insights-caption { font-size: 10px; }

.insight-item { font-size: 11px; }

.insight-item strong { font-size: 12px; }

.toolbar-title h2 { font-size: 14px; }

.toolbar-title p { font-size: 11px; }

.field label { font-size: 10px; }

.field input,
.field select { font-size: 12px; }

.filter-button,
.reset-button { font-size: 11px; }

.table-heading h3 { font-size: 13px; }

.table-heading p { font-size: 10px; }

.result-count { font-size: 9px; }

thead th { font-size: 9px; }

tbody td { font-size: 11px; }

.order-code { font-size: 11px; }

.table-sub { font-size: 9px; line-height: 1.45; }

.customer-main { font-size: 11px; }

.customer-id { font-size: 10px; }

.amount { font-size: 11px; }

.payment-sub { font-size: 9px; }

.status-badge,
.payment-badge { font-size: 9px; }

.date-main { font-size: 10px; }

.date-sub { font-size: 9px; }

.detail-link { font-size: 10px; }

.pagination-wrap { font-size: 10px; }

.pagination-wrap nav a,
.pagination-wrap nav span { font-size: 10px; }

.empty-state strong { font-size: 13px; }

.empty-state p { font-size: 11px; line-height: 1.6; }

@media (max-width: 620px) {
.summary-value { font-size: 23px; }
.page-heading p { font-size: 11px; }
.field input,
.field select { font-size: 12px; }
.table-heading h3 { font-size: 12px; }
}
</style>
@endpush

@section('content')
@php
    $statusLabels = ['pending'=>'Menunggu','processing'=>'Diproses','completed'=>'Selesai','cancelled'=>'Dibatalkan','failed'=>'Gagal'];
    $paymentLabels = ['unpaid'=>'Belum dibayar','paid'=>'Sudah dibayar','failed'=>'Gagal','refunded'=>'Dikembalikan'];

@endphp

<div class="page-heading"><div><span class="eyebrow">ORDER MANAGEMENT / TRANSACTIONS</span><h1>Manajemen Pesanan</h1><p>Pantau, cari, dan kelola seluruh pesanan yang masuk ke HRZPLAY.</p></div><div class="heading-actions"><div class="date-chip"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>{{ now()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}</div></div></div>

        <section class="summary-grid">
            <article class="summary-card"><div class="summary-top"><span class="summary-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="17" rx="3"/><path d="M7 8h10M7 12h10M7 16h6"/></svg></span></div><div class="summary-label">Semua Pesanan</div><div class="summary-value">{{ number_format($summary['total'],0,',','.') }}</div><div class="summary-note">Total pesanan tersimpan</div></article>
            <article class="summary-card amber"><div class="summary-top"><span class="summary-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span></div><div class="summary-label">Menunggu</div><div class="summary-value">{{ number_format($summary['pending'],0,',','.') }}</div><div class="summary-note">Perlu ditinjau admin</div></article>
            <article class="summary-card blue"><div class="summary-top"><span class="summary-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7v5h-5"/><path d="M19 12a7 7 0 1 1-2-5"/></svg></span></div><div class="summary-label">Sedang Diproses</div><div class="summary-value">{{ number_format($summary['processing'],0,',','.') }}</div><div class="summary-note">Pesanan dalam penanganan</div></article>
            <article class="summary-card green"><div class="summary-top"><span class="summary-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/><circle cx="12" cy="12" r="9"/></svg></span></div><div class="summary-label">Selesai</div><div class="summary-value">{{ number_format($summary['completed'],0,',','.') }}</div><div class="summary-note">Pesanan berstatus completed</div></article>
        </section>

        <section class="summary-insights" aria-label="Ringkasan pembayaran dan pesanan lainnya">
            <span class="insights-caption">Ringkasan lainnya</span>
            <span class="insight-item"><span class="insight-dot"></span>Belum dibayar <strong>{{ number_format($summary['unpaid'],0,',','.') }}</strong></span>
            <span class="insight-item"><span class="insight-dot paid"></span>Sudah dibayar <strong>{{ number_format($summary['paid'],0,',','.') }}</strong></span>
            <span class="insight-item"><span class="insight-dot cancelled"></span>Dibatalkan <strong>{{ number_format($summary['cancelled'],0,',','.') }}</strong></span>
        </section>

        <div class="toolbar"><div class="toolbar-title"><h2>Daftar transaksi</h2><p>Gunakan pencarian dan filter untuk menemukan pesanan.</p></div></div>
        <section class="filter-panel">
            <form action="{{ route('admin.orders.index') }}" method="GET" class="filter-form">
                <div class="field search-field"><label for="search">PENCARIAN</label><input type="search" id="search" name="search" value="{{ request('search') }}" placeholder="Cari kode pesanan, email, User ID, Zone ID, game, atau produk..."></div>
                <div class="field"><label for="status">STATUS PESANAN</label><select name="status" id="status"><option value="">Semua status</option>@foreach($statusOptions as $value=>$label)<option value="{{ $value }}" @selected(request('status')===$value)>{{ $label }}</option>@endforeach</select></div>
                <div class="field"><label for="payment_status">STATUS PEMBAYARAN</label><select name="payment_status" id="payment_status"><option value="">Semua pembayaran</option>@foreach($paymentOptions as $value=>$label)<option value="{{ $value }}" @selected(request('payment_status')===$value)>{{ $label }}</option>@endforeach</select></div>
                <button type="submit" class="filter-button"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg> Terapkan</button>
                <a href="{{ route('admin.orders.index') }}" class="reset-button">Reset</a>
            </form>
        </section>

        <section class="table-panel">
            <div class="table-heading"><div><h3>Semua transaksi</h3><p>Urutan terbaru ditampilkan terlebih dahulu.</p></div><span class="result-count">{{ number_format($orders->total(),0,',','.') }} PESANAN</span></div>
            @if($orders->isNotEmpty())
                <div class="table-wrap"><table><thead><tr><th>Pesanan</th><th>Email Kontak / ID Tujuan</th><th>Game</th><th>Total</th><th>Status Pesanan</th><th>Pembayaran</th><th>Waktu</th><th>Aksi</th></tr></thead><tbody>
                    @foreach($orders as $order)
                        @php
                            $orderStatus = $order->status;
                            $paymentStatus = $order->payment_status;
                            $latestPayment = $order->payments->first();
                            $gameInitial = strtoupper(substr($order->game?->initial ?? $order->game?->name ?? 'G',0,3));

                            $paymentMethodLabel = match (strtolower((string) ($latestPayment?->payment_type ?? ''))) {
                                'qris', 'other_qris' => 'QRIS',
                                'gopay' => 'GoPay',
                                'shopeepay' => 'ShopeePay',
                                'bank_transfer' => 'Virtual Account',
                                'echannel' => 'Mandiri Bill',
                                'cstore' => 'Gerai pembayaran',
                                'credit_card' => 'Kartu debit/kredit',
                                default => $latestPayment?->payment_type
                                    ? \Illuminate\Support\Str::headline((string) $latestPayment->payment_type)
                                    : null,
                            };

                            $paymentTimestamp = $order->paid_at ?? $latestPayment?->paid_at;
                        @endphp
                        <tr>
                            <td><div class="order-cell"><div class="game-mark">{{ $gameInitial }}</div><div><div class="order-code">{{ $order->order_code }}</div><span class="table-sub">{{ $order->items->pluck('product_name')->implode(', ') ?: 'Produk tidak tersedia' }}</span></div></div></td>
                            <td>
                                @if($order->customer_email)
                                    <span class="customer-main">{{ $order->customer_email }}</span>
                                @else
                                    <span class="customer-main">Email belum tersedia</span>
                                    <span class="table-sub">Email kontak belum dicantumkan pada pesanan lama</span>
                                @endif
                                <span class="table-sub customer-id">User ID: {{ $order->game_user_id ?: '—' }}@if($order->game_zone_id) <span aria-hidden="true">·</span> Zone ID: {{ $order->game_zone_id }}@endif</span>
                            </td>
                            <td>{{ $order->game?->name ?? 'Game tidak tersedia' }}</td>
                            <td><span class="amount">Rp {{ number_format($order->total_amount,0,',','.') }}</span></td>
                            <td><span class="status-badge {{ $orderStatus }}">{{ $statusLabels[$orderStatus] ?? ucfirst($orderStatus) }}</span></td>
                            <td>
                                <span class="payment-badge {{ $paymentStatus }}">{{ $paymentLabels[$paymentStatus] ?? ucfirst($paymentStatus) }}</span>
                                @if($latestPayment)
                                    <span class="payment-sub">
                                        {{ $latestPayment->gateway === 'midtrans' ? 'Midtrans' : ucfirst((string) $latestPayment->gateway) }}
                                        @if($paymentMethodLabel) · {{ $paymentMethodLabel }} @endif
                                    </span>
                                @elseif($paymentStatus === 'paid')
                                    <span class="payment-sub">Dikonfirmasi manual</span>
                                @else
                                    <span class="payment-sub">Belum ada transaksi gateway</span>
                                @endif
                                @if($paymentTimestamp)
                                    <span class="date-sub">Dibayar {{ $paymentTimestamp->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</span>
                                @endif
                            </td>
                            <td><span class="date-main">{{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}</span><span class="date-sub">WIB</span></td>
                            <td><a href="{{ route('admin.orders.show',$order) }}" class="detail-link">Detail <span>↗</span></a></td>
                        </tr>
                    @endforeach
                </tbody></table></div>
                <div class="pagination-wrap"><span>Menampilkan {{ $orders->firstItem() }}–{{ $orders->lastItem() }} dari {{ $orders->total() }} pesanan</span><div>{{ $orders->onEachSide(1)->links('pagination::simple-default') }}</div></div>
            @else
                <div class="empty-state"><div class="empty-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="17" rx="3"/><path d="M7 8h10M7 12h10M7 16h6"/></svg></div><strong>Pesanan tidak ditemukan</strong><p>Belum ada pesanan yang cocok dengan pencarian atau filter ini.</p></div>
            @endif
        </section>
@endsection
