@extends('account.layout')
@section('title', __('account.game_accounts').' — HRZPLAY')
@section('account.titleEn', 'Game accounts — HRZPLAY')
@section('account.breadcrumb', __('account.game_accounts'))
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/account/game-accounts.css') }}?v=3.7.4.7.3-rc1">
@endpush
@push('scripts')
<script src="{{ asset('assets/account/game-account-lookup.js') }}?v=3.7.2.6" defer></script>
<script src="{{ asset('assets/account/saved-ui.js') }}?v=3.7.4.5-rc1" defer></script>
@endpush
@section('account.content')
@php
    $canAdd = $total < $limit && $availableGames->isNotEmpty();
    $retry = $canAdd && $errors->hasAny(['proof', 'game']);
    $filtered = $q !== '' || $filter !== 'all';
@endphp
<section class="ha-saved">
    <header class="ha-saved-head">
        <div><h1 id="haTitle" data-ha-en="Saved game accounts">{{ __('account.saved_game_accounts') }}</h1>
        <p>{{ $total }} / {{ $limit }} <span data-ha-en="saved accounts">{{ __('account.saved_accounts') }}</span></p></div>
    </header>
    @if($canAdd)
        <details class="ha-saved-add" id="haSavedAdd" @if($retry) open @endif>
            <summary class="ha-saved-button ha-primary" data-ha-en="Add account">{{ __('account.add_account') }}</summary>
            <form method="POST" action="{{ route('account.game-accounts.store') }}" id="haSavedCreate"
                data-roblox-url="{{ route('hrz.rbx.profile') }}" data-mlbb-url="{{ route('hrz.mlbb.lookup') }}">
                @csrf
                @if($retry)
                    <div role="alert" class="ha-saved-error">
                        @foreach($errors->all() as $error)
                            <p>@include('account.partials.feedback', ['group' => 'saved_feedback', 'text' => $error])</p>
                        @endforeach
                    </div>
                @endif
                <label for="haSavedGame">Game</label>
                <select name="game" id="haSavedGame" required>
                    <option value="">{{ __('account.choose_a_game') }}</option>
                    @foreach($availableGames as $game)<option value="{{ $game->slug }}">{{ $game->name }}</option>@endforeach
                </select>
                <div data-lookup-fields="roblox" hidden><label for="haRbxName">{{ __('account.roblox_username') }}</label><input id="haRbxName" maxlength="20" autocomplete="off" disabled></div>
                <div data-lookup-fields="mobile-legends" hidden>
                    <div><label for="haMlId">User ID</label><input id="haMlId" inputmode="numeric" maxlength="15" disabled></div>
                    <div><label for="haMlZone">Zone ID</label><input id="haMlZone" inputmode="numeric" maxlength="6" disabled></div>
                </div>
                <button type="button" class="ha-saved-button" id="haLookup" aria-describedby="haLookupStatus" disabled>{{ __('account.verify_account') }}</button>
                <p id="haLookupStatus" role="status" aria-live="polite"></p>
                <div id="haLookupResult" hidden><strong id="haLookupName"></strong><p id="haLookupIdentity"></p></div>
                <input type="hidden" name="proof" id="haLookupProof" value="">
                <label for="haNewLabel">{{ __('account.label_optional') }}</label><input name="label" id="haNewLabel" maxlength="60">
                <label class="ha-saved-check"><input type="checkbox" name="is_favorite" value="1"> {{ __('account.favorite') }}</label>
                <button class="ha-saved-button ha-primary" id="haSaveVerified" type="submit" disabled>{{ __('account.save_account') }}</button>
                <noscript>{{ __('account.enable_javascript_to_verify_players') }}</noscript>
            </form>
        </details>
    @else
        <p class="ha-saved-note">{{ $total >= $limit ? __('account.saved_account_limit_reached') : __('account.no_games_are_available_for_verification') }}</p>
    @endif
    @if(session('saved_account_notice'))
        <p role="status" class="ha-saved-notice">@include('account.partials.feedback', ['group' => 'saved_feedback', 'text' => session('saved_account_notice')])</p>
    @endif
    @if($errors->any() && !$retry)
        <div role="alert" class="ha-saved-error">
            @foreach($errors->all() as $error)
                <p>@include('account.partials.feedback', ['group' => 'saved_feedback', 'text' => $error])</p>
            @endforeach
        </div>
    @endif
    @if($total || $filtered)
    <form method="GET" action="{{ route('account.game-accounts') }}" class="ha-saved-search" role="search">
        <label class="ha-sr" for="haSavedSearch" data-ha-en="Search accounts">{{ __('account.search_accounts') }}</label>
        <div class="ha-saved-controls">
            <div class="ha-saved-search-field">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg>
                <input id="haSavedSearch" type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="{{ __('account.name_game_or_player_id') }}">
            </div>
            <select name="filter" aria-label="{{ __('account.filter_accounts') }}">
                <option value="all" @selected($filter === 'all')>{{ __('account.all_accounts') }}</option>
                <option value="favorite" @selected($filter === 'favorite')>{{ __('account.favorite') }}</option>
            </select>
            <button class="ha-saved-button" type="submit" data-ha-en="Search">{{ __('account.search') }}</button>
            @if($filtered)<a class="ha-link" href="{{ route('account.game-accounts') }}" data-ha-en="Reset">{{ __('account.reset') }}</a>@endif
        </div>
    </form>
    @endif
    <ul class="ha-saved-list" role="list">
    @forelse($accounts as $account)
        <li class="ha-saved-row">
            <div class="ha-saved-identity">
                @php
                    $slug = $account->game?->slug;
                    $player = $account->display_name ?: $account->username;
                    $maskedId = '•••'.(mb_strlen($account->game_user_id) > 3 ? mb_substr($account->game_user_id, -3) : '');
                    $zone = $account->game_zone_id !== '' ? ' (••'.mb_substr($account->game_zone_id, -2).')' : '';
                    $identity = $player ?: 'ID '.$maskedId.$zone;
                @endphp
                @if(in_array($slug, ['roblox','mobile-legends'], true))
                    <img class="ha-cover" src="{{ asset('assets/icon/'.($slug === 'roblox' ? 'roblox-blue' : $slug).'.webp') }}" alt="" width="48" height="48" loading="lazy">
                @else
                    <span class="ha-cover" aria-hidden="true">{{ mb_strtoupper(mb_substr($account->game?->name ?: 'G', 0, 1)) }}</span>
                @endif
                <div class="ha-saved-copy">
                    <h2 id="haPlayer-{{ $account->id }}">
                        <bdi>{{ $account->label ?: $identity }}</bdi>
                        @if($account->is_favorite)
                            <span class="ha-saved-favorite"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-2.9-5.6 2.9 1.1-6.2L3 9.6l6.2-.9Z"/></svg><span data-ha-en="Favorite">{{ __('account.favorite') }}</span></span>
                        @endif
                    </h2>
                    <p><bdi>{{ $account->game?->name }}</bdi>
                        @if($account->label && $player && $account->label !== $player) · <bdi>{{ $player }}</bdi>@endif
                    </p>
                    <p class="ha-saved-id">
                        @if($account->username)<bdi>{{ '@'.$account->username }}</bdi>@endif
                        @if($account->label || $player)<bdi>ID {{ $maskedId.$zone }}</bdi>@endif
                    </p>
                </div>
            </div>
            @if($account->last_verified_at)
                <p class="ha-saved-meta">
                    <span data-ha-en="Last verified">{{ __('account.last_verified') }}</span>
                    <time datetime="{{ $account->last_verified_at->toIso8601String() }}">{{ $account->last_verified_at->copy()->setTimezone('Asia/Jakarta')->locale(app()->getLocale())->translatedFormat('j M Y, H:i') }} WIB</time>
                </p>
            @endif
            <div class="ha-saved-actions" role="group" aria-labelledby="haPlayer-{{ $account->id }}">
                @if(in_array($slug, ['roblox','mobile-legends'], true) && $account->game?->is_active && $account->game?->status === 'available' && config('games.availability.'.$slug, false))
                    <a class="ha-saved-button" aria-describedby="haPlayer-{{ $account->id }}" href="{{ route('games.show', ['slug'=>$slug,'saved_account'=>$account->id]) }}" data-ha-en="Top up">{{ __('account.top_up') }}</a>
                @endif
                <details><summary aria-describedby="haPlayer-{{ $account->id }}" data-ha-en="Edit account">{{ __('account.edit_account') }}</summary>
                    <form method="POST" action="{{ route('account.game-accounts.update', $account->id) }}" class="ha-saved-edit">
                        @csrf @method('PATCH')
                        <p class="ha-saved-context">
                            @if($account->label && $account->label !== $identity)<bdi>{{ $account->label }}</bdi> · @endif
                            <strong><bdi>{{ $identity }}</bdi></strong> · <bdi>{{ $account->game?->name }}</bdi>
                            @if($player) · <bdi>ID {{ $maskedId.$zone }}</bdi>@endif
                        </p>
                        <label for="label-{{ $account->id }}">Label</label>
                        <input id="label-{{ $account->id }}" name="label" maxlength="60" value="{{ $account->label }}">
                        <input type="hidden" name="is_favorite" value="0">
                        <label class="ha-saved-check"><input type="checkbox" name="is_favorite" value="1" @checked($account->is_favorite)> {{ __('account.favorite') }}</label>
                        <button class="ha-saved-button ha-primary" type="submit" data-ha-en="Save">{{ __('account.save') }}</button>
                    </form>
                </details>
                <details><summary aria-describedby="haPlayer-{{ $account->id }}" class="ha-saved-danger" data-ha-en="Remove">{{ __('account.remove') }}</summary>
                    <form method="POST" action="{{ route('account.game-accounts.destroy', $account->id) }}" class="ha-saved-edit">
                        @csrf @method('DELETE')
                        <p class="ha-saved-context">
                            @if($account->label && $account->label !== $identity)<bdi>{{ $account->label }}</bdi> · @endif
                            <strong><bdi>{{ $identity }}</bdi></strong> · <bdi>{{ $account->game?->name }}</bdi>
                            @if($player) · <bdi>ID {{ $maskedId.$zone }}</bdi>@endif
                        </p>
                        <p data-ha-en="Remove this saved account? Order history will remain.">{{ __('account.remove_this_saved_account_order_history_will_remain') }}</p>
                        <div class="ha-remove-actions">
                            <button type="button" class="ha-link" data-saved-cancel hidden>{{ __('account.cancel') }}</button>
                            <button class="ha-saved-button ha-saved-danger" type="submit" data-ha-en="Confirm removal">{{ __('account.confirm_removal') }}</button>
                        </div>
                    </form>
                </details>
            </div>
        </li>
    @empty
        <li class="ha-saved-empty"><h2>{{ $total ? __('account.no_accounts_found') : __('account.no_saved_accounts_yet') }}</h2><p>{{ $total ? __('account.try_another_search_or_filter_47') : ($canAdd ? __('account.save_first_player') : __('account.your_saved_accounts_will_appear_here')) }}</p></li>
    @endforelse
    </ul>
</section>
@endsection
