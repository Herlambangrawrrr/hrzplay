<div class="shade" data-shade hidden></div>
<aside id="rail" aria-label="Navigasi developer" tabindex="-1">
    <div class="brand-row">
        <a class="brand" href="{{ route('developer.overview') }}" aria-label="HRZPLAY Developer Console">
            <span class="brand-mark"><img src="{{ asset('assets/images/HRZPLAY LOGO.webp') }}" width="62" height="62" alt=""></span>
            <span class="nav-label">HRZ<span>PLAY</span></span>
        </a>
        <button type="button" class="square close-nav" aria-label="Tutup navigasi" data-close-nav>
            <svg><use href="#i-x"/></svg>
        </button>
    </div>
    <nav aria-label="Developer Console">
        <h2>Workspace</h2>
        <a href="{{ route('developer.overview') }}#overview" @if(request()->routeIs('developer.overview')) aria-current="location" @endif title="Overview" aria-label="Overview">
            <svg><use href="#i-grid"/></svg><span class="nav-label">Overview</span>
        </a>
        <a href="{{ route('developer.overview') }}#activity" title="Aktivitas API" aria-label="Aktivitas API">
            <svg><use href="#i-chart"/></svg><span class="nav-label">Aktivitas API</span>
        </a>
        <a href="{{ route('developer.overview') }}#requests" title="Log request" aria-label="Log request">
            <svg><use href="#i-list"/></svg><span class="nav-label">Log request</span>
        </a>
        <a href="{{ route('developer.api-keys.page') }}" @if(request()->routeIs('developer.api-keys.page')) aria-current="page" @endif title="API keys" aria-label="API keys">
            <svg><use href="#i-key"/></svg><span class="nav-label">API keys</span>
        </a>
        <h2>Integrasi</h2>
        <a href="{{ route('developer.docs.index') }}" title="Dokumentasi" aria-label="Dokumentasi"><svg><use href="#i-book"/></svg><span class="nav-label">Dokumentasi</span></a>
        @if(request()->routeIs('developer.overview'))
        <button type="button" data-open="sample" aria-haspopup="dialog" title="Contoh kode" aria-label="Contoh kode">
            <svg><use href="#i-code"/></svg><span class="nav-label">Contoh kode</span>
        </button>
        @else
        <a href="{{ route('developer.overview', ['panel' => 'sample']) }}" title="Contoh kode"><svg><use href="#i-code"/></svg><span class="nav-label">Contoh kode</span></a>
        @endif
    </nav>
    <div class="rail-foot">
        <a href="{{ route('home') }}" title="Storefront HRZPLAY" aria-label="Storefront HRZPLAY">
            <svg><use href="#i-store"/></svg><span class="nav-label">Storefront</span>
        </a>
    </div>
</aside>
