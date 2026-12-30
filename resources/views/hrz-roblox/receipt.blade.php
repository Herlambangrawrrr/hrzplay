@extends('layouts.storefront')
@section('title', 'Pesanan Roblox — HRZPLAY')
@section('description', 'Detail pembelian Robux dan status pembayaran HRZPLAY.')

@section('content')
    @php
        $bill = \App\View\InvoicePresentation::roblox($order, $row, $underReview, $canPay, $ready);
    @endphp
    @include('orders.partials.invoice')
@endsection

@push('scripts')
    @if ($bill->pay)
        <script src="{{ $js }}" data-client-key="{{ $client }}" defer></script>
    @endif
    @if ($bill->pay || $bill->sync)
        <script src="{{ asset('hrz-roblox/payment.js') }}?v=2" defer></script>
    @endif
@endpush
