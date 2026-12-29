@extends('layouts.admin')

@section('title', 'Tulis Berita')
@section('breadcrumb')
    Operasional toko <span class="breadcrumb-separator">/</span><a href="{{ route('admin.news.index') }}">Berita & Info</a><span class="breadcrumb-separator">/</span><strong>Tulis berita</strong>
@endsection


@push('styles')
<style>
.admin-news-page { display:grid; gap:20px; }
.admin-news-heading { display:flex; align-items:flex-end; justify-content:space-between; gap:18px; }
.admin-news-eyebrow { color:var(--cyan); font-size:9px; font-weight:850; letter-spacing:1.5px; }
.admin-news-heading h1 { margin:7px 0 5px; color:var(--text); font-family:Manrope,sans-serif; font-size:clamp(24px,2.5vw,32px); font-weight:850; letter-spacing:-1.1px; }
.admin-news-heading p { margin:0; color:var(--muted); font-size:11px; line-height:1.7; }
.admin-news-primary { display:inline-flex; align-items:center; justify-content:center; gap:8px; min-height:42px; padding:0 15px; border:1px solid rgba(53,185,214,.35); border-radius:11px; color:#10232A; background:var(--cyan); font-size:11px; font-weight:850; text-decoration:none; }
.admin-news-alert { padding:12px 14px; border:1px solid rgba(72,201,154,.22); border-radius:11px; color:#9EE6C9; background:var(--green-soft); font-size:11px; }
.admin-news-stats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; }
.admin-news-stat { padding:16px; border:1px solid var(--line); border-radius:14px; background:linear-gradient(145deg,var(--surface),rgba(22,34,43,.94)); }
.admin-news-stat small { color:var(--muted-2); font-size:9px; font-weight:800; letter-spacing:1px; text-transform:uppercase; }
.admin-news-stat strong { display:block; margin-top:7px; color:var(--text); font-family:Manrope,sans-serif; font-size:25px; font-weight:850; }
.admin-news-filters { display:flex; flex-wrap:wrap; align-items:center; gap:9px; padding:12px; border:1px solid var(--line); border-radius:13px; background:rgba(25,38,48,.7); }
.admin-news-filters input,.admin-news-filters select,.admin-news-field input,.admin-news-field select,.admin-news-field textarea { width:100%; min-width:0; padding:11px 12px; border:1px solid var(--line-strong); border-radius:9px; outline:0; color:var(--text); background:#14212b; font:inherit; font-size:11px; }
.admin-news-filters input { flex:1 1 250px; width:auto; }
.admin-news-filters select { flex:0 1 180px; width:auto; }
.admin-news-table-wrap { overflow:auto; border:1px solid var(--line); border-radius:14px; background:rgba(25,38,48,.72); }
.admin-news-table { width:100%; min-width:760px; border-collapse:collapse; }
.admin-news-table th { padding:12px 14px; color:var(--muted-2); background:rgba(255,255,255,.025); font-size:9px; font-weight:850; letter-spacing:.8px; text-align:left; text-transform:uppercase; }
.admin-news-table td { padding:14px; border-top:1px solid var(--line); color:#B8C7CF; font-size:11px; vertical-align:middle; }
.admin-news-title { color:var(--text); font-weight:800; }
.admin-news-sub { margin-top:4px; color:var(--muted-2); font-size:9px; }
.admin-news-status { display:inline-flex; align-items:center; padding:5px 8px; border-radius:999px; font-size:9px; font-weight:850; }
.admin-news-status.is-published { color:#8DE0BE; background:var(--green-soft); }
.admin-news-status.is-draft { color:#F0CF8A; background:var(--amber-soft); }
.admin-news-actions { display:flex; align-items:center; gap:7px; }
.admin-news-action { display:inline-flex; align-items:center; justify-content:center; min-height:30px; padding:0 9px; border:1px solid var(--line-strong); border-radius:8px; color:#AFC1CB; background:rgba(255,255,255,.03); font-size:9px; font-weight:800; text-decoration:none; cursor:pointer; }
.admin-news-action:hover { border-color:rgba(53,185,214,.4); color:var(--cyan-bright); }
.admin-news-action.is-danger { color:#E7A2A7; }
.admin-news-empty { padding:42px 18px; color:var(--muted); text-align:center; font-size:11px; }
.admin-news-form { display:grid; gap:16px; max-width:980px; }
.admin-news-form-grid { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); gap:14px; }
.admin-news-field { display:grid; gap:7px; }
.admin-news-field label { color:#B6C7D0; font-size:10px; font-weight:800; }
.admin-news-field small { color:var(--muted-2); font-size:9px; line-height:1.5; }
.admin-news-field textarea { min-height:250px; resize:vertical; line-height:1.7; }
.admin-news-field input:focus,.admin-news-field select:focus,.admin-news-field textarea:focus { border-color:rgba(53,185,214,.55); box-shadow:0 0 0 3px rgba(53,185,214,.08); }
.admin-news-error { color:#F0A4AA; font-size:9px; }
.admin-news-panel { padding:20px; border:1px solid var(--line); border-radius:15px; background:rgba(25,38,48,.72); }
.admin-news-checkbox { display:flex; align-items:flex-start; gap:9px; color:#B6C7D0; font-size:10px; }
.admin-news-checkbox input { width:auto; margin-top:2px; accent-color:var(--cyan); }
.admin-news-preview { display:flex; align-items:center; gap:12px; margin-top:8px; }
.admin-news-preview img { width:110px; height:68px; border-radius:8px; object-fit:cover; border:1px solid var(--line); }
.admin-news-form-actions { display:flex; flex-wrap:wrap; gap:9px; }
.admin-news-secondary { display:inline-flex; align-items:center; justify-content:center; min-height:42px; padding:0 15px; border:1px solid var(--line-strong); border-radius:10px; color:#B7C7D0; background:transparent; font-size:10px; font-weight:800; text-decoration:none; }
@media(max-width:720px){.admin-news-heading{align-items:flex-start;flex-direction:column}.admin-news-stats{grid-template-columns:1fr 1fr}.admin-news-form-grid{grid-template-columns:1fr}.admin-news-panel{padding:14px}}
</style>
@endpush

@section('content')
<div class="admin-news-page">
    <div class="admin-news-heading">
        <div><span class="admin-news-eyebrow">CONTENT MANAGEMENT</span><h1>Tulis berita baru</h1><p>Isi informasi dengan jelas agar pembaca mudah memahami kabarnya.</p></div>
    </div>
    @include('admin.news._form', ['news' => $news])
</div>
@endsection
