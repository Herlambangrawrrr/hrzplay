@extends('auth.layout')
@section('title', 'Daftar')
@section('page', 'register')
@section('heading', 'Buat akun HRZPLAY')

@section('content')
    @include('auth.parts.google', ['action' => 'daftar'])
    <form method="post" action="{{ route('register.store') }}">
        @csrf
        @include('auth.parts.field', [
            'key' => 'name', 'label' => 'Nama lengkap', 'kind' => 'text',
            'auto' => 'name', 'placeholder' => 'Nama lengkapmu',
        ])
        @include('auth.parts.email')
        @include('auth.parts.new-password', ['firstLabel' => 'Kata sandi'])
        <button class="button primary" type="submit" data-wait="Membuat akun…">Buat akun</button>
    </form>
    <p class="switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@endsection
