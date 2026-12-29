@extends('layouts.storefront')

{{-- Aset halaman akun. Naikkan versi saat mengubah CSS atau JS. --}}
@php
    $haAssetVersion = '3.2.0';
@endphp

@push('styles')
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="{{ asset('assets/account/account.css') }}?v={{ $haAssetVersion }}">
@endpush

@section('content')
    <main id="hrzAccount" aria-labelledby="haTitle" data-ha-title-en="@yield('account.titleEn', 'My account — HRZPLAY')">
        <div class="ha-bar">
            <nav aria-label="Lokasi halaman" data-ha-aria-en="Breadcrumb">
                <a href="{{ route('home') }}" data-ha-en="Home">Beranda</a>
                <span aria-hidden="true">/</span>
                @hasSection('account.breadcrumb')
                    <a href="{{ route('account.index') }}" data-ha-en="My account">Akun saya</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">@yield('account.breadcrumb')</span>
                @else
                    <span aria-current="page" data-ha-en="My account">Akun saya</span>
                @endif
            </nav>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" data-ha-en="Sign out">Keluar</button>
            </form>
        </div>

        {{-- Setiap halaman akun menyediakan satu judul h1 dengan id haTitle. --}}
        @yield('account.content')
    </main>
@endsection

@push('scripts')
    <script src="{{ asset('assets/account/account.js') }}?v={{ $haAssetVersion }}" defer></script>
@endpush
