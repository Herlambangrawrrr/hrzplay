@extends('auth.layout')
@section('title', 'Lupa kata sandi')
@section('page', 'recover')
@section('heading', session('status') ? 'Periksa emailmu' : 'Lupa kata sandi?')
@section('description', session('status') ? '' : 'Masukkan email akun HRZPLAY untuk menerima tautan pemulihan.')

@section('content')
    <form method="post" action="{{ route('password.email') }}">
        @csrf
        @include('auth.parts.email')
        <button class="button primary" type="submit" data-wait="Mengirim…">{{ session('status') ? 'Kirim ulang tautan' : 'Kirim tautan pemulihan' }}</button>
    </form>
    <p class="switch"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
@endsection
