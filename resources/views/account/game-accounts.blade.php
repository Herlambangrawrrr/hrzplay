@extends('account.layout')
@section('title', 'Akun game — HRZPLAY')
@section('account.titleEn', 'Game accounts — HRZPLAY')
@section('account.breadcrumb', 'Akun game')
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/account/game-accounts.css') }}?v=3.4.6.1">
@endpush
@push('scripts')
<script src="{{ asset('assets/account/game-account-lookup.js') }}?v=3.4.4" defer></script>
<script src="{{ asset('assets/account/saved-ui.js') }}?v=3461" defer></script>
@endpush
@section('account.content')
<section class="ha-saved">
    <header class="ha-saved-head">
        <div><h1 id="haTitle" data-ha-en="Saved game accounts">{{ request()->cookie('hrz_locale') === 'en' ? ('Saved game accounts') : ('Akun game tersimpan') }}</h1>
        <p>{{ $total }} / {{ $limit }} <span data-ha-en="saved accounts">{{ request()->cookie('hrz_locale') === 'en' ? ('saved accounts') : ('akun tersimpan') }}</span></p></div>
    </header>
    @if($total < $limit && $availableGames->isNotEmpty())
        <details class="ha-saved-add" id="haSavedAdd" @if($errors->has('proof') || $errors->has('game')) open @endif>
            <summary class="ha-saved-button" data-ha-en="Add account">{{ request()->cookie('hrz_locale') === 'en' ? ('Add account') : ('Tambah akun') }}</summary>
            <form method="POST" action="{{ route('account.game-accounts.store') }}" id="haSavedCreate"
                data-roblox-url="{{ route('hrz.rbx.profile') }}" data-mlbb-url="{{ route('hrz.mlbb.lookup') }}">
                @csrf
                <label for="haSavedGame">Game</label>
                <select name="game" id="haSavedGame" required>
                    <option value="">Pilih game</option>
                    @foreach($availableGames as $game)<option value="{{ $game->slug }}">{{ $game->name }}</option>@endforeach
                </select>
                <div data-lookup-fields="roblox" hidden><label for="haRbxName">Username Roblox</label><input id="haRbxName" maxlength="20" autocomplete="off" disabled></div>
                <div data-lookup-fields="mobile-legends" hidden><label for="haMlId">User ID</label><input id="haMlId" inputmode="numeric" maxlength="15" disabled><label for="haMlZone">Zone ID</label><input id="haMlZone" inputmode="numeric" maxlength="6" disabled></div>
                <button type="button" class="ha-saved-button" id="haLookup" disabled>Cek akun</button>
                <p id="haLookupStatus" role="status" aria-live="polite"></p>
                <div id="haLookupResult" hidden><strong id="haLookupName"></strong><p id="haLookupIdentity"></p></div>
                <input type="hidden" name="proof" id="haLookupProof" value="">
                <label for="haNewLabel">Label (opsional)</label><input name="label" id="haNewLabel" maxlength="60">
                <label class="ha-saved-check"><input type="checkbox" name="is_favorite" value="1"> Favorit</label>
                <button class="ha-saved-button" id="haSaveVerified" type="submit" disabled>Simpan akun</button>
                <noscript>Aktifkan JavaScript untuk verifikasi pemain.</noscript>
            </form>
        </details>
    @else
        <p class="ha-saved-note">{{ $total >= $limit ? 'Batas akun tersimpan tercapai.' : 'Belum ada game yang tersedia untuk verifikasi.' }}</p>
    @endif
    @if(session('saved_account_notice')) <p role="status" class="ha-saved-notice">{{ session('saved_account_notice') }}</p> @endif
    @if($errors->any()) <div role="alert" class="ha-saved-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    <form method="GET" action="{{ route('account.game-accounts') }}" class="ha-saved-search">
        <label for="haSavedSearch" data-ha-en="Search accounts">{{ request()->cookie('hrz_locale') === 'en' ? ('Search accounts') : ('Cari akun') }}</label>
        <div class="ha-saved-controls">
            <input id="haSavedSearch" name="q" value="{{ $q }}" maxlength="100" placeholder="Nama, game, atau Player ID">
            <select name="filter" aria-label="Filter akun">
                <option value="all" @selected($filter === 'all')>Semua akun</option>
                <option value="favorite" @selected($filter === 'favorite')>Favorit</option>
            </select>
            <button class="ha-saved-button" type="submit" data-ha-en="Search">{{ request()->cookie('hrz_locale') === 'en' ? ('Search') : ('Cari') }}</button>
            @if($q !== '' || $filter !== 'all')<a class="ha-link" href="{{ route('account.game-accounts') }}" data-ha-en="Reset">{{ request()->cookie('hrz_locale') === 'en' ? ('Reset') : ('Reset') }}</a>@endif
        </div>
    </form>
    <ul class="ha-saved-list" role="list">
    @forelse($accounts as $account)
        <li class="ha-saved-row">
            <div class="ha-saved-identity">
                @php($slug = $account->game?->slug)
                @if(in_array($slug, ['roblox','mobile-legends'], true))
                    <img src="{{ asset('assets/icon/'.($slug === 'roblox' ? 'roblox-blue' : $slug).'.webp') }}" alt="" width="48" height="48" loading="lazy">
                @endif
                <div class="ha-saved-copy"><h2><bdi>{{ $account->display_name ?: $account->username ?: $account->game_user_id }}</bdi>@if($account->is_favorite) <span class="ha-saved-favorite" data-ha-en="Favorite">{{ request()->cookie('hrz_locale') === 'en' ? ('Favorite') : ('Favorit') }}</span>@endif</h2>
                    <p><bdi>{{ $account->game?->name }}</bdi>@if($account->username) · <bdi>{{ '@'.$account->username }}</bdi>@endif @if($account->label) · <bdi>{{ $account->label }}</bdi>@endif</p>
                    <p>ID <bdi>{{ $account->game_user_id }}@if($account->game_zone_id !== '') ({{ $account->game_zone_id }})@endif</bdi></p>
                    @if($account->last_verified_at)<p class="ha-saved-meta"><span data-ha-en="Last verified">{{ request()->cookie('hrz_locale') === 'en' ? ('Last verified') : ('Terakhir diverifikasi') }}</span> <time datetime="{{ $account->last_verified_at->toIso8601String() }}">{{ $account->last_verified_at->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</time></p>@endif
                </div>
            </div>
            <div class="ha-saved-actions">
                @if(in_array($slug, ['roblox','mobile-legends'], true) && $account->game?->is_active && $account->game?->status === 'available' && config('games.availability.'.$slug, false))
                    <a class="ha-saved-button" href="{{ route('games.show', ['slug'=>$slug,'saved_account'=>$account->id]) }}" data-ha-en="Top up">{{ request()->cookie('hrz_locale') === 'en' ? ('Top up') : ('Top up') }}</a>
                @endif
                <details><summary data-ha-en="Edit account">{{ request()->cookie('hrz_locale') === 'en' ? ('Edit account') : ('Edit akun') }}</summary>
                    <form method="POST" action="{{ route('account.game-accounts.update', $account->id) }}" class="ha-saved-edit">
                        @csrf @method('PATCH')
                        <p class="ha-saved-context"><strong><bdi>{{ $account->display_name ?: $account->username ?: $account->game_user_id }}</bdi></strong> · <bdi>{{ $account->game?->name }}</bdi></p>
                        <label for="label-{{ $account->id }}">Label</label>
                        <input id="label-{{ $account->id }}" name="label" maxlength="60" value="{{ $account->label }}">
                        <input type="hidden" name="is_favorite" value="0">
                        <label class="ha-saved-check"><input type="checkbox" name="is_favorite" value="1" @checked($account->is_favorite)> Favorit</label>
                        <button class="ha-saved-button" type="submit" data-ha-en="Save">{{ request()->cookie('hrz_locale') === 'en' ? ('Save') : ('Simpan') }}</button>
                    </form>
                </details>
                <details><summary class="ha-saved-danger" data-ha-en="Remove">{{ request()->cookie('hrz_locale') === 'en' ? ('Remove') : ('Hapus') }}</summary>
                    <form method="POST" action="{{ route('account.game-accounts.destroy', $account->id) }}" class="ha-saved-edit">
                        @csrf @method('DELETE')
                        <p class="ha-saved-context"><strong><bdi>{{ $account->display_name ?: $account->username ?: $account->game_user_id }}</bdi></strong> · <bdi>{{ $account->game?->name }}</bdi></p>
                        <p data-ha-en="Remove this saved account? Order history will remain.">{{ request()->cookie('hrz_locale') === 'en' ? ('Remove this saved account? Order history will remain.') : ('Hapus akun tersimpan ini? Riwayat transaksi tetap tersedia.') }}</p>
                        <button class="ha-saved-button ha-saved-danger" type="submit" data-ha-en="Confirm removal">{{ request()->cookie('hrz_locale') === 'en' ? ('Confirm removal') : ('Konfirmasi hapus') }}</button>
                    </form>
                </details>
            </div>
        </li>
    @empty
        <li class="ha-saved-empty"><h2>{{ $total ? 'Tidak ada akun ditemukan' : 'Belum ada akun tersimpan' }}</h2><p>{{ $total ? 'Coba kata kunci atau filter lain.' : 'Akun yang telah disimpan akan muncul di sini.' }}</p></li>
    @endforelse
    </ul>
</section>
@endsection
