@if(auth('web')->user()?->role === 'customer')
<div class="hrz-saved-picker" data-hrz-saved data-game="{{ $game->slug }}" data-store="{{ route('account.game-accounts.store', [], false) }}">
    @if(($savedAccounts ?? collect())->isNotEmpty())
        <label for="hrzSavedChoice">Akun tersimpan</label>
        <select id="hrzSavedChoice">
            <option value="">Isi akun secara manual</option>
            @foreach($savedAccounts as $saved)
                <option value="{{ $saved->id }}" data-player="{{ $saved->game_user_id }}" data-zone="{{ $saved->game_zone_id }}" data-username="{{ $saved->username }}" @selected(request()->query('saved_account') === (string) $saved->id)>{{ $saved->label ?: $saved->display_name }} · {{ $saved->username ?: $saved->game_user_id }}{{ $saved->game_zone_id !== '' ? ' ('.$saved->game_zone_id.')' : '' }}</option>
            @endforeach
        </select>
        <p>Pilih akun, lalu konfirmasi identitas hasil pengecekan terbaru.</p>
    @endif
    <button type="button" data-hrz-save disabled>Simpan akun terverifikasi</button>
    <p data-hrz-save-status role="status" aria-live="polite"></p>
</div>
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/account/storefront-saved.css') }}?v=3.7.3-rc1">
@endpush
<script defer src="{{ asset('assets/account/storefront-saved.js') }}?v=346"></script>
@endif
