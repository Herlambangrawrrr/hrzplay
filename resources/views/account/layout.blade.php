@extends('layouts.storefront')

{{-- HRZPLAY — Shared Account Layout --}}
@prepend('styles')
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet"
        href="{{ asset('assets/account/account.css') }}?v=3.7.4.3-rc1">
@endprepend

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/account/dialogs.css') }}?v=3.7.4.7.5-rc2">
@endpush

@section('content')
    <main id="hrzAccount"
        aria-labelledby="haTitle"
        data-ha-title-en="@yield('account.titleEn', 'My account — HRZPLAY')">

        {{-- Breadcrumb & session action --}}
        <div class="ha-bar">
            <nav aria-label="Lokasi halaman" data-ha-aria-en="Breadcrumb">
                <a href="{{ route('home') }}" data-ha-en="Home">{{ __('account.home') }}</a>

                <span aria-hidden="true">/</span>

                @hasSection('account.breadcrumb')
                    <a href="{{ route('account.index') }}" data-ha-en="My account">{{ __('account.my_account') }}</a>

                    <span aria-hidden="true">/</span>

                    <span aria-current="page">
                        @yield('account.breadcrumb')
                    </span>
                @else
                    <span aria-current="page" data-ha-en="My account">{{ __('account.my_account') }}</span>
                @endif
            </nav>

            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <button type="submit" data-ha-en="Sign out">{{ __('account.sign_out') }}</button>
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
                @endif>
                <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                <span data-ha-id="{{ __('account.overview', [], 'id') }}" data-ha-en="Overview">{{ __('account.overview') }}</span>
            </a>

            <a href="{{ route('account.transactions') }}"
                @class([
                    'ha-account-nav-link',
                    'is-active' => request()->routeIs('account.transactions'),
                ])
                @if(request()->routeIs('account.transactions'))
                    aria-current="page"
                @endif>
                <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>
                <span data-ha-id="{{ __('account.transaction_history', [], 'id') }}" data-ha-en="Transaction history">{{ __('account.transaction_history') }}</span>
            </a>
            <a href="{{ route('account.game-accounts') }}"
                @class(['ha-account-nav-link', 'is-active' => request()->routeIs('account.game-accounts*')])
                @if(request()->routeIs('account.game-accounts*')) aria-current="page" @endif>
                <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7 7h10a4 4 0 0 1 4 4l1 5a3 3 0 0 1-5 2l-3-3h-4l-3 3a3 3 0 0 1-5-2l1-5a4 4 0 0 1 4-4Z M7 10v4m-2-2h4m6 0h.01m3 2h.01"/></svg>
                <span data-ha-id="{{ __('account.game_accounts', [], 'id') }}" data-ha-en="Game accounts">{{ __('account.game_accounts') }}</span>
            </a>
            <a href="{{ route('account.profile') }}"
                @class(['ha-account-nav-link', 'is-active' => request()->routeIs('account.profile*')])
                @if(request()->routeIs('account.profile*')) aria-current="page" @endif>
                <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg>
                <span data-ha-id="{{ __('account.profile', [], 'id') }}" data-ha-en="Profile">{{ __('account.profile') }}</span>
            </a>
            <a href="{{ route('account.security') }}"
                @class(['ha-account-nav-link', 'is-active' => request()->routeIs('account.security*')])
                @if(request()->routeIs('account.security*')) aria-current="page" @endif>
                <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3 4 6v6c0 5 8 9 8 9s8-4 8-9V6l-8-3Z M9 12l2 2 4-4"/></svg>
                <span data-ha-id="{{ __('account.security', [], 'id') }}" data-ha-en="Security">{{ __('account.security') }}</span>
            </a>
        </nav>

        {{-- Account page content --}}
        @yield('account.content')

    </main>
@endsection

@push('scripts')
    <script
        src="{{ asset('assets/account/account.js') }}?v=3.7.4.2-rc1"
        defer>
    </script>
    <script src="{{ asset('assets/account/settings-dialog.js') }}?v=3.7.4.7.5-rc2" defer></script>
@endpush