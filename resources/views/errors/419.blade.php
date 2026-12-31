@php($english = request()->cookie('hrz_locale') === 'en')
<!doctype html>
<html lang="{{ $english ? 'en' : 'id' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $english ? 'Page expired' : 'Halaman kedaluwarsa' }} — HRZPLAY</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #0B0E13; color: #F4F7FA; font: 16px/1.6 system-ui, sans-serif; }
        main { box-sizing: border-box; width: min(480px, calc(100% - 32px)); padding: 28px; background: #151A22; border: 1px solid #34404e; border-radius: 16px; }
        h1 { font-size: 1.5rem; } p { color: #A2AFBE; } a { color: #44E3EA; display: inline-block; padding-block: 8px; } a:focus-visible { outline: 2px solid #44E3EA; outline-offset: 4px; }
    </style>
</head>
<body>
    <main>
        <strong>HRZPLAY · 419</strong>
        <h1>{{ $english ? 'Page expired' : 'Halaman kedaluwarsa' }}</h1>
        <p>{{ $english ? 'This request could not be verified. Open a fresh page and review your action before trying again.' : 'Permintaan ini tidak dapat diverifikasi. Buka halaman baru dan periksa kembali tindakanmu sebelum mencoba lagi.' }}</p>
        <a href="{{ route('home') }}">{{ $english ? 'Return to homepage' : 'Kembali ke beranda' }}</a>
        @if(request()->is('account', 'account/*'))
            <p><a href="{{ route('account.index') }}">{{ $english ? 'Open account' : 'Buka akun' }}</a></p>
        @endif
    </main>
</body>
</html>
