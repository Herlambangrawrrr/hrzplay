<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0B0E13">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Akun') — HRZPLAY</title>
    <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ asset('assets/hrz-auth/jakarta.woff2') }}">
    <link rel="stylesheet" href="{{ asset('assets/hrz-tokens.css') }}?v=3.7.3-rc1">
    <link rel="stylesheet" href="{{ asset('assets/hrz-auth/auth.css') }}?v=3.7.3-rc1">
    <script defer src="{{ asset('assets/hrz-auth/auth.js') }}"></script>
    @stack('head')
</head>
<body class="auth @yield('page')">
    <div class="night" aria-hidden="true"></div>
    <header class="mast">
        <a class="brand" href="{{ route('home') }}" aria-label="HRZPLAY, beranda">
            <img src="{{ asset('assets/hrz-auth/mark.webp') }}" width="776" height="372" alt="">
            <span>HRZ<b>PLAY</b></span>
        </a>
        <a class="home" href="{{ route('home') }}">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 10c0-.7.3-1.3.8-1.7l6.4-5.1a2 2 0 0 1 2.6 0l6.4 5.1c.5.4.8 1 .8 1.7v9a2 2 0 0 1-2 2H15v-6a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v6H5.5a2 2 0 0 1-2-2z"/></svg>
            Beranda
        </a>
    </header>
    <main>
        <section class="panel" aria-labelledby="page-title">
            <div class="heading">
                @include('auth.parts.pixel')
                <h1 id="page-title">@yield('heading')</h1>
                @hasSection('description')
                    <p>@yield('description')</p>
                @endif
            </div>
            @if (session('error'))
                <p class="notice problem" role="alert" tabindex="-1">{{ session('error') }}</p>
            @endif
            @if (session('status'))
                <p class="notice success" role="status" tabindex="-1">{{ session('status') }}</p>
            @endif
            @yield('content')
        </section>
    </main>
    @stack('scripts')
</body>
</html>
