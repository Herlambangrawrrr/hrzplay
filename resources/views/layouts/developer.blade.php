<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#151a20">
    <meta name="robots" content="noindex,nofollow">
    <meta name="referrer" content="same-origin">
    <title>@yield('title', 'Developer Console') · HRZPLAY</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&amp;family=Manrope:wght@500;600;700;800&amp;display=swap" rel="stylesheet">
    @vite(['resources/css/developer.css', 'resources/js/developer.js'])
</head>
<body class="dc">
    @include('developer.partials.icons')
    <a class="skip" href="#overview">Ke konten utama</a>
    @include('developer.partials.sidebar')
    <div class="workspace" id="workspace">
        @include('developer.partials.topbar')
        <main id="overview" tabindex="-1">
            @yield('content')
        </main>
    </div>
    @yield('dialogs')
    <div id="toast" role="status" aria-live="polite"></div>
</body>
</html>
