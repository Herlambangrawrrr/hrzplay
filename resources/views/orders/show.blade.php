@extends('layouts.storefront')
@section('title', 'Detail Pesanan — HRZPLAY')
@section('description', 'Detail pembelian, status pesanan, dan pembayaran HRZPLAY.')

@section('content')
    @php
        $bill = \App\View\InvoicePresentation::regular($order, $underReview);
    @endphp
    @include('orders.partials.invoice')
@endsection
