@extends('layouts.storefront')
@section('title', 'Pesanan Roblox — HRZPLAY')
@section('description', 'Status pesanan Roblox di HRZPLAY.')
@section('content')
@php
    $test = $row->mode === 'sandbox';
    $method = config('hrz_robux.methods.'.($row->payment_choice ?? 'all'), ['Semua metode', []]);
    $paid = $order->payment_status === 'paid';
    $expired = now()->gte(\Carbon\Carbon::parse($row->expires_at));
    $closed = in_array($order->status,['cancelled','failed'],true);
    $title = match (true) {
        $row->state === 'review' => 'Perlu pemeriksaan',
        $order->payment_status === 'refunded' => 'Dana dikembalikan',
        $paid && $test => 'Pembayaran uji berhasil',
        $paid && $order->status === 'completed' => 'Pesanan selesai',
        $paid => 'Pembayaran diterima',
        $closed || $row->state === 'cancel' => 'Pesanan dibatalkan',
        $row->state === 'deny' => 'Pembayaran ditolak',
        $expired || $row->state === 'expire' => 'Batas waktu terlewati',
        default => 'Menunggu pembayaran',
    };
    $money = fn ($n) => 'Rp'.number_format($n,0,',','.');
@endphp
<link rel="stylesheet" href="{{ asset('hrz-roblox/invoice.css') }}">
<div class="rbx" id="rbx">
    <div class="rbInvoice" data-channels="{{ implode(',', $method[1]) }}" data-pay="{{ route('hrz.rbx.pay',$row->reference,false) }}" data-sync="{{ route('hrz.rbx.sync',$row->reference,false) }}">
        @csrf
        <p class="rbOrderId">{{ $row->reference }}</p>
        <h1>{{ $title }}</h1>
        <p>Roblox &nbsp; / &nbsp; Midtrans {{ $test ? 'Sandbox' : '' }}</p>
        <dl>
            <div><dt>Username</dt><dd>&#64;{{ $order->game_user_id }}</dd></div>
            <div><dt>ID Roblox</dt><dd>{{ $row->profile_id }}</dd></div>
            <div><dt>Jumlah</dt><dd>{{ number_format($row->robux,0,',','.') }} Robux</dd></div>
            @if ($row->regular > $row->total)
            <div><dt>Harga reguler</dt><dd>{{ $money($row->regular) }}</dd></div>
            <div class="rbSave"><dt>{{ !empty($row->used_voucher) ? 'Diskon kode promo' : 'Diskon peluncuran' }}</dt><dd>−{{ $money($row->regular - $row->total) }}</dd></div>
            @endif
            @if ($row->payment_type)
            <div><dt>Metode</dt><dd>{{ strtoupper(str_replace('_',' ',$row->payment_type)) }}</dd></div>
            @endif
            @if ($canPay)
            <div><dt>Batas bayar</dt><dd>{{ \Carbon\Carbon::parse($row->expires_at)->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</dd></div>
            @endif
        </dl>
        <div class="rbTotal"><span>Total</span><strong>{{ $money($row->total) }}</strong></div>
        @if ($test)
            <p class="rbTest">Pesanan uji. Tidak ada penagihan atau pengiriman Robux sungguhan.</p>
        @elseif ($paid && $order->status !== 'completed')
            <p class="rbDetail">Status pengiriman akan diperbarui oleh admin setelah pesanan diproses.</p>
        @endif
        @if (!$ready && !$paid)
            <p class="rbDetail">Pembayaran belum tersedia. Simpan tautan ini dan cek kembali nanti.</p>
        @elseif ($canPay && $ready)
            @if (!empty($method[1]))
                <p class="rbDetail">Pilihan awal di Snap &middot; {{ $method[0] }}</p>
                <label class="rbChoice"><input id="rbAll" type="checkbox"> Tampilkan semua metode jika pilihanmu tidak tersedia</label>
            @endif
            <button type="button" id="rbPay" class="rbPrimary">{{ $test ? 'Bayar di Sandbox' : 'Bayar sekarang' }}</button>
            <script src="{{ $js }}" data-client-key="{{ $client }}" defer></script>
        @endif
        <p id="rbResult" role="status" class="rbDetail" hidden></p>
        @if ($ready && !in_array($order->payment_status, ['paid','refunded'],true))
            <button id="rbSync" class="rbLink" type="button">Cek status pembayaran</button>
        @endif
        <a href="{{ route('games.show','roblox') }}" class="rbLink">Kembali ke Roblox</a>
    </div>
    <script src="{{ asset('hrz-roblox/payment.js') }}?v=2" defer></script>
</div>
@endsection
