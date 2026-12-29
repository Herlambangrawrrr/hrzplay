@extends('account.layout')
@section('title', 'Riwayat transaksi — HRZPLAY')
@section('account.titleEn', 'Transaction history — HRZPLAY')
@section('account.breadcrumb', 'Riwayat transaksi')
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/account/transactions.css') }}?v=3.3.0">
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
        <div><h1 id="haTitle" data-ha-en="Transaction history">Riwayat transaksi</h1><p data-ha-en="Track and manage your orders.">Pantau seluruh pesananmu.</p></div>
        <a class="ha-secondary" href="{{ route('account.index') }}" data-ha-en="Overview">Ringkasan akun</a>
    </header>
    <form class="ha-history-filter" method="GET" action="{{ route('account.transactions') }}">
        <label><span data-ha-en="Search">Cari transaksi</span><input name="q" type="search" maxlength="100" value="{{ $q }}" placeholder="Kode pesanan, game, produk"></label>
        <label><span data-ha-en="Status">Status</span><select name="status">@foreach($states as $key=>$label)<option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>@endforeach</select></label>
        <label><span data-ha-en="Period">Periode</span><select name="period">@foreach(['all'=>'Semua waktu','7'=>'7 hari terakhir','30'=>'30 hari terakhir','90'=>'90 hari terakhir'] as $key=>$label)<option value="{{ $key }}" @selected((string)$period === (string)$key)>{{ $label }}</option>@endforeach</select></label>
        <button class="ha-primary" type="submit" data-ha-en="Apply">Terapkan</button>
        <a href="{{ route('account.transactions') }}" data-ha-en="Reset">Reset</a>
    </form>
    <p class="ha-history-count">{{ $transactions->total() }} transaksi ditemukan</p>
    @forelse($months as $month=>$rows)
        <section class="ha-history-month">
            <h2>{{ $rows->first()['created_at']?->copy()->locale('id')->translatedFormat('F Y') ?? 'Tanggal tidak tersedia' }}</h2>
            <ul class="ha-orders" role="list">
                @foreach($rows as $order)
                    <li>@include('account.partials.order', ['order'=>$order,'featured'=>false,'rowKey'=>'history-'.$month.'-'.$loop->index,'showInvoice'=>true])</li>
                @endforeach
            </ul>
        </section>
    @empty
        <div class="ha-history-empty"><h2 data-ha-en="No transactions found">Transaksi tidak ditemukan</h2><p data-ha-en="Try another search or filter.">Coba kata kunci atau filter lain.</p><a href="{{ route('account.transactions') }}">Reset filter</a> · <a href="{{ route('games.index') }}">Lihat katalog game</a></div>
    @endforelse
    @if($transactions->hasPages())
        <nav class="ha-history-pages" aria-label="Halaman transaksi">
            @if($transactions->previousPageUrl())<a href="{{ $transactions->previousPageUrl() }}">Sebelumnya</a>@endif
            <span>Halaman {{ $transactions->currentPage() }} / {{ $transactions->lastPage() }}</span>
            @if($transactions->nextPageUrl())<a href="{{ $transactions->nextPageUrl() }}">Berikutnya</a>@endif
        </nav>
    @endif
    <p class="ha-history-guest">Pesanan tanpa login? Gunakan fitur Cek pesanan di topbar untuk mengakses invoice tamu.</p>
</section>
@endsection
