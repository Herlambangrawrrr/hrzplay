@extends('layouts.admin')

@section('title', 'Dashboard Overview')

@section('breadcrumb')
    Workspace <span class="breadcrumb-separator">/</span><strong>Dashboard</strong>
@endsection

@push('styles')
<style>
/* Sidebar */

/* Original HRZPLAY symbol: keep its natural proportions, without the old H tile. */

/* Main shell */

/* Page intro */

.page-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 21px;
        }

.eyebrow { color: var(--cyan); font-size: 9px; font-weight: 850; letter-spacing: 1.7px; }

.page-heading h1 { margin: 8px 0 5px; color: #f1f6f8; font-size: clamp(24px, 2.3vw, 31px); font-weight: 820; letter-spacing: -1.2px; }

.page-heading p { margin: 0; color: var(--muted); font-size: 11px; line-height: 1.6; }

/* Live WIB clock */

.datetime-card {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            min-width: 246px;
            padding: 11px 15px;
            border: 1px solid rgba(98, 212, 235, .16);
            border-radius: 14px;
            background: linear-gradient(145deg, rgba(29, 49, 60, .9), rgba(24, 38, 48, .88));
            box-shadow: 0 8px 24px rgba(0, 0, 0, .12);
        }

.datetime-icon {
            display: grid;
            place-items: center;
            flex: 0 0 39px;
            width: 39px;
            height: 39px;
            border: 1px solid rgba(53, 185, 214, .16);
            border-radius: 12px;
            color: var(--cyan-bright);
            background: var(--cyan-soft);
        }

.datetime-icon svg { width: 19px; height: 19px; stroke: currentColor; }

.datetime-content { min-width: 0; }

.digital-clock {
            color: #edf8fb;
            font-family: "Manrope", ui-sans-serif, system-ui, sans-serif;
            font-size: 24px;
            font-weight: 800;
            line-height: 1.05;
            letter-spacing: .35px;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

.datetime-meta {
            display: flex;
            align-items: center;
            gap: 7px;
            margin-top: 5px;
            color: #91aab7;
            font-size: 10px;
            line-height: 1.3;
            white-space: nowrap;
        }

.datetime-live-dot {
            flex: 0 0 6px;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--green);
            box-shadow: 0 0 0 3px rgba(72, 201, 154, .10);
        }

.datetime-zone {
            margin-left: 2px;
            color: var(--cyan-bright);
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .65px;
        }

/* Welcome hero */

.welcome-card {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 176px;
            margin-bottom: 25px;
            padding: 28px 32px;
            overflow: hidden;
            border: 1px solid rgba(71, 155, 177, .25);
            border-radius: var(--radius-lg);
            background:
                radial-gradient(circle at 82% 43%, rgba(53, 185, 214, .18), transparent 25%),
                radial-gradient(circle at 100% 0%, rgba(42, 114, 135, .22), transparent 38%),
                linear-gradient(112deg, #1a3441 0%, #1a2c37 52%, #1b2933 100%);
            box-shadow: var(--shadow-card);
        }

.welcome-content { position: relative; z-index: 2; max-width: 620px; }

.welcome-chip { display: inline-flex; align-items: center; gap: 7px; padding: 6px 9px; border: 1px solid rgba(98, 212, 235, .2); border-radius: 99px; color: #8ce3f1; background: rgba(53, 185, 214, .09); font-size: 9px; font-weight: 800; letter-spacing: .8px; }

.welcome-chip span { width: 6px; height: 6px; border-radius: 50%; background: var(--green); box-shadow: 0 0 0 4px rgba(72, 201, 154, .12); }

.welcome-content h2 { margin: 14px 0 7px; color: #f1f7f9; font-size: clamp(21px, 2vw, 27px); font-weight: 820; letter-spacing: -.8px; }

.welcome-content p { max-width: 590px; margin: 0; color: #a8bdc8; font-size: 11px; line-height: 1.75; }

.welcome-actions { display: flex; flex-wrap: wrap; gap: 9px; margin-top: 17px; }

.welcome-action { display: inline-flex; align-items: center; gap: 7px; min-height: 34px; padding: 0 11px; border: 1px solid rgba(159, 207, 220, .2); border-radius: 9px; color: #d6e7ed; background: rgba(10, 25, 33, .2); font-size: 9px; font-weight: 750; transition: .2s; }

.welcome-action:hover { border-color: rgba(98, 212, 235, .55); color: #fff; background: rgba(53, 185, 214, .12); }

.welcome-action svg { width: 13px; height: 13px; stroke: currentColor; }

.welcome-visual {
            position: absolute;
            top: 50%;
            right: 6%;
            display: grid;
            place-items: center;
            width: 190px;
            height: 190px;
            border: 1px solid rgba(98, 212, 235, .12);
            border-radius: 50%;
            transform: translateY(-50%);
        }

.welcome-visual::before,
.welcome-visual::after { position: absolute; border: 1px solid rgba(98, 212, 235, .13); border-radius: 50%; content: ""; }

.welcome-visual::before { inset: 17px; }

.welcome-visual::after { inset: 37px; }

.welcome-logo-mark {
            position: relative;
            z-index: 1;
            display: block;
            width: clamp(96px, 8vw, 126px);
            max-width: 68%;
            height: auto;
            object-fit: contain;
            filter: drop-shadow(0 0 24px rgba(53, 185, 214, .18));
        }

/* Stat cards */

.section-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 0 0 13px; }

.section-heading h3 { margin: 0; color: #eaf1f4; font-size: 13px; font-weight: 780; letter-spacing: -.2px; }

.section-heading p { margin: 5px 0 0; color: var(--muted-2); font-size: 10px; }

.section-hint { color: var(--muted-2); font-size: 9px; }

.stats-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 13px; margin-bottom: 17px; }

.stat-card {
            position: relative;
            min-width: 0;
            padding: 17px 17px 15px;
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: linear-gradient(145deg, rgba(29, 44, 55, .96), rgba(24, 37, 47, .96));
            box-shadow: 0 9px 26px rgba(0, 0, 0, .1);
            transition: transform .22s, border-color .22s, box-shadow .22s;
        }

.stat-card:hover { transform: translateY(-4px); border-color: rgba(98, 178, 198, .32); box-shadow: 0 16px 32px rgba(0, 0, 0, .18); }

.stat-card::after { position: absolute; right: -28px; bottom: -43px; width: 105px; height: 105px; border: 1px solid rgba(98, 212, 235, .055); border-radius: 50%; content: ""; }

.stat-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }

.stat-icon { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 12px; color: var(--cyan); background: var(--cyan-soft); }

.stat-icon svg { width: 17px; height: 17px; stroke: currentColor; }

.stat-mini { color: #718895; font-size: 9px; }

.stat-label { margin-top: 14px; color: #9aadb9; font-size: 10px; font-weight: 600; }

.stat-value { margin-top: 5px; color: #f0f5f7; font-size: clamp(22px, 2vw, 27px); font-weight: 850; letter-spacing: -1.1px; overflow-wrap: anywhere; }

.stat-note { margin-top: 6px; color: #738895; font-size: 9px; line-height: 1.45; }

.stat-card.amber .stat-icon { color: var(--amber); background: var(--amber-soft); }

.stat-card.green .stat-icon { color: var(--green); background: var(--green-soft); }

.stat-card.violet .stat-icon { color: var(--violet); background: var(--violet-soft); }

.stat-card.red .stat-icon { color: var(--red); background: var(--red-soft); }

/* Revenue strip */

.revenue-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 19px;
            padding: 18px 21px;
            border: 1px solid rgba(72, 201, 154, .17);
            border-radius: 16px;
            background: linear-gradient(100deg, rgba(28, 57, 53, .55), rgba(25, 42, 49, .96) 60%, rgba(28, 43, 52, .96));
        }

.revenue-main { display: flex; align-items: center; gap: 13px; min-width: 0; }

.revenue-icon { display: grid; place-items: center; flex: 0 0 42px; width: 42px; height: 42px; border-radius: 13px; color: var(--green); background: var(--green-soft); }

.revenue-icon svg { width: 19px; height: 19px; stroke: currentColor; }

.revenue-label { color: #9db3b8; font-size: 10px; font-weight: 650; }

.revenue-value { margin-top: 4px; color: #68dbaf; font-size: 23px; font-weight: 850; letter-spacing: -.8px; }

.revenue-note { margin-top: 3px; color: #7f9999; font-size: 9px; line-height: 1.5; }

.verified-pill { display: inline-flex; align-items: center; gap: 7px; padding: 8px 10px; border: 1px solid rgba(72, 201, 154, .18); border-radius: 9px; color: #83dcb8; background: rgba(72, 201, 154, .08); font-size: 9px; font-weight: 800; letter-spacing: .45px; white-space: nowrap; }

.verified-pill svg { width: 13px; height: 13px; stroke: currentColor; }

/* Analytics */

.analytics-grid { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(280px, .85fr); gap: 15px; margin-bottom: 19px; }

.panel { min-width: 0; padding: 19px; border: 1px solid var(--line); border-radius: 17px; background: linear-gradient(145deg, rgba(27, 41, 51, .96), rgba(24, 37, 47, .97)); box-shadow: var(--shadow-card); }

.panel-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 20px; }

.panel-heading h3 { margin: 0; color: #e8f0f4; font-size: 12px; font-weight: 780; }

.panel-heading p { margin: 5px 0 0; color: var(--muted-2); font-size: 9px; line-height: 1.5; }

.panel-tag { padding: 6px 9px; border: 1px solid var(--line); border-radius: 8px; color: #9eb2be; background: rgba(255, 255, 255, .035); font-size: 8px; font-weight: 800; letter-spacing: .55px; white-space: nowrap; }

.chart-area {
            position: relative;
            display: flex;
            align-items: stretch;
            justify-content: space-around;
            gap: 12px;
            height: 194px;
            padding: 13px 5px 0;
            border-bottom: 1px solid var(--line-strong);
            background: repeating-linear-gradient(to bottom, transparent 0, transparent 46px, rgba(159, 185, 199, .065) 47px, transparent 48px);
        }

.chart-column { display: flex; flex: 1; flex-direction: column; align-items: center; justify-content: flex-end; min-width: 0; }

.chart-value { margin-bottom: 7px; color: #a9bdc8; font-size: 9px; font-weight: 750; }

.chart-track { display: flex; align-items: flex-end; justify-content: center; width: 100%; height: 140px; }

.chart-bar { position: relative; width: min(34px, 66%); min-height: 3px; border-radius: 8px 8px 3px 3px; background: linear-gradient(180deg, #66d8eb 0%, #35b9d6 48%, #2589a6 100%); box-shadow: 0 5px 16px rgba(53, 185, 214, .11); transition: filter .2s, transform .2s; }

.chart-column:hover .chart-bar { filter: brightness(1.15); transform: scaleX(1.08); }

.chart-label { margin-top: 10px; color: #8096a3; font-size: 9px; }

.chart-footer { display: flex; justify-content: space-between; gap: 10px; margin-top: 13px; color: #718794; font-size: 8px; letter-spacing: .45px; }

.status-list { display: grid; gap: 17px; }

.status-row { display: grid; gap: 8px; }

.status-info { display: flex; align-items: center; justify-content: space-between; gap: 10px; color: #a5b7c1; font-size: 10px; }

.status-info strong { color: #e3edf1; font-size: 10px; font-weight: 800; }

.status-info strong span { margin-left: 4px; color: #718894; font-size: 9px; font-weight: 600; }

.status-name { display: inline-flex; align-items: center; gap: 8px; }

.status-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--cyan); }

.status-dot.pending { background: var(--amber); }

.status-dot.processing { background: var(--cyan); }

.status-dot.completed { background: var(--green); }

.status-dot.other { background: var(--red); }

.progress-track { height: 7px; overflow: hidden; border-radius: 99px; background: #2b3a44; }

.progress-fill { height: 100%; border-radius: inherit; transition: width .4s ease; }

.progress-fill.pending { background: linear-gradient(90deg, #d79a3e, #f1c36c); }

.progress-fill.processing { background: linear-gradient(90deg, #258eaa, #59d0e7); }

.progress-fill.completed { background: linear-gradient(90deg, #269d75, #5bd5a8); }

.progress-fill.other { background: linear-gradient(90deg, #b95e67, #ec9296); }

.status-empty { padding: 25px 10px; color: var(--muted); text-align: center; font-size: 10px; line-height: 1.7; }

/* Orders */

.orders-panel { padding: 0; overflow: hidden; }

.orders-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 19px 20px; border-bottom: 1px solid var(--line); }

.orders-heading h3 { margin: 0; color: #e8f0f4; font-size: 12px; font-weight: 780; }

.orders-heading p { margin: 5px 0 0; color: var(--muted-2); font-size: 9px; }

.table-wrap { width: 100%; overflow-x: auto; }

table { width: 100%; border-collapse: collapse; white-space: nowrap; }

thead th { padding: 12px 17px; color: #7f96a4; background: rgba(255,255,255,.018); text-align: left; font-size: 8px; font-weight: 850; letter-spacing: .8px; text-transform: uppercase; }

tbody td { padding: 14px 17px; border-top: 1px solid rgba(159,185,199,.075); color: #b2c2cb; font-size: 10px; vertical-align: middle; }

tbody tr { transition: background .18s; }

tbody tr:hover { background: rgba(255,255,255,.025); }

.order-cell { display: flex; align-items: center; gap: 10px; min-width: 200px; }

.order-game-mark { display: grid; place-items: center; flex: 0 0 34px; width: 34px; height: 34px; border: 1px solid rgba(53,185,214,.14); border-radius: 11px; color: var(--cyan-bright); background: var(--cyan-soft); font-size: 10px; font-weight: 850; }

.order-code { color: #e4edf1; font-size: 10px; font-weight: 800; }

.table-sub { display: block; max-width: 210px; margin-top: 4px; overflow: hidden; color: #728895; font-size: 8px; text-overflow: ellipsis; }

.customer-main { color: #d4e0e6; font-size: 10px; font-weight: 650; }

.customer-id { color: #748a97; font-size: 9px; }

.table-amount { color: #edf4f7; font-size: 10px; font-weight: 800; }

.payment-sub { display: block; margin-top: 4px; color: #7e929e; font-size: 8px; font-weight: 600; }

.status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 6px 8px; border-radius: 7px; font-size: 8px; font-weight: 800; }

.status-badge::before { width: 5px; height: 5px; border-radius: 50%; background: currentColor; content: ""; }

.status-badge.pending { color: var(--amber); background: var(--amber-soft); }

.status-badge.processing { color: var(--cyan-bright); background: var(--cyan-soft); }

.status-badge.completed { color: var(--green); background: var(--green-soft); }

.status-badge.cancelled,
.status-badge.failed { color: var(--red); background: var(--red-soft); }

.date-main { color: #c1cfd6; font-size: 9px; }

.date-sub { display: block; margin-top: 4px; color: #728895; font-size: 8px; }

.empty-orders { padding: 45px 20px; text-align: center; }

.empty-orders-icon { display: grid; place-items: center; width: 46px; height: 46px; margin: 0 auto 13px; border: 1px solid var(--line); border-radius: 15px; color: var(--cyan); background: var(--cyan-soft); }

.empty-orders-icon svg { width: 21px; height: 21px; stroke: currentColor; }

.empty-orders strong { display: block; color: #dbe6eb; font-size: 11px; }

.empty-orders p { margin: 6px 0 0; color: var(--muted); font-size: 9px; }

/* Responsive */

@media (max-width: 1370px) {
.stats-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}

@media (max-width: 820px) {
.analytics-grid { grid-template-columns: 1fr; }
}

@media (max-width: 620px) {
.page-heading { align-items: flex-start; flex-direction: column; gap: 13px; }
.page-heading h1 { font-size: 24px; }
.datetime-card { min-width: 0; padding: 9px 12px; gap: 10px; }
.datetime-icon { flex-basis: 35px; width: 35px; height: 35px; }
.digital-clock { font-size: 22px; }
.datetime-meta { font-size: 9px; }
.welcome-card { min-height: 174px; padding: 22px 20px; }
.welcome-content { max-width: 100%; padding-right: 9px; }
.welcome-content h2 { font-size: 21px; }
.welcome-content p { max-width: 430px; font-size: 10px; }
.welcome-visual { right: -83px; opacity: .45; }
.stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px; }
.stat-card { padding: 13px; border-radius: 14px; }
.stat-value { font-size: 23px; }
.revenue-card { align-items: flex-start; padding: 15px; }
.revenue-value { font-size: 20px; }
.verified-pill { padding: 7px; font-size: 0; }
.verified-pill svg { width: 15px; height: 15px; }
.panel { padding: 15px; }
.chart-area { gap: 5px; height: 175px; }
.chart-track { height: 124px; }
.orders-heading { padding: 16px; }
}

@media (max-width: 360px) {
.stats-grid { grid-template-columns: 1fr; }
.welcome-actions { gap: 7px; }
}

/* ==========================================================
           HRZPLAY TYPOGRAPHY SYSTEM
           Display / headings : Manrope
           Body / interface  : DM Sans
           ========================================================== */

.page-heading h1,
.welcome-content h2,
.section-heading h3,
.panel-heading h3,
.orders-heading h3,
.stat-value,
.revenue-value,
.empty-orders strong {
            font-family: "Manrope", ui-sans-serif, system-ui, sans-serif;
            font-optical-sizing: auto;
        }

.page-heading h1 {
            font-weight: 800;
            letter-spacing: -.9px;
            line-height: 1.18;
        }

.welcome-content h2 {
            font-weight: 800;
            letter-spacing: -.65px;
            line-height: 1.25;
        }

.section-heading h3,
.panel-heading h3,
.orders-heading h3 {
            font-weight: 700;
            letter-spacing: -.25px;
            line-height: 1.35;
        }

.stat-value,
.revenue-value {
            font-weight: 800;
            font-variant-numeric: tabular-nums;
        }

.stat-value { letter-spacing: -.8px; }

.revenue-value { letter-spacing: -.55px; }

/* Make frequently read navigation and dashboard information easier to scan. */

.page-heading p { font-size: 12px; }

.welcome-content p { font-size: 12px; }

.section-heading p { font-size: 11px; }

.stat-label { font-size: 11px; }

.stat-note { font-size: 10px; }

.revenue-label { font-size: 11px; }

.revenue-note { font-size: 10px; }

.panel-heading p { font-size: 10px; }

.status-info { font-size: 11px; }

.status-info strong { font-size: 11px; }

.chart-label { font-size: 10px; }

thead th { font-size: 9px; }

tbody td { font-size: 11px; }

.table-sub { font-size: 9px; }

.order-code { font-size: 11px; }

.customer-main { font-size: 11px; }

.customer-id { font-size: 10px; }

.table-amount { font-size: 11px; }

.payment-sub { font-size: 9px; }

.status-badge { font-size: 9px; }

.date-main { font-size: 10px; }

.date-sub { font-size: 9px; }

/* Preserve comfortable sizing on narrow screens. */

@media (max-width: 620px) {
.welcome-content p { font-size: 11px; }
}
</style>
@endpush

@section('content')
@php
    $statusLabels = [
        'pending' => 'Menunggu',
        'processing' => 'Diproses',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'failed' => 'Gagal',
    ];

    $paymentLabels = [
        'unpaid' => 'Belum dibayar',
        'paid' => 'Sudah dibayar',
        'failed' => 'Pembayaran gagal',
        'refunded' => 'Dikembalikan',
    ];

@endphp

<div class="page-heading">
            <div>
                <span class="eyebrow">OVERVIEW / CONTROL CENTER</span>
                <h1>Dashboard Overview</h1>
                <p>Pantau aktivitas dan performa operasional HRZPLAY dalam satu tempat.</p>
            </div>

        </div>

        <section class="welcome-card">
            <div class="welcome-content">
                <span class="welcome-chip"><span></span> HRZPLAY CONTROL CENTER</span>
                <h2 id="adminGreeting" data-admin-name="{{ auth()->user()->name }}">Selamat datang kembali, {{ auth()->user()->name }}!</h2>
                <p>Semoga harimu menyenangkan! Yuk, pantau pesanan, transaksi, dan aktivitas terbaru tokomu dari sini.</p>
                <div class="welcome-actions">
                    <a href="{{ route('home') }}" class="welcome-action">
                        <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 4h6v6M20 4l-9 9"/><path d="M18 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h5"/></svg>
                        Lihat storefront
                    </a>
                    <span class="welcome-action" style="cursor:default;opacity:.75;">
                        <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v4l3 2"/><circle cx="12" cy="12" r="9"/></svg>
                        Ringkasan diperbarui saat halaman dibuka
                    </span>
                </div>
            </div>
            <div class="welcome-visual" aria-hidden="true">
                <img
                    class="welcome-logo-mark"
                    src="{{ asset('assets/images/HRZPLAY LOGO.webp') }}"
                    alt=""
                    width="126"
                    height="60"
                >
            </div>
        </section>

        <div class="section-heading">
            <div>
                <h3>Ringkasan bisnis</h3>
                <p>Ikhtisar aktivitas toko berdasarkan data yang tersimpan.</p>
            </div>
        </div>

        <section class="stats-grid">
            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14M5 12h14M5 17h9"/><rect x="3" y="3" width="18" height="18" rx="4"/></svg></span>
                    <span class="stat-mini">ALL TIME</span>
                </div>
                <div class="stat-label">Total Pesanan</div>
                <div class="stat-value">{{ number_format($totalOrders, 0, ',', '.') }}</div>
                <div class="stat-note">Seluruh pesanan yang tercatat</div>
            </article>

            <article class="stat-card amber">
                <div class="stat-top">
                    <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                    <span class="stat-mini">ACTION NEEDED</span>
                </div>
                <div class="stat-label">Menunggu</div>
                <div class="stat-value">{{ number_format($pendingOrders, 0, ',', '.') }}</div>
                <div class="stat-note">Pesanan berstatus pending</div>
            </article>

            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7v5h-5"/><path d="M19 12a7 7 0 1 1-2-5"/></svg></span>
                    <span class="stat-mini">IN PROGRESS</span>
                </div>
                <div class="stat-label">Diproses</div>
                <div class="stat-value">{{ number_format($processingOrders, 0, ',', '.') }}</div>
                <div class="stat-note">Pesanan sedang ditangani</div>
            </article>

            <article class="stat-card green">
                <div class="stat-top">
                    <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/><circle cx="12" cy="12" r="9"/></svg></span>
                    <span class="stat-mini">COMPLETED</span>
                </div>
                <div class="stat-label">Pesanan Selesai</div>
                <div class="stat-value">{{ number_format($completedOrders, 0, ',', '.') }}</div>
                <div class="stat-note">Pesanan berstatus completed</div>
            </article>

            <article class="stat-card violet">
                <div class="stat-top">
                    <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 11a3 3 0 1 0 0-6M17 14a5.5 5.5 0 0 1 4.5 5.5"/></svg></span>
                    <span class="stat-mini">COMMUNITY</span>
                </div>
                <div class="stat-label">Total Pelanggan</div>
                <div class="stat-value">{{ number_format($totalCustomers, 0, ',', '.') }}</div>
                <div class="stat-note">Akun dengan role customer</div>
            </article>
        </section>

        <section class="revenue-card">
            <div class="revenue-main">
                <div class="revenue-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18M7 15h3"/></svg></div>
                <div>
                    <div class="revenue-label">Pendapatan terkonfirmasi</div>
                    <div class="revenue-value">Rp {{ number_format($paidRevenue, 0, ',', '.') }}</div>
                    <div class="revenue-note">Akumulasi pesanan dengan status pembayaran paid.</div>
                </div>
            </div>
            <span class="verified-pill"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg> PAYMENT VERIFIED</span>
        </section>

        <section class="analytics-grid">
            <article class="panel">
                <div class="panel-heading">
                    <div>
                        <h3>Aktivitas pesanan</h3>
                        <p>Jumlah pesanan selama enam bulan terakhir.</p>
                    </div>
                    <span class="panel-tag">6 BULAN TERAKHIR</span>
                </div>

                <div class="chart-area">
                    @foreach ($monthlyOrders as $month)
                        <div class="chart-column">
                            <span class="chart-value">{{ $month['total'] }}</span>
                            <div class="chart-track">
                                <div class="chart-bar" style="height: {{ $month['height'] }}%;" title="{{ $month['total'] }} pesanan"></div>
                            </div>
                            <span class="chart-label">{{ $month['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="chart-footer">
                    <span>SUMBER: DATABASE PESANAN</span>
                    <span>UPDATE SAAT HALAMAN DIMUAT</span>
                </div>
            </article>

            <article class="panel">
                <div class="panel-heading">
                    <div>
                        <h3>Distribusi pesanan</h3>
                        <p>Komposisi berdasarkan status pesanan.</p>
                    </div>
                    <span class="panel-tag">{{ number_format($totalOrders, 0, ',', '.') }} TOTAL</span>
                </div>

                @if ($totalOrders > 0)
                    <div class="status-list">
                        @foreach ($statusBreakdown as $status)
                            <div class="status-row">
                                <div class="status-info">
                                    <span class="status-name"><span class="status-dot {{ $status['key'] }}"></span>{{ $status['label'] }}</span>
                                    <strong>{{ number_format($status['count'], 0, ',', '.') }}<span>{{ $status['percentage'] }}%</span></strong>
                                </div>
                                <div class="progress-track">
                                    <div class="progress-fill {{ $status['key'] }}" style="width: {{ $status['percentage'] }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="status-empty">Belum ada transaksi yang tercatat. Distribusi status akan muncul setelah pesanan dibuat.</div>
                @endif
            </article>
        </section>

        <section class="panel orders-panel">
            <div class="orders-heading">
                <div>
                    <h3>Pesanan terbaru</h3>
                    <p>Delapan pesanan terakhir yang masuk ke HRZPLAY.</p>
                </div>
                <span class="panel-tag">LATEST ORDERS</span>
            </div>

            @if ($recentOrders->isNotEmpty())
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Pesanan</th>
                                <th>Pelanggan / ID Tujuan</th>
                                <th>Game</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentOrders as $order)
                                <tr>
                                    <td>
                                        <div class="order-cell">
                                            <div class="order-game-mark">{{ strtoupper(substr($order->game?->initial ?? 'G', 0, 3)) }}</div>
                                            <div>
                                                <div class="order-code">{{ $order->order_code }}</div>
                                                <span class="table-sub">{{ $order->items->pluck('product_name')->implode(', ') ?: 'Produk tidak tersedia' }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="customer-main">{{ $order->customer_email ?: 'Guest checkout' }}</span>
                                        <span class="table-sub customer-id">ID: {{ $order->game_user_id }}@if ($order->game_zone_id) / {{ $order->game_zone_id }}@endif</span>
                                    </td>
                                    <td>{{ $order->game?->name ?? 'Game tidak tersedia' }}</td>
                                    <td>
                                        <span class="table-amount">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                                        <span class="payment-sub">{{ $paymentLabels[$order->payment_status] ?? ucfirst($order->payment_status) }}</span>
                                    </td>
                                    <td><span class="status-badge {{ $order->status }}">{{ $statusLabels[$order->status] ?? ucfirst($order->status) }}</span></td>
                                    <td>
                                        <span class="date-main">{{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}</span>
                                        <span class="date-sub">WIB</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-orders">
                    <div class="empty-orders-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14M5 12h14M5 17h8"/><rect x="3" y="3" width="18" height="18" rx="3"/></svg></div>
                    <strong>Belum ada pesanan</strong>
                    <p>Pesanan pelanggan akan muncul di bagian ini setelah transaksi dibuat.</p>
                </div>
            @endif
        </section>
@endsection

@push('scripts')
<script>
(function initHrzplayGreeting() {
    const greetingElement = document.getElementById('adminGreeting');
    if (!greetingElement) return;

    const adminName = greetingElement.dataset.adminName?.trim() || 'Admin';
    const hourFormatter = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Jakarta', hour: '2-digit', hourCycle: 'h23'
    });
    let lastGreetingPeriod = '';

    function updateGreeting() {
        const hour = Number(hourFormatter.format(new Date()));
        let period;
        if (hour >= 4 && hour < 11) period = 'pagi';
        else if (hour >= 11 && hour < 15) period = 'siang';
        else if (hour >= 15 && hour < 18) period = 'sore';
        else period = 'malam';

        if (period !== lastGreetingPeriod) {
            greetingElement.textContent = `Selamat ${period}, ${adminName}!`;
            lastGreetingPeriod = period;
        }
    }

    updateGreeting();
    window.setInterval(updateGreeting, 60 * 1000);
})();
</script>
@endpush
