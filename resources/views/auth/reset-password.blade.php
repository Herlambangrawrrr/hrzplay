@extends('auth.layout')
@section('title', 'Atur ulang kata sandi')
@section('page', 'renew')
@section('heading', 'Buat kata sandi baru')

@section('content')
    <form method="post" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @include('auth.parts.email', ['fixed' => $email])
        @include('auth.parts.new-password', ['firstLabel' => 'Kata sandi baru'])
        <button class="button primary" type="submit" data-wait="Menyimpan…">Simpan kata sandi</button>
    </form>
    <p class="switch"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
@endsection
