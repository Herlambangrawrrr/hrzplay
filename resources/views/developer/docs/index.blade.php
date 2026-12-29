@extends('layouts.documentation')
@section('title', 'Introduction')
@section('content')
<p class="doc-lead">Integrasikan pencarian profil game ke aplikasi server melalui HRZPLAY API.</p><h2>API yang tersedia</h2><a class="doc-link-card" href="{{ route('developer.docs.roblox') }}"><strong>Roblox Lookup</strong><span>POST /api/v1/roblox/lookup</span><p>Profil dan avatar berdasarkan username.</p></a><h2>Mulai integrasi</h2><p>Baca <a href="{{ route('developer.docs.quickstart') }}">Quickstart</a> untuk membuat key dan melakukan request pertama. Dokumentasi ini dapat dibaca tanpa login.</p><h2>Ketersediaan</h2><p>Roblox tersedia untuk pengujian lokal. MLBB belum tersedia melalui API v1. Penggunaan komersial dan production belum disetujui atau diaktifkan.</p>
@endsection
@section('reference')

@endsection
