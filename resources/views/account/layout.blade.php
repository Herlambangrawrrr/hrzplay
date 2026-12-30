@extends('layouts.storefront')

{{-- HRZPLAY — Shared Account Layout --}}
@php
    $haAssetVersion = '3.5.0';
@endphp

@push('styles')
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet"
        href="{{ asset('assets/account/account.css') }}?v={{ $haAssetVersion }}">
@endpush

@section('content')
    <main id="hrzAccount"
        aria-labelledby="haTitle"
        data-ha-title-en="@yield('account.titleEn', 'My account — HRZPLAY')">

        {{-- Breadcrumb & session action --}}
        <div class="ha-bar">
            <nav aria-label="Lokasi halaman" data-ha-aria-en="Breadcrumb">
                <a href="{{ route('home') }}" data-ha-en="Home">
                    Beranda
                </a>

                <span aria-hidden="true">/</span>

                @hasSection('account.breadcrumb')
                    <a href="{{ route('account.index') }}" data-ha-en="My account">
                        Akun saya
                    </a>

                    <span aria-hidden="true">/</span>

                    <span aria-current="page">
                        @yield('account.breadcrumb')
                    </span>
                @else
                    <span aria-current="page" data-ha-en="My account">
                        Akun saya
                    </span>
                @endif
            </nav>

            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <button type="submit" data-ha-en="Sign out">
                    Keluar
                </button>
            </form>
        </div>

        {{-- Shared account navigation --}}
        <nav class="ha-account-nav"
            aria-label="Navigasi akun"
            data-ha-aria-en="Account navigation">

            <a href="{{ route('account.index') }}"
                @class([
                    'ha-account-nav-link',
                    'is-active' => request()->routeIs('account.index'),
                ])
                @if(request()->routeIs('account.index'))
                    aria-current="page"
                @endif
                data-ha-en="Overview">
                Ringkasan
            </a>

            <a href="{{ route('account.transactions') }}"
                @class([
                    'ha-account-nav-link',
                    'is-active' => request()->routeIs('account.transactions'),
                ])
                @if(request()->routeIs('account.transactions'))
                    aria-current="page"
                @endif
                data-ha-en="Transaction history">
                Riwayat transaksi
            </a>
            <a href="{{ route('account.game-accounts') }}"
                @class(['ha-account-nav-link', 'is-active' => request()->routeIs('account.game-accounts*')])
                @if(request()->routeIs('account.game-accounts*')) aria-current="page" @endif
                data-ha-en="Game accounts">Akun game</a>
            <a href="{{ route('account.profile') }}"
                @class(['ha-account-nav-link', 'is-active' => request()->routeIs('account.profile*')])
                @if(request()->routeIs('account.profile*')) aria-current="page" @endif
                data-ha-en="Profile">Profil</a>
        </nav>

        {{-- Account page content --}}
        @yield('account.content')

    </main>
@endsection

@push('scripts')
    <script
        src="{{ asset('assets/account/account.js') }}?v={{ $haAssetVersion }}"
        defer>
    </script>
@endpush