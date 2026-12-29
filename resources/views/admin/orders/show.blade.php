@extends('layouts.admin')

@section('title', 'Detail Pesanan')

@section('breadcrumb')
    Workspace <span class="breadcrumb-separator">/</span> Operasional Toko <span class="breadcrumb-separator">/</span><a href="{{ route('admin.orders.index') }}">Pesanan</a><span class="breadcrumb-separator">/</span><strong>Detail</strong>
@endsection

@push('styles')
<style>
input,
select {font:inherit}

.page-heading {display:flex;align-items:flex-end;justify-content:space-between;gap:18px;margin-bottom:21px}

.eyebrow {color:var(--cyan);font-size:9px;font-weight:850;letter-spacing:1.7px}

.page-heading h1 {margin:8px 0 5px;color:#f1f6f8;font-size:clamp(24px,2.3vw,31px);font-weight:820;letter-spacing:-1.2px}

.page-heading p {margin:0;color:var(--muted);font-size:11px;line-height:1.6}

.heading-actions {display:flex;align-items:center;gap:9px}

.back-button {display:inline-flex;align-items:center;gap:8px;min-height:39px;padding:0 13px;border:1px solid var(--line-strong);border-radius:10px;color:#b8c8d1;background:rgba(28,43,53,.72);font-size:10px;font-weight:750;transition:.2s}

.back-button:hover {color:var(--cyan-bright);border-color:rgba(53,185,214,.4)}

.back-button svg {width:15px;height:15px;stroke:currentColor}

.alert {display:flex;align-items:flex-start;gap:10px;margin-bottom:16px;padding:12px 14px;border:1px solid var(--line);border-radius:12px;font-size:11px;line-height:1.6}

.alert svg {flex:0 0 17px;width:17px;height:17px;margin-top:1px}

.alert.error {color:#f0b2b7;border-color:rgba(228,124,131,.25);background:var(--red-soft)}

.success-toast {position:fixed;top:91px;right:24px;z-index:100;display:grid;grid-template-columns:36px minmax(0,1fr) 28px;align-items:center;gap:11px;width:min(390px,calc(100vw - 32px));padding:13px 14px;overflow:hidden;border:1px solid rgba(159,185,199,.16);border-left:3px solid var(--green);border-radius:14px;color:var(--text);background:rgba(25,38,48,.97);box-shadow:0 18px 48px rgba(0,0,0,.34);backdrop-filter:blur(18px);animation:toast-enter .24s ease-out both}

.success-toast-icon {display:grid;place-items:center;width:34px;height:34px;border:1px solid rgba(72,201,154,.18);border-radius:11px;color:var(--green);background:rgba(72,201,154,.09)}

.success-toast-icon svg {width:17px;height:17px;stroke:currentColor}

.success-toast-copy {min-width:0}

.success-toast-title {color:#eaf4f1;font-size:11px;font-weight:800}

.success-toast-message {margin-top:3px;color:#9db1bc;font-size:10px;line-height:1.5;overflow-wrap:anywhere}

.success-toast-close {display:grid;place-items:center;width:28px;height:28px;padding:0;border:1px solid transparent;border-radius:8px;color:#8298a5;background:transparent;cursor:pointer;transition:.2s}

.success-toast-close:hover {color:#eaf4f1;border-color:var(--line);background:rgba(255,255,255,.05)}

.success-toast-close svg {width:15px;height:15px;stroke:currentColor}

.success-toast-progress {position:absolute;right:0;bottom:0;left:0;height:2px;background:rgba(72,201,154,.12)}

.success-toast-progress:after {display:block;width:100%;height:100%;background:var(--green);content:"";transform-origin:left;animation:toast-progress 4.5s linear forwards}

.success-toast.is-hiding {animation:toast-exit .22s ease-in forwards}

@keyframes toast-enter{from{opacity:0;transform:translateY(-8px) scale(.985)}to{opacity:1;transform:translateY(0) scale(1)}}

@keyframes toast-exit{to{opacity:0;transform:translateY(-6px) scale(.985)}}

@keyframes toast-progress{to{transform:scaleX(0)}}

@media (max-width:620px) {
.success-toast {top:76px;right:12px;width:calc(100vw - 24px)}
}

@media (prefers-reduced-motion:reduce) {
.success-toast,
.success-toast-progress:after {animation:none}
}

.order-hero {position:relative;display:flex;align-items:center;justify-content:space-between;gap:18px;margin-bottom:17px;padding:20px 22px;overflow:hidden;border:1px solid var(--line);border-radius:18px;background:linear-gradient(115deg,rgba(29,48,60,.98),rgba(24,37,47,.98));box-shadow:var(--shadow-card)}

.order-hero:after {position:absolute;right:8%;top:-95px;width:220px;height:220px;border:1px solid rgba(98,212,235,.07);border-radius:50%;content:"";pointer-events:none}

.hero-main,
.hero-total {position:relative;z-index:1}

.hero-label {color:#8299a7;font-size:9px;font-weight:800;letter-spacing:1.2px;text-transform:uppercase}

.hero-code {margin-top:7px;color:#f1f6f8;font-size:clamp(16px,2vw,21px);font-weight:850;letter-spacing:.1px;overflow-wrap:anywhere}

.hero-meta {display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin-top:11px}

.meta-chip {display:inline-flex;align-items:center;gap:6px;padding:6px 8px;border:1px solid var(--line);border-radius:7px;color:#a6bac5;background:rgba(255,255,255,.025);font-size:9px}

.meta-chip svg {width:12px;height:12px;stroke:currentColor}

.hero-total {text-align:right;white-space:nowrap}

.hero-total-label {color:#8299a7;font-size:9px;font-weight:750;letter-spacing:.8px;text-transform:uppercase}

.hero-total-value {margin-top:5px;color:#f3f8fa;font-size:25px;font-weight:900;letter-spacing:-.7px}

.status-row {display:flex;justify-content:flex-end;gap:7px;margin-top:9px}

.status-badge,
.payment-badge {display:inline-flex;align-items:center;gap:6px;padding:6px 8px;border-radius:7px;font-size:8px;font-weight:800;white-space:nowrap}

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

.detail-grid {display:grid;grid-template-columns:minmax(0,1.4fr) minmax(290px,.8fr);align-items:start;gap:16px}

.left-column,
.right-column {display:grid;gap:16px;min-width:0}

.panel {overflow:hidden;border:1px solid var(--line);border-radius:16px;background:linear-gradient(145deg,rgba(27,41,51,.96),rgba(24,37,47,.97));box-shadow:var(--shadow-card)}

.panel-heading {display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px;border-bottom:1px solid var(--line)}

.panel-title {display:flex;align-items:center;gap:9px;color:#eaf1f4;font-size:12px;font-weight:800}

.panel-title-icon {display:grid;place-items:center;width:29px;height:29px;border-radius:9px;color:var(--cyan);background:var(--cyan-soft)}

.panel-title-icon svg {width:15px;height:15px;stroke:currentColor}

.panel-subtitle {margin-top:4px;color:var(--muted-2);font-size:9px;line-height:1.5}

.panel-body {padding:17px 18px}

.info-grid {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px 20px}

.info-item {min-width:0}

.info-label {margin-bottom:6px;color:#8096a3;font-size:8px;font-weight:800;letter-spacing:.8px;text-transform:uppercase}

.info-value {color:#dce7ec;font-size:11px;font-weight:700;overflow-wrap:anywhere}

.info-helper {margin-top:4px;color:#708692;font-size:9px;line-height:1.5}

.game-inline {display:flex;align-items:center;gap:10px}

.game-mark {display:grid;place-items:center;flex:0 0 34px;width:34px;height:34px;border:1px solid rgba(53,185,214,.16);border-radius:10px;color:var(--cyan-bright);background:var(--cyan-soft);font-size:10px;font-weight:850}

.table-wrap {width:100%;overflow-x:auto}

table {width:100%;border-collapse:collapse;white-space:nowrap}

thead th {padding:11px 14px;color:#7f96a4;background:rgba(255,255,255,.018);text-align:left;font-size:8px;font-weight:850;letter-spacing:.75px;text-transform:uppercase}

tbody td {padding:13px 14px;border-top:1px solid rgba(159,185,199,.075);color:#b7c6ce;font-size:10px;vertical-align:middle}

.product-name {color:#e4edf1;font-size:10px;font-weight:750}

.product-code {display:block;margin-top:4px;color:#728895;font-size:8px}

.money {color:#edf4f7;font-size:10px;font-weight:800}

.totals {display:grid;gap:10px;padding:15px 18px;border-top:1px solid var(--line)}

.total-line {display:flex;justify-content:space-between;gap:12px;color:#8fa3af;font-size:10px}

.total-line strong {color:#d6e2e8;font-weight:750}

.total-line.grand {padding-top:10px;border-top:1px dashed var(--line-strong);color:#c0cfd6;font-size:11px;font-weight:800}

.total-line.grand strong {color:#f3f8fa;font-size:16px;font-weight:900}

.payment-status-line {display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 12px;border:1px solid var(--line);border-radius:11px;background:rgba(255,255,255,.02)}

.payment-status-label {color:#91a5b2;font-size:10px}

.payment-status-value {color:#dce7ec;font-size:10px;font-weight:800}

.warning-note {display:flex;align-items:flex-start;gap:9px;margin-top:12px;padding:11px;border:1px solid rgba(233,182,90,.2);border-radius:10px;color:#d8bd8a;background:var(--amber-soft);font-size:9px;line-height:1.6}

.warning-note svg {flex:0 0 15px;width:15px;height:15px;margin-top:1px;stroke:currentColor}

.success-note {display:flex;align-items:flex-start;gap:9px;margin-top:12px;padding:11px;border:1px solid rgba(72,201,154,.2);border-radius:10px;color:#a4dec7;background:var(--green-soft);font-size:9px;line-height:1.6}

.success-note svg {flex:0 0 15px;width:15px;height:15px;margin-top:1px;stroke:currentColor}

.payment-detail-grid {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px 15px;margin-top:14px;padding-top:14px;border-top:1px solid var(--line)}

.payment-detail {min-width:0}

.payment-detail.full {grid-column:1/-1}

.payment-detail-label {margin-bottom:5px;color:#8096a3;font-size:8px;font-weight:800;letter-spacing:.75px;text-transform:uppercase}

.payment-detail-value {color:#dce7ec;font-size:10px;font-weight:750;line-height:1.5;overflow-wrap:anywhere}

.payment-detail-value.mono {font-family:ui-monospace,SFMono-Regular,Consolas,monospace;font-size:9px;color:#9eddec}

.payment-detail-helper {margin-top:3px;color:#708692;font-size:8px;line-height:1.5}

.gateway-status {display:inline-flex;align-items:center;gap:6px;padding:5px 8px;border:1px solid var(--line);border-radius:7px;color:#b7c8d0;background:rgba(255,255,255,.025);font-size:8px;font-weight:800}

.gateway-status.paid {color:var(--green);border-color:rgba(72,201,154,.18);background:var(--green-soft)}

.gateway-status.pending {color:var(--amber);border-color:rgba(233,182,90,.18);background:var(--amber-soft)}

.gateway-status.failed,
.gateway-status.expire,
.gateway-status.expired,
.gateway-status.cancel,
.gateway-status.cancelled,
.gateway-status.deny {color:var(--red);border-color:rgba(228,124,131,.18);background:var(--red-soft)}

.field {display:grid;gap:7px;margin-top:13px}

.field label {color:#91a6b3;font-size:9px;font-weight:750;letter-spacing:.45px}

.field input,
.field select,
.field textarea {width:100%;min-height:39px;padding:9px 11px;outline:none;border:1px solid var(--line-strong);border-radius:9px;color:#e2edf2;background:#14212b;font-size:10px;transition:border-color .2s,box-shadow .2s}

.field select {color-scheme:dark}

.field select option {color:#e2edf2;background:#14212b}

.field textarea {min-height:72px;resize:vertical;line-height:1.5}

.field input::placeholder,
.field textarea::placeholder {color:#617783}

.field input:focus,
.field select:focus,
.field textarea:focus {border-color:rgba(53,185,214,.65);box-shadow:0 0 0 3px rgba(53,185,214,.09)}

.check-row {display:flex;align-items:flex-start;gap:9px;margin-top:13px;color:#bdcbd2;font-size:9px;line-height:1.55}

.check-row input {flex:0 0 14px;width:14px;height:14px;margin:1px 0 0;accent-color:var(--cyan)}

.primary-button,
.danger-button {display:inline-flex;align-items:center;justify-content:center;gap:8px;width:100%;min-height:40px;margin-top:13px;padding:0 13px;border:1px solid transparent;border-radius:10px;font-size:10px;font-weight:850;cursor:pointer;transition:.2s}

.primary-button {color:#10202a;background:linear-gradient(135deg,#62d4eb,#35b9d6)}

.primary-button:hover {filter:brightness(1.08);transform:translateY(-1px)}

.danger-button {color:#f0b2b7;border-color:rgba(228,124,131,.25);background:var(--red-soft)}

.danger-button:hover {border-color:rgba(228,124,131,.5);background:rgba(228,124,131,.17)}

.confirm-overlay[hidden] {display:none}

.confirm-overlay {position:fixed;inset:0;z-index:120;display:grid;place-items:center;padding:20px;background:rgba(3,9,13,.74);backdrop-filter:blur(6px)}

.confirm-dialog {width:min(100%,420px);padding:22px;border:1px solid rgba(228,124,131,.24);border-radius:18px;background:linear-gradient(145deg,#1d2c37,#17242e);box-shadow:0 28px 90px rgba(0,0,0,.48);animation:confirm-in .18s ease-out}

.confirm-dialog:focus {outline:none}

.confirm-icon {display:grid;place-items:center;width:42px;height:42px;margin-bottom:14px;border:1px solid rgba(228,124,131,.22);border-radius:13px;color:var(--red);background:var(--red-soft)}

.confirm-icon svg {width:20px;height:20px;stroke:currentColor}

.confirm-title {margin:0;color:#f1f6f8;font-size:16px;font-weight:850;letter-spacing:-.25px}

.confirm-description {margin:9px 0 0;color:#9eb0bb;font-size:11px;line-height:1.7}

.confirm-order-code {display:block;margin-top:10px;padding:9px 10px;border:1px solid var(--line);border-radius:9px;color:#dce7ec;background:rgba(255,255,255,.025);font-size:10px;font-weight:800;overflow-wrap:anywhere}

.confirm-actions {display:grid;grid-template-columns:1fr 1fr;gap:9px;margin-top:19px}

.confirm-cancel,
.confirm-proceed {min-height:40px;padding:0 12px;border-radius:10px;font-size:10px;font-weight:850;cursor:pointer;transition:background .18s,border-color .18s,transform .18s}

.confirm-cancel {border:1px solid var(--line-strong);color:#b9c9d2;background:rgba(255,255,255,.035)}

.confirm-cancel:hover {border-color:rgba(159,185,199,.35);background:rgba(255,255,255,.07)}

.confirm-proceed {border:1px solid rgba(228,124,131,.32);color:#ffdadd;background:rgba(228,124,131,.18)}

.confirm-proceed:hover {border-color:rgba(228,124,131,.55);background:rgba(228,124,131,.26);transform:translateY(-1px)}

.confirm-cancel:focus-visible,
.confirm-proceed:focus-visible {outline:2px solid var(--cyan-bright);outline-offset:3px}

@keyframes confirm-in{from{opacity:0;transform:translateY(7px) scale(.985)}to{opacity:1;transform:translateY(0) scale(1)}}

@media (prefers-reduced-motion:reduce) {
.confirm-dialog {animation:none}
}

@media (max-width:420px) {
.confirm-dialog {padding:18px}
.confirm-actions {grid-template-columns:1fr}
}

.muted-message {padding:12px;border:1px dashed var(--line-strong);border-radius:10px;color:#91a5b2;font-size:9px;line-height:1.6}

.status-current {display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px}

.status-current span:first-child {color:#91a5b2;font-size:10px}

.status-current strong {color:#e4edf1;font-size:10px}

.form-divider {height:1px;margin:16px 0;background:var(--line)}

.timeline {position:relative;display:grid;gap:0}

.timeline:before {position:absolute;top:12px;bottom:15px;left:7px;width:1px;background:rgba(159,185,199,.16);content:""}

.timeline-item {position:relative;display:grid;grid-template-columns:16px minmax(0,1fr);gap:12px;padding-bottom:18px}

.timeline-item:last-child {padding-bottom:0}

.timeline-dot {position:relative;z-index:1;width:15px;height:15px;margin-top:2px;border:3px solid #203541;border-radius:50%;background:var(--cyan);box-shadow:0 0 0 1px rgba(53,185,214,.25)}

.timeline-dot.payment {background:var(--green);box-shadow:0 0 0 1px rgba(72,201,154,.25)}

.timeline-dot.status {background:var(--amber);box-shadow:0 0 0 1px rgba(233,182,90,.25)}

.timeline-title {color:#dce7ec;font-size:10px;font-weight:800}

.timeline-time {margin-top:4px;color:#748a97;font-size:8px}

.timeline-description {margin-top:6px;color:#9caeb8;font-size:9px;line-height:1.6}

.timeline-note {margin-top:7px;padding:8px 9px;border-left:2px solid rgba(53,185,214,.45);border-radius:0 7px 7px 0;color:#9fb2bd;background:rgba(255,255,255,.025);font-size:9px;line-height:1.5}

@media (max-width:1200px) {
.detail-grid {grid-template-columns:minmax(0,1.15fr) minmax(270px,.85fr)}
}

@media (max-width:850px) {
.detail-grid {grid-template-columns:1fr}
.right-column {grid-template-columns:repeat(2,minmax(0,1fr));align-items:start}
}

@media (max-width:620px) {
.page-heading {align-items:flex-start;flex-direction:column;gap:12px}
.heading-actions {width:100%}
.back-button {width:100%;justify-content:center}
.order-hero {align-items:flex-start;flex-direction:column;padding:17px}
.hero-total {text-align:left}
.status-row {justify-content:flex-start}
.info-grid {grid-template-columns:1fr 1fr;gap:14px}
.panel-heading {padding:14px}
.panel-body {padding:14px}
.right-column {grid-template-columns:1fr}
.totals {padding:14px}
.table-wrap table {min-width:560px}
}

@media (max-width:360px) {
.info-grid {grid-template-columns:1fr}
}

/* ==========================================================
           HRZPLAY TYPOGRAPHY SYSTEM
           Display / headings : Manrope
           Body / interface  : DM Sans
           Match the admin dashboard and orders index.
           ========================================================== */

.page-heading h1,
.hero-code,
.hero-total-value,
.panel-title,
.product-name,
.total-line.grand strong,
.confirm-title,
.success-toast-title,
.empty-state strong {
            font-family: "Manrope", ui-sans-serif, system-ui, sans-serif;
            font-optical-sizing: auto;
        }

.page-heading h1 { font-weight: 800; letter-spacing: -.9px; line-height: 1.18; }

.hero-code { font-weight: 800; letter-spacing: -.35px; line-height: 1.3; }

.hero-total-value { font-weight: 800; letter-spacing: -.65px; font-variant-numeric: tabular-nums; }

.panel-title { font-weight: 750; letter-spacing: -.2px; line-height: 1.35; }

.product-name { font-weight: 700; }

.total-line.grand strong { font-weight: 800; font-variant-numeric: tabular-nums; }

.confirm-title { font-weight: 800; letter-spacing: -.3px; }

/* Navigation and page-level text */

.back-button { font-size: 11px; }

.page-heading p { font-size: 12px; }

.eyebrow { font-size: 10px; }

/* Order hero and status */

.hero-label,
.hero-total-label { font-size: 10px; }

.hero-code { font-size: clamp(17px, 2vw, 22px); }

.hero-total-value { font-size: clamp(24px, 2.2vw, 28px); }

.meta-chip { font-size: 10px; }

.status-badge,
.payment-badge { font-size: 9px; }

/* Panels, buyer information and product table */

.panel-title { font-size: 13px; }

.panel-subtitle { font-size: 10px; }

.info-label,
.payment-detail-label { font-size: 9px; }

.info-value { font-size: 12px; }

.info-helper,
.payment-detail-helper { font-size: 10px; }

thead th { font-size: 9px; }

tbody td { font-size: 11px; }

.product-name,
.money { font-size: 11px; }

.product-code { font-size: 9px; }

.total-line { font-size: 11px; }

.total-line.grand { font-size: 12px; }

.total-line.grand strong { font-size: 17px; }

/* Payment, forms and action controls */

.payment-status-label,
.payment-status-value { font-size: 11px; }

.warning-note,
.success-note { font-size: 10px; }

.payment-detail-value { font-size: 11px; }

.payment-detail-value.mono { font-size: 10px; }

.gateway-status { font-size: 9px; }

.field label { font-size: 10px; }

.field input,
.field select,
.field textarea { font-size: 11px; }

.check-row { font-size: 10px; }

.primary-button,
.danger-button { font-size: 11px; }

.muted-message { font-size: 10px; }

.status-current span:first-child,
.status-current strong { font-size: 11px; }

/* Activity timeline and confirmation dialog */

.timeline-title { font-size: 11px; }

.timeline-time { font-size: 9px; }

.timeline-description,
.timeline-note { font-size: 10px; }

.confirm-title { font-size: 17px; }

.confirm-description { font-size: 12px; }

.confirm-order-code { font-size: 11px; }

.confirm-cancel,
.confirm-proceed { font-size: 11px; }

.success-toast-title { font-size: 12px; }

.success-toast-message { font-size: 11px; }

/* Keep long identifiers and financial values easy to scan. */

.hero-code,
.payment-detail-value.mono,
.confirm-order-code,
.hero-total-value,
.money,
.total-line strong {
            font-variant-numeric: tabular-nums;
        }

@media (max-width: 620px) {
.hero-code { font-size: 17px; }
.hero-total-value { font-size: 25px; }
.panel-title { font-size: 12px; }
.info-value { font-size: 11px; }
}
</style>
@endpush

@section('content')
@php
    $statusLabels = $statusLabels ?? [
        'pending' => 'Menunggu', 'processing' => 'Diproses', 'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan', 'failed' => 'Gagal',
    ];
    $paymentLabels = [
        'unpaid' => 'Belum dibayar', 'paid' => 'Sudah dibayar',
        'failed' => 'Pembayaran gagal', 'refunded' => 'Dikembalikan',
    ];
    $orderStatus = $order->status;
    $paymentStatus = $order->payment_status;
    $orderStatusLabel = $statusLabels[$orderStatus] ?? ucfirst((string) $orderStatus);
    $paymentStatusLabel = $paymentLabels[$paymentStatus] ?? ucfirst((string) $paymentStatus);

    $gameName = $order->game?->name ?? 'Game tidak tersedia';
    $gameInitial = strtoupper(substr($gameName, 0, 2));

    // Pembayaran terbaru berada di urutan pertama karena diurutkan pada controller.
    $latestPayment = $order->payments->first();
    $hasMidtransPayment = $order->payments->contains(
        fn ($payment) => $payment->gateway === 'midtrans'
    );
    $hasPendingOrSuccessfulMidtransPayment = $order->payments->contains(
        fn ($payment) => $payment->gateway === 'midtrans'
            && in_array($payment->status, ['pending', 'paid', 'settlement', 'capture'], true)
    );

    $paymentMethodLabels = [
        'qris' => 'QRIS',
        'other_qris' => 'QRIS',
        'gopay' => 'GoPay',
        'shopeepay' => 'ShopeePay',
        'bank_transfer' => 'Virtual Account / Transfer Bank',
        'echannel' => 'Mandiri Bill',
        'cstore' => 'Gerai pembayaran',
        'credit_card' => 'Kartu debit/kredit',
    ];

    $latestPaymentType = strtolower((string) ($latestPayment?->payment_type ?? ''));
    $paymentMethodLabel = $paymentMethodLabels[$latestPaymentType]
        ?? ($latestPaymentType !== ''
            ? \Illuminate\Support\Str::headline($latestPaymentType)
            : 'Belum dipilih');

    $gatewayLabels = [
        'pending' => 'Menunggu pembayaran',
        'paid' => 'Berhasil',
        'settlement' => 'Berhasil',
        'capture' => 'Berhasil',
        'failed' => 'Gagal',
        'expire' => 'Kedaluwarsa',
        'expired' => 'Kedaluwarsa',
        'cancel' => 'Dibatalkan',
        'cancelled' => 'Dibatalkan',
        'deny' => 'Ditolak',
        'refunded' => 'Dikembalikan',
        'refund' => 'Dikembalikan',
        'partial_refund' => 'Pengembalian sebagian',
    ];

    $gatewayPaymentStatus = strtolower((string) ($latestPayment?->status ?? ''));
    $gatewayPaymentStatusLabel = $gatewayLabels[$gatewayPaymentStatus]
        ?? ($gatewayPaymentStatus !== ''
            ? \Illuminate\Support\Str::headline($gatewayPaymentStatus)
            : 'Belum tersedia');

    $paymentPaidAt = $order->paid_at ?? $latestPayment?->paid_at;

    $availableActions = collect($availableTransitions ?? [])->reject(function ($label, $target) use ($paymentStatus) {
        if (in_array($target, ['processing', 'completed'], true) && $paymentStatus !== 'paid') {
            return true;
        }
        if ($target === 'cancelled' && $paymentStatus === 'paid') {
            return true;
        }
        return false;
    });
    $activities = $order->activities->sortBy('created_at');
    $activityValueLabels = $statusLabels + $paymentLabels;
@endphp

<div class="page-heading">
            <div><span class="eyebrow">PESANAN / DETAIL</span><h1>Detail Pesanan</h1><p>Data pembeli, produk, dan pembayaran.</p></div>
            <div class="heading-actions"><a href="{{ route('admin.orders.index') }}" class="back-button"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6M9 12h12"/></svg>Kembali</a></div>
        </div>

        @if(session('success'))
            <div class="success-toast" id="successToast" role="status" aria-live="polite" aria-atomic="true">
                <span class="success-toast-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/><circle cx="12" cy="12" r="9"/></svg></span>
                <div class="success-toast-copy"><div class="success-toast-title">Berhasil</div><div class="success-toast-message">{{ session('success') }}</div></div>
                <button type="button" class="success-toast-close" data-toast-close aria-label="Tutup notifikasi"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round"><path d="m18 6-12 12M6 6l12 12"/></svg></button>
                <span class="success-toast-progress" aria-hidden="true"></span>
            </div>
        @endif
        @if($errors->any())
            <div class="alert error"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/></svg><div><strong>Ada data yang perlu diperbaiki.</strong><br>@foreach($errors->all() as $error){{ $error }}@if(!$loop->last)<br>@endif @endforeach</div></div>
        @endif

        <section class="order-hero">
            <div class="hero-main">
                <div class="hero-label">Kode pesanan</div>
                <div class="hero-code">{{ $order->order_code }}</div>
                <div class="hero-meta">
                    <span class="meta-chip"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="17" rx="3"/><path d="M7 8h10M7 12h6"/></svg>{{ $order->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? 'Waktu tidak tersedia' }} WIB</span>
                    <span class="meta-chip"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v18M3 12h18"/></svg>{{ $order->items->count() }} item</span>
                </div>
            </div>
            <div class="hero-total">
                <div class="hero-total-label">Total pesanan</div>
                <div class="hero-total-value">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</div>
                <div class="status-row"><span class="status-badge {{ $orderStatus }}">{{ $orderStatusLabel }}</span><span class="payment-badge {{ $paymentStatus }}">{{ $paymentStatusLabel }}</span></div>
            </div>
        </section>

        <div class="detail-grid">
            <div class="left-column">
                <section class="panel">
                    <div class="panel-heading"><div><div class="panel-title"><span class="panel-title-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/></svg></span>Data pembeli & akun game</div><div class="panel-subtitle">Email dan ID akun untuk top up.</div></div></div>
                    <div class="panel-body">
                        <div class="info-grid">
                            <div class="info-item"><div class="info-label">Email pembeli</div><div class="info-value">{{ $order->customer_email ?: 'Belum tersedia' }}</div><div class="info-helper">{{ $order->customer_email ? 'Email saat pemesanan.' : 'Tidak ada email pada pesanan ini.' }}</div></div>
                            <div class="info-item"><div class="info-label">Game</div><div class="game-inline"><span class="game-mark">{{ $gameInitial }}</span><div><div class="info-value">{{ $gameName }}</div><div class="info-helper">Game yang dipilih.</div></div></div></div>
                            <div class="info-item"><div class="info-label">User ID game</div><div class="info-value">{{ $order->game_user_id ?: 'Tidak tersedia' }}</div><div class="info-helper">ID akun untuk top up.</div></div>
                            @if($order->game_zone_id)
                                <div class="info-item"><div class="info-label">Zone ID / Server ID</div><div class="info-value">{{ $order->game_zone_id }}</div><div class="info-helper">ID server akun game.</div></div>
                            @endif
                        </div>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-heading"><div><div class="panel-title"><span class="panel-title-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v14H4z"/><path d="M8 9h8M8 13h5"/></svg></span>Rincian produk</div><div class="panel-subtitle">Produk dalam pesanan ini.</div></div><span class="meta-chip">{{ $order->items->count() }} item</span></div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Produk</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th></tr></thead>
                            <tbody>
                                @forelse($order->items as $item)
                                    <tr>
                                        <td><span class="product-name">{{ $item->product_name }}</span>@if($item->product_code)<span class="product-code">Kode: {{ $item->product_code }}</span>@endif</td>
                                        <td>{{ number_format((float) $item->quantity, 0, ',', '.') }}x</td>
                                        <td><span class="money">Rp {{ number_format((float) $item->price, 0, ',', '.') }}</span></td>
                                        <td><span class="money">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" style="padding:24px;text-align:center;color:#8297a3">Belum ada produk dalam pesanan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="totals">
                        <div class="total-line"><span>Subtotal</span><strong>Rp {{ number_format((float) $order->items->sum('subtotal'), 0, ',', '.') }}</strong></div>
                        <div class="total-line grand"><span>Total</span><strong>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</strong></div>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-heading"><div><div class="panel-title"><span class="panel-title-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>Riwayat aktivitas</div><div class="panel-subtitle">Perubahan status dan pembayaran.</div></div></div>
                    <div class="panel-body">
                        <div class="timeline">
                            <div class="timeline-item"><span class="timeline-dot"></span><div><div class="timeline-title">Pesanan dibuat</div><div class="timeline-time">{{ $order->created_at?->timezone('Asia/Jakarta')->format('d M Y · H:i:s') ?? 'Waktu tidak tersedia' }} WIB</div><div class="timeline-description">Pesanan dibuat. Menunggu pembayaran.</div></div></div>
                            @forelse($activities as $activity)
                                @php
                                    $eventTitle = match ($activity->event) {
                                        'payment_confirmed' => 'Pembayaran diterima',
                                        'payment_refunded' => 'Pengembalian dana',
                                        'status_changed' => 'Status pesanan diubah',
                                        default => \Illuminate\Support\Str::headline((string) $activity->event),
                                    };
                                    $eventKind = in_array($activity->event, ['payment_confirmed', 'payment_refunded'], true) ? 'payment' : ($activity->event === 'status_changed' ? 'status' : '');
                                    $fromLabel = $activity->from_value ? ($activityValueLabels[$activity->from_value] ?? ucfirst((string) $activity->from_value)) : null;
                                    $toLabel = $activity->to_value ? ($activityValueLabels[$activity->to_value] ?? ucfirst((string) $activity->to_value)) : null;

                                    $activityNote = (string) $activity->note;
                                    $isMidtransWebhookActivity = in_array($activity->event, ['payment_confirmed', 'payment_refunded'], true)
                                        && (str_contains($activityNote, 'Midtrans') || str_contains($activityNote, 'Gateway Order ID:'));

                                    $activityActor = $activity->user?->name
                                        ?? ($isMidtransWebhookActivity ? 'Sistem / Midtrans' : 'Administrator');

                                    // Simpan catatan lengkap di database, tampilkan ringkas di timeline.
                                    $activityDisplayNote = $isMidtransWebhookActivity
                                        ? match ($activity->event) {
                                            'payment_confirmed' => 'Pembayaran diterima otomatis dari Midtrans.',
                                            'payment_refunded' => 'Pengembalian dana dicatat otomatis dari Midtrans.',
                                            default => $activityNote,
                                        }
                                        : $activityNote;
                                @endphp
                                <div class="timeline-item">
                                    <span class="timeline-dot {{ $eventKind }}"></span>
                                    <div>
                                        <div class="timeline-title">{{ $eventTitle }}</div>
                                        <div class="timeline-time">{{ $activity->created_at?->timezone('Asia/Jakarta')->format('d M Y · H:i:s') ?? 'Waktu tidak tersedia' }} WIB · {{ $activityActor }}</div>
                                        @if($fromLabel || $toLabel)
                                            <div class="timeline-description">{{ $fromLabel ?? '—' }} <span style="color:var(--cyan-bright)">→</span> {{ $toLabel ?? '—' }}</div>
                                        @endif
                                        @if($activityDisplayNote !== '')<div class="timeline-note">{{ $activityDisplayNote }}</div>@endif
                                    </div>
                                </div>
                            @empty
                                <div class="timeline-item"><span class="timeline-dot"></span><div><div class="timeline-title">Belum ada aktivitas lain</div><div class="timeline-description">Perubahan pesanan akan muncul di sini.</div></div></div>
                            @endforelse
                        </div>
                    </div>
                </section>
            </div>

            <div class="right-column">
                <section class="panel">
                    <div class="panel-heading"><div><div class="panel-title"><span class="panel-title-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18M7 15h3"/></svg></span>Pembayaran</div><div class="panel-subtitle">Status dan detail pembayaran.</div></div></div>
                    <div class="panel-body">
                        <div class="payment-status-line">
                            <span class="payment-status-label">Status pembayaran</span>
                            <span class="payment-badge {{ $paymentStatus }}">{{ $paymentStatusLabel }}</span>
                        </div>

                        @if($paymentStatus === 'paid')
                            <div class="success-note">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/><circle cx="12" cy="12" r="9"/></svg>
                                <div>
                                    Pembayaran dikonfirmasi{{ $paymentPaidAt ? ' pada ' : '.' }}
                                    @if($paymentPaidAt)
                                        <strong>{{ $paymentPaidAt->timezone('Asia/Jakarta')->format('d M Y, H:i:s') }} WIB</strong>.
                                    @endif
                                </div>
                            </div>
                        @elseif($hasPendingOrSuccessfulMidtransPayment)
                            <div class="warning-note">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4m0 4h.01"/><path d="M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.1a2 2 0 0 0-3.4 0Z"/></svg>
                                <div>
                                    Ada transaksi Midtrans untuk pesanan ini. Cek statusnya di dashboard Midtrans sebelum mengambil tindakan. Jangan konfirmasi manual.
                                </div>
                            </div>
                        @elseif($paymentStatus === 'unpaid' && $orderStatus === 'pending')
                            <div class="warning-note">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4m0 4h.01"/><path d="M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.1a2 2 0 0 0-3.4 0Z"/></svg>
                                <div>Pastikan dana sudah masuk dan jumlahnya sesuai sebelum mengonfirmasi.</div>
                            </div>
                            <form action="{{ route('admin.orders.payment.confirm', $order) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <div class="field">
                                    <label for="payment-note">CATATAN (OPSIONAL)</label>
                                    <textarea id="payment-note" name="note" maxlength="500" placeholder="Contoh: Transfer sudah masuk ke rekening.">{{ old('note') }}</textarea>
                                </div>
                                <label class="check-row">
                                    <input type="checkbox" name="confirmation" value="1" required>
                                    <span>Saya sudah memeriksa dana masuk dan memastikan jumlahnya sesuai.</span>
                                </label>
                                <button type="submit" class="primary-button">
                                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
                                    Konfirmasi pembayaran
                                </button>
                            </form>
                        @else
                            <div class="muted-message">Konfirmasi manual tidak tersedia untuk pesanan ini.</div>
                        @endif

                        @if($latestPayment)
                            <div class="payment-detail-grid">
                                <div class="payment-detail">
                                    <div class="payment-detail-label">Penyedia pembayaran</div>
                                    <div class="payment-detail-value">{{ $latestPayment->gateway === 'midtrans' ? 'Midtrans' : ucfirst((string) $latestPayment->gateway) }}</div>
                                </div>
                                <div class="payment-detail">
                                    <div class="payment-detail-label">Metode pembayaran</div>
                                    <div class="payment-detail-value">{{ $paymentMethodLabel }}</div>
                                </div>
                                <div class="payment-detail">
                                    <div class="payment-detail-label">Status Midtrans</div>
                                    <div><span class="gateway-status {{ $gatewayPaymentStatus }}">{{ $gatewayPaymentStatusLabel }}</span></div>
                                </div>
                                <div class="payment-detail">
                                    <div class="payment-detail-label">Nominal transaksi</div>
                                    <div class="payment-detail-value">Rp {{ number_format((float) $latestPayment->gross_amount, 0, ',', '.') }}</div>
                                </div>
                                <div class="payment-detail full">
                                    <div class="payment-detail-label">Order ID Midtrans</div>
                                    <div class="payment-detail-value mono">{{ $latestPayment->gateway_order_id }}</div>
                                </div>
                                <div class="payment-detail full">
                                    <div class="payment-detail-label">Transaction ID Midtrans</div>
                                    <div class="payment-detail-value mono">{{ $latestPayment->gateway_transaction_id ?: 'Belum tersedia' }}</div>
                                </div>
                                <div class="payment-detail">
                                    <div class="payment-detail-label">Transaksi dibuat</div>
                                    <div class="payment-detail-value">{{ $latestPayment->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i:s') ?? '—' }}{{ $latestPayment->created_at ? ' WIB' : '' }}</div>
                                </div>
                                <div class="payment-detail">
                                    <div class="payment-detail-label">Batas pembayaran</div>
                                    <div class="payment-detail-value">{{ $latestPayment->expires_at?->timezone('Asia/Jakarta')->format('d M Y, H:i:s') ?? 'Tidak tersedia' }}{{ $latestPayment->expires_at ? ' WIB' : '' }}</div>
                                </div>
                            </div>
                        @else
                            <div class="payment-detail-grid">
                                <div class="payment-detail">
                                    <div class="payment-detail-label">Penyedia pembayaran</div>
                                    <div class="payment-detail-value">{{ $paymentStatus === 'paid' ? 'Pembayaran manual' : 'Belum ada transaksi' }}</div>
                                </div>
                                <div class="payment-detail">
                                    <div class="payment-detail-label">Dibayar pada</div>
                                    <div class="payment-detail-value">{{ $paymentPaidAt?->timezone('Asia/Jakarta')->format('d M Y, H:i:s') ?? '—' }}{{ $paymentPaidAt ? ' WIB' : '' }}</div>
                                </div>
                            </div>
                        @endif

                        <div class="info-helper" style="margin-top:12px">
                            Pembayaran Midtrans diperbarui otomatis. Untuk transfer manual, pastikan dana sudah masuk sebelum mengonfirmasi.
                        </div>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-heading"><div><div class="panel-title"><span class="panel-title-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16M4 12h16M4 19h10"/><path d="m16 16 3 3 3-3"/></svg></span>Kelola status pesanan</div><div class="panel-subtitle">Ubah status saat pesanan mulai diproses atau selesai.</div></div></div>
                    <div class="panel-body">
                        <div class="status-current"><span>Status saat ini</span><strong>{{ $orderStatusLabel }}</strong></div>
                        @if($availableActions->isNotEmpty())
                            <form action="{{ route('admin.orders.status', $order) }}" method="POST" id="orderStatusForm">
                                @csrf
                                @method('PATCH')
                                <div class="field" style="margin-top:0"><label for="status">STATUS BARU</label><select name="status" id="status" required>
                                    <option value="" selected disabled>Pilih status</option>
                                    @foreach($availableActions as $target => $label)
                                        <option value="{{ $target }}" @selected(old('status') === $target)>{{ $label }}</option>
                                    @endforeach
                                </select></div>
                                <div class="field"><label for="status-note">CATATAN (OPSIONAL)</label><textarea id="status-note" name="note" maxlength="500" placeholder="Contoh: Top-up sedang diproses.">{{ old('note') }}</textarea></div>
                                <button type="submit" class="primary-button">Simpan status</button>
                            </form>
                        @else
                            <div class="muted-message">
                                @if(in_array($orderStatus, ['completed', 'cancelled', 'failed'], true))
                                    Pesanan ini tidak dapat diubah lagi.
                                @elseif($paymentStatus !== 'paid')
                                    Konfirmasi pembayaran sebelum memproses pesanan.
                                @else
                                    Tidak ada perubahan yang tersedia.
                                @endif
                            </div>
                        @endif
                        @if($paymentStatus === 'paid')
                            <div class="warning-note"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4m0 4h.01"/><path d="M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.1a2 2 0 0 0-3.4 0Z"/></svg><div>Pesanan yang sudah dibayar tidak bisa langsung dibatalkan. Selesaikan pengembalian dana terlebih dahulu.</div></div>
                        @endif
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-heading"><div><div class="panel-title"><span class="panel-title-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M8 9h8M8 13h8M8 17h4"/></svg></span>Ringkasan pesanan</div><div class="panel-subtitle">Tanggal pesanan dan pembayaran.</div></div></div>
                    <div class="panel-body">
                        <div class="info-item"><div class="info-label">Kode pesanan</div><div class="info-value" style="font-size:10px">{{ $order->order_code }}</div></div>
                        <div class="form-divider"></div>
                        <div class="info-grid">
                            <div class="info-item"><div class="info-label">Dibuat pada</div><div class="info-value">{{ $order->created_at?->timezone('Asia/Jakarta')->format('d M Y') ?? '—' }}</div><div class="info-helper">{{ $order->created_at?->timezone('Asia/Jakarta')->format('H:i:s') ?? '' }} WIB</div></div>
                            <div class="info-item"><div class="info-label">Dibayar pada</div><div class="info-value">{{ $order->paid_at?->timezone('Asia/Jakarta')->format('d M Y') ?? '—' }}</div><div class="info-helper">{{ $order->paid_at?->timezone('Asia/Jakarta')->format('H:i:s') ?? 'Belum dibayar' }}{{ $order->paid_at ? ' WIB' : '' }}</div></div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
@endsection

@push('modals')
<div class="confirm-overlay" id="cancelConfirmOverlay" hidden>
    <section class="confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="cancelConfirmTitle" aria-describedby="cancelConfirmDescription" tabindex="-1">
        <div class="confirm-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4m0 4h.01"/><path d="M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.1a2 2 0 0 0-3.4 0Z"/></svg></div>
        <h2 class="confirm-title" id="cancelConfirmTitle">Batalkan pesanan?</h2>
        <p class="confirm-description" id="cancelConfirmDescription">Status pesanan akan berubah menjadi Dibatalkan dan top-up tidak akan diproses. Lanjutkan?</p>
        <span class="confirm-order-code">{{ $order->order_code }}</span>
        <div class="confirm-actions">
            <button type="button" class="confirm-cancel" id="cancelConfirmBack">Kembali</button>
            <button type="button" class="confirm-proceed" id="cancelConfirmProceed">Batalkan pesanan</button>
        </div>
    </section>
</div>
@endpush

@push('scripts')
<script>
// Toast sukses tidak menggeser layout dan menutup otomatis.
    const successToast = document.getElementById('successToast');
    if (successToast) {
        let toastRemoved = false;
        const dismissToast = () => {
            if (toastRemoved) return;
            toastRemoved = true;
            successToast.classList.add('is-hiding');
            window.setTimeout(() => successToast.remove(), 240);
        };
        const toastTimer = window.setTimeout(dismissToast, 4500);
        successToast.querySelector('[data-toast-close]')?.addEventListener('click', () => {
            window.clearTimeout(toastTimer);
            dismissToast();
        });
    }

    // Tampilkan dialog khusus HRZPLAY hanya ketika admin memilih pembatalan.
    const statusForm = document.getElementById('orderStatusForm');
    const statusSelect = document.getElementById('status');
    const cancelConfirmOverlay = document.getElementById('cancelConfirmOverlay');
    const cancelConfirmDialog = cancelConfirmOverlay?.querySelector('.confirm-dialog');
    const cancelConfirmBack = document.getElementById('cancelConfirmBack');
    const cancelConfirmProceed = document.getElementById('cancelConfirmProceed');
    let previousStatusFocus = null;

    function closeCancelConfirmation() {
        if (!cancelConfirmOverlay || cancelConfirmOverlay.hidden) return;
        cancelConfirmOverlay.hidden = true;
        document.body.style.overflow = '';
        previousStatusFocus?.focus();
    }

    function openCancelConfirmation() {
        if (!cancelConfirmOverlay) return;
        previousStatusFocus = statusSelect;
        cancelConfirmOverlay.hidden = false;
        document.body.style.overflow = 'hidden';
        cancelConfirmBack?.focus();
    }

    statusForm?.addEventListener('submit', event => {
        if (statusSelect?.value === 'cancelled') {
            event.preventDefault();
            openCancelConfirmation();
        }
    });

    cancelConfirmBack?.addEventListener('click', closeCancelConfirmation);
    cancelConfirmOverlay?.addEventListener('click', event => {
        if (event.target === cancelConfirmOverlay) closeCancelConfirmation();
    });

    cancelConfirmProceed?.addEventListener('click', () => {
        if (!statusForm || statusSelect?.value !== 'cancelled') {
            closeCancelConfirmation();
            return;
        }
        cancelConfirmProceed.disabled = true;
        cancelConfirmProceed.textContent = 'Membatalkan...';
        statusForm.submit();
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            if (cancelConfirmOverlay && !cancelConfirmOverlay.hidden) {
                closeCancelConfirmation();
            }
        }

        // Jaga fokus tetap berada di dalam dialog saat dialog terbuka.
        if (event.key === 'Tab' && cancelConfirmOverlay && !cancelConfirmOverlay.hidden) {
            const focusable = [cancelConfirmBack, cancelConfirmProceed].filter(Boolean);
            if (!focusable.length) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
</script>
@endpush
