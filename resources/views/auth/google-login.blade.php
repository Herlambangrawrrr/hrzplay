@extends('auth.layout')
@section('title', 'Masuk')
@section('page', 'login')
@section('heading', empty($pending) ? 'Selamat datang kembali' : 'Konfirmasi akun')

@section('content')
    @if (empty($pending))
        @include('auth.parts.google', ['action' => 'masuk'])
    @else
        <p class="notice">Email ini sudah terdaftar. Masukkan kata sandi HRZPLAY. Kamu punya waktu 5 menit untuk menghubungkan Google.</p>
    @endif
    <form method="post" action="{{ route('login.store') }}">
        @csrf
        @include('auth.parts.email', ['fixed' => $pending['email'] ?? null])
        @include('auth.parts.field', [
            'key' => 'password', 'label' => 'Kata sandi', 'kind' => 'password',
            'auto' => 'current-password', 'placeholder' => 'Masukkan kata sandi',
        ])
        @if (!empty($pending))
            <input type="hidden" name="link_ref" value="{{ $pending['ref'] }}">
            <label class="check link-google">
                <input type="checkbox" name="link_google" value="1">
                Hubungkan akun Google ini setelah masuk
            </label>
        @endif
        <div class="options">
            <label class="check"><input name="remember" type="checkbox" value="1" @checked(old('remember'))> Ingat saya</label>
            <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
        </div>
        <button class="button primary" type="submit" data-wait="Memeriksa akun…">Masuk</button>
    </form>
    @if (!empty($pending))
        <p class="switch"><a href="{{ route('login', ['pilih' => 'lain']) }}">Gunakan akun lain</a></p>
    @else
        <p class="switch">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
    @endif
@endsection
