@if(auth('web')->user()?->role === 'customer')
<div class="hrz-saved-picker" data-hrz-saved
     data-copy="{{ json_encode(\Illuminate\Support\Arr::only(__('checkout_form'), ['saved', 'saving', 'saved_ok', 'save_failed', 'timeout', 'save_limit'])) }}"
     data-game="{{ $game->slug }}" data-store="{{ route('account.game-accounts.store', [], false) }}">
    @if(($savedAccounts ?? collect())->isNotEmpty())
        <label for="hrzSavedChoice">{{ __('checkout_form.saved') }}</label>
        <select id="hrzSavedChoice">
            <option value="">{{ __('checkout_form.manual_input') }}</option>
            @foreach($savedAccounts as $saved)
                <option value="{{ $saved->id }}" data-player="{{ $saved->game_user_id }}" data-zone="{{ $saved->game_zone_id }}" data-username="{{ $saved->username }}" @selected(request()->query('saved_account') === (string) $saved->id)>{{ $saved->label ?: $saved->display_name }} · {{ $saved->username ?: $saved->game_user_id }}{{ $saved->game_zone_id !== '' ? ' ('.$saved->game_zone_id.')' : '' }}</option>
            @endforeach
        </select>
        <p>{{ __('checkout_form.saved_note') }}</p>
    @endif
    <button type="button" data-hrz-save hidden disabled>{{ __('checkout_form.save') }}</button>
    <p data-hrz-save-status role="status" aria-live="polite"></p>
</div>
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/account/storefront-saved.css') }}?v=3.7.3-rc1">
@endpush
<script defer src="{{ asset('assets/account/storefront-saved.js') }}?v=4.2-rc1"></script>
@endif
