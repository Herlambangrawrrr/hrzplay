@extends('layouts.documentation')
@section('title', 'Roblox Lookup')
@section('content')
<p class="doc-lead">Cari profil Roblox berdasarkan username yang tepat, bukan display name.</p><div class="doc-endpoint"><strong>POST</strong><code>/api/v1/roblox/lookup</code></div><h2>Request body</h2><table><thead><tr><th>Field</th><th>Type</th><th>Keterangan</th></tr></thead><tbody><tr><td>username</td><td>string</td><td>Required, 3–20 karakter ASCII huruf, angka, underscore.</td></tr></tbody></table><h2>Response · 200</h2><table><thead><tr><th>Field</th><th>Type</th><th>Keterangan</th></tr></thead><tbody><tr><td>success</td><td>boolean</td><td>true</td></tr><tr><td>game</td><td>string</td><td>roblox</td></tr><tr><td>data.id</td><td>string</td><td>User ID</td></tr><tr><td>data.username</td><td>string</td><td>Username resmi</td></tr><tr><td>data.display_name</td><td>string</td><td>Nama tampilan</td></tr><tr><td>data.avatar</td><td>string | null</td><td>URL HTTPS rbxcdn.com atau null</td></tr><tr><td>meta</td><td>object</td><td>version, provider, timestamp ISO 8601</td></tr></tbody></table><h2>Perilaku lookup</h2><p>Akun banned dikecualikan oleh permintaan provider. Pencocokan username tidak membedakan kapitalisasi. Cache profil 45 detik, avatar 60 detik. Kegagalan avatar tidak membatalkan profil yang berhasil.</p><p>Lihat <a href="{{ route('developer.docs.errors') }}">Error codes</a> untuk respons gagal.</p>
@endsection
@section('reference')
@include('developer.docs.partials.examples')
@php
$response = <<<'HRZJSON'
{
  "success": true,
  "game": "roblox",
  "data": {
    "id": "123456789",
    "username": "ExampleUser",
    "display_name": "Example",
    "avatar": null
  },
  "meta": {
    "version": "v1",
    "provider": "roblox",
    "timestamp": "2026-12-28T14:38:37+00:00"
  }
}
HRZJSON;
@endphp
@include('developer.docs.partials.code',['label'=>'200 · illustrative response','code'=>$response])
@endsection
