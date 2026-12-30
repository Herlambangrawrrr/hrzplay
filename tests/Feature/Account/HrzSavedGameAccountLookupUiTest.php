<?php
namespace Tests\Feature\Account;

final class HrzSavedGameAccountLookupUiTest extends TransactionCase
{
    public function test_available_game_has_lookup_form(): void
    {
        $this->actingAs($this->owner)->get(route('account.game-accounts'))->assertOk()
            ->assertSee('id="haSavedCreate"', false)->assertSee('value="roblox"', false)
            ->assertDontSee('value="mobile-legends"', false)->assertSee(route('hrz.rbx.profile'))
            ->assertSee('id="haSaveVerified" type="submit" disabled', false);
    }
    public function test_disabled_game_hides_creation_form(): void
    {
        config(['games.availability.roblox'=>false, 'games.availability.mobile-legends'=>false]);
        $this->actingAs($this->owner)->get(route('account.game-accounts'))->assertOk()
            ->assertDontSee('id="haSavedCreate"', false)->assertSee('Belum ada game yang tersedia untuk verifikasi.');
    }
}
