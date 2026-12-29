@extends('layouts.admin')

@section('title', 'Berita & Info')
@section('breadcrumb')
    Operasional toko <span class="breadcrumb-separator">/</span><strong>Berita & Info</strong>
@endsection


@push('styles')
<style>
.admin-news-page { display:grid; gap:20px; }
.admin-news-heading { display:flex; align-items:flex-end; justify-content:space-between; gap:18px; }
.admin-news-eyebrow { color:var(--cyan); font-size:9px; font-weight:850; letter-spacing:1.5px; }
.admin-news-heading h1 { margin:7px 0 5px; color:var(--text); font-family:Manrope,sans-serif; font-size:clamp(24px,2.5vw,32px); font-weight:850; letter-spacing:-1.1px; }
.admin-news-heading p { margin:0; color:var(--muted); font-size:11px; line-height:1.7; }
.admin-news-primary { display:inline-flex; align-items:center; justify-content:center; gap:8px; min-height:42px; padding:0 15px; border:1px solid rgba(53,185,214,.35); border-radius:11px; color:#10232A; background:var(--cyan); font-size:11px; font-weight:850; text-decoration:none; }
.admin-news-toast {
    position: fixed;
    top: 89px;
    right: clamp(16px, 2.2vw, 34px);
    z-index: 90;
    display: grid;
    grid-template-columns: 34px minmax(0, 1fr) 28px;
    align-items: center;
    gap: 11px;
    width: min(410px, calc(100vw - 32px));
    padding: 13px 13px 15px;
    overflow: hidden;
    border: 1px solid rgba(72,201,154,.26);
    border-left: 3px solid #48C99A;
    border-radius: 13px;
    color: #DCEBE7;
    background: linear-gradient(145deg, rgba(23,42,46,.98), rgba(17,31,39,.98));
    box-shadow: 0 18px 48px rgba(0,0,0,.34), 0 4px 14px rgba(0,0,0,.18);
    backdrop-filter: blur(16px);
    animation: admin-news-toast-in .28s cubic-bezier(.2,.8,.2,1) both;
}
.admin-news-toast-icon {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border: 1px solid rgba(72,201,154,.22);
    border-radius: 10px;
    color: #75E0B5;
    background: rgba(72,201,154,.11);
}
.admin-news-toast-copy { display: grid; gap: 2px; min-width: 0; }
.admin-news-toast-copy strong { color: #A4E9CB; font-size: 10px; font-weight: 850; letter-spacing: .25px; }
.admin-news-toast-copy span { color: #D1DED9; font-size: 11px; line-height: 1.5; overflow-wrap: anywhere; }
.admin-news-toast-close {
    display: grid;
    place-items: center;
    width: 28px;
    height: 28px;
    padding: 0;
    border: 1px solid rgba(191,211,219,.12);
    border-radius: 8px;
    color: #91A7B1;
    background: rgba(255,255,255,.035);
    cursor: pointer;
    transition: color .18s ease, border-color .18s ease, background .18s ease;
}
.admin-news-toast-close:hover { color: #F0F7F8; border-color: rgba(191,211,219,.28); background: rgba(255,255,255,.08); }
.admin-news-toast-progress {
    position: absolute;
    right: 0;
    bottom: 0;
    left: 0;
    height: 2px;
    background: rgba(72,201,154,.12);
}
.admin-news-toast-progress::after {
    display: block;
    width: 100%;
    height: 100%;
    background: #48C99A;
    transform-origin: left center;
    animation: admin-news-toast-countdown 5s linear forwards;
    content: '';
}
.admin-news-toast.is-leaving { animation: admin-news-toast-out .2s ease forwards; }
@keyframes admin-news-toast-in { from { opacity: 0; transform: translate3d(0,-9px,0) scale(.98); } to { opacity: 1; transform: translate3d(0,0,0) scale(1); } }
@keyframes admin-news-toast-out { to { opacity: 0; transform: translate3d(0,-6px,0) scale(.98); } }
@keyframes admin-news-toast-countdown { to { transform: scaleX(0); } }
@media(max-width:620px) { .admin-news-toast { top: 78px; right: 12px; width: calc(100vw - 24px); } }
@media(prefers-reduced-motion:reduce) {
    .admin-news-toast, .admin-news-toast.is-leaving { animation: none; }
    .admin-news-toast-progress::after { animation: none; }
}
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
        <div>
            <span class="admin-news-eyebrow">CONTENT MANAGEMENT</span>
            <h1>Berita & Info</h1>
            <p>Kelola update game, tips, esports, dan pengumuman resmi HRZPLAY.</p>
        </div>
        <a href="{{ route('admin.news.create') }}" class="admin-news-primary">＋ Tulis berita baru</a>
    </div>

    @if (session('success'))
        <div class="admin-news-toast" role="status" aria-live="polite" data-admin-news-toast>
            <span class="admin-news-toast-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m5 12 4 4L19 6" />
                </svg>
            </span>
            <div class="admin-news-toast-copy">
                <strong>Berhasil</strong>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" class="admin-news-toast-close" data-admin-news-toast-close aria-label="Tutup notifikasi">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="m6 6 12 12M18 6 6 18" />
                </svg>
            </button>
            <span class="admin-news-toast-progress" aria-hidden="true"></span>
        </div>
    @endif

    <div class="admin-news-stats">
        <div class="admin-news-stat"><small>Total artikel</small><strong>{{ number_format($stats['all'], 0, ',', '.') }}</strong></div>
        <div class="admin-news-stat"><small>Sudah terbit</small><strong>{{ number_format($stats['published'], 0, ',', '.') }}</strong></div>
        <div class="admin-news-stat"><small>Draft</small><strong>{{ number_format($stats['draft'], 0, ',', '.') }}</strong></div>
    </div>

    <form method="GET" action="{{ route('admin.news.index') }}" class="admin-news-filters">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari judul atau ringkasan berita..." aria-label="Cari berita">
        <select name="status" aria-label="Filter status">
            <option value="">Semua status</option>
            <option value="published" @selected($status === 'published')>Terbit</option>
            <option value="draft" @selected($status === 'draft')>Draft</option>
        </select>
        <button type="submit" class="admin-news-action">Terapkan</button>
        <a href="{{ route('admin.news.index') }}" class="admin-news-action">Reset</a>
    </form>

    <div class="admin-news-table-wrap">
        <table class="admin-news-table">
            <thead><tr><th>Artikel</th><th>Kategori</th><th>Status</th><th>Diperbarui</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($news as $item)
                <tr>
                    <td>
                        <div class="admin-news-title">{{ $item->title }}</div>
                        <div class="admin-news-sub">/{{ $item->slug }} @if($item->is_featured) · Pilihan editor @endif</div>
                    </td>
                    <td>{{ $item->category_label }}</td>
                    <td><span class="admin-news-status {{ $item->status === 'published' ? 'is-published' : 'is-draft' }}">{{ $item->status === 'published' ? 'Terbit' : 'Draft' }}</span></td>
                    <td>{{ $item->updated_at?->format('d/m/Y H:i') }}</td>
                    <td>
                        <div class="admin-news-actions">
                            <a href="{{ route('admin.news.edit', $item) }}" class="admin-news-action">Edit</a>
                            @if ($item->status === 'published' && $item->published_at && $item->published_at->lte(now()))
                                <a href="{{ route('news.show', $item->slug) }}" target="_blank" rel="noopener" class="admin-news-action">Lihat</a>
                            @endif
                            <form action="{{ route('admin.news.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus berita ini? Tindakan ini tidak bisa dibatalkan.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="admin-news-action is-danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="admin-news-empty">Belum ada artikel. Klik “Tulis berita baru” untuk membuat berita pertama.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $news->links() }}</div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const toast = document.querySelector('[data-admin-news-toast]');
    if (!toast) return;

    const closeButton = toast.querySelector('[data-admin-news-toast-close]');
    let dismissTimer;

    const dismissToast = () => {
        if (!toast.isConnected || toast.classList.contains('is-leaving')) return;
        toast.classList.add('is-leaving');
        window.setTimeout(() => toast.remove(), 220);
    };

    const startDismissTimer = (delay = 5000) => {
        window.clearTimeout(dismissTimer);
        dismissTimer = window.setTimeout(dismissToast, delay);
    };

    closeButton?.addEventListener('click', () => {
        window.clearTimeout(dismissTimer);
        dismissToast();
    });

    toast.addEventListener('mouseenter', () => window.clearTimeout(dismissTimer));
    toast.addEventListener('mouseleave', () => startDismissTimer(1500));

    startDismissTimer();
})();
</script>
@endpush
