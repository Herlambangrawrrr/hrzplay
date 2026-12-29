<header class="bar">
    <button type="button" id="nav-toggle" class="square" aria-label="Navigasi" aria-controls="rail" aria-expanded="true">
        <svg class="desktop"><use href="#i-panel"/></svg>
        <svg class="mobile"><use href="#i-menu"/></svg>
    </button>
    <div class="crumb">Developer Console<span class="crumb-tail"><b>/</b><span id="current-section">@yield('section-name', 'Overview')</span></span></div>
    <div class="environment" title="Akses lokal dan pengujian">
        <svg><use href="#i-flask"/></svg>Sandbox
    </div>
    <details class="profile">
        <summary aria-label="Menu akun {{ auth()->user()->name }}">
            <span>{{ mb_strtoupper(mb_substr(trim(auth()->user()->name) ?: 'H', 0, 1)) }}</span>
        </summary>
        <div class="user-pop">
            <strong>{{ auth()->user()->name }}</strong>
            <a href="{{ route('account.index') }}">Akun HRZPLAY</a>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Keluar</button>
            </form>
        </div>
    </details>
</header>
