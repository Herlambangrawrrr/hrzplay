<?php

namespace Tests\Feature\Account;

use App\Models\SavedGameAccount;
use App\Models\User;

final class HrzProfileTest extends TransactionCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateSelected(['create_profile_email_changes_table']);
    }

    public function test_guest_and_admin_cannot_modify_a_profile(): void
    {
        $this->get('/account/profile')->assertRedirect(route('login'));
        $this->patchJson('/account/profile', ['name' => 'Different'])->assertUnauthorized();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/account/profile')->assertRedirect(route('admin.dashboard'));
        $this->patch('/account/profile', ['name' => 'Different'])->assertForbidden();
        $this->assertSame($admin->name, $admin->fresh()->name);
    }

    public function test_identity_is_escaped_and_google_subject_is_not_rendered(): void
    {
        $this->owner->forceFill(['name' => '<img src=x>', 'email_verified_at' => null,
            'google_id' => 'private-subject-test'])->save();
        $page = $this->actingAs($this->owner)->get('/account/profile')->assertOk()
            ->assertSee('<img src=x>')->assertDontSee('<img src=x>', false)
            ->assertSee('Email belum terverifikasi')->assertSee('Terhubung')
            ->assertDontSee('private-subject-test')->assertDontSee($this->other->email)
            ->assertSee('data-open-language', false)->assertSee('name="_token"', false);
        $this->assertTrue($page->headers->hasCacheControlDirective('no-store'));
    }

    public function test_own_name_updates_on_overview_without_changing_order_snapshot(): void
    {
        $order = $this->regular();
        $before = $this->other->name;
        $this->actingAs($this->owner)->patch('/account/profile', ['name' => "   Alya\u{00A0}  李  "])
            ->assertRedirect(route('account.profile'))->assertSessionHas('profile_notice');
        $this->assertSame('Alya 李', $this->owner->fresh()->name);
        $this->get(route('account.index'))->assertOk()->assertSee('Alya 李');
        $this->assertSame($before, $this->other->fresh()->name);
        $this->assertSame($this->owner->id, $order->fresh()->user_id);
        $this->assertSame($order->customer_email, $order->fresh()->customer_email);
        $this->get($this->receipt($order))->assertOk();
    }

    public function test_overview_with_saved_accounts_masks_numeric_ids_and_isolates_customers(): void
    {
        $numeric = SavedGameAccount::forceCreate([
            'user_id' => $this->owner->id, 'game_id' => $this->game->id,
            'game_user_id' => '928374615', 'game_zone_id' => '9021', 'label' => 'Hero utama',
        ]);
        $favorite = SavedGameAccount::forceCreate([
            'user_id' => $this->owner->id, 'game_id' => $this->roblox->id,
            'game_user_id' => '763184295', 'username' => 'RbxDemo', 'label' => 'Roblox utama',
            'is_favorite' => true,
        ]);
        SavedGameAccount::forceCreate([
            'user_id' => $this->other->id, 'game_id' => $this->roblox->id,
            'game_user_id' => '864291753', 'username' => 'OtherPrivate', 'is_favorite' => true,
        ]);

        $page = $this->actingAs($this->owner)->get(route('account.index'))->assertOk()
            ->assertSee('ID •••615')->assertSee('@RbxDemo')
            ->assertDontSee('928374615')->assertDontSee('763184295')
            ->assertDontSee('OtherPrivate')->assertDontSee('864291753');

        $accounts = $page->viewData('savedAccounts');
        $this->assertSame([$favorite->id, $numeric->id], array_column($accounts, 'id'));
        $this->assertSame(['•••295', '•••615'], array_column($accounts, 'masked_id'));
        foreach ($accounts as $account) {
            $this->assertArrayNotHasKey('game_user_id', $account);
            $this->assertArrayNotHasKey('game_zone_id', $account);
        }
    }

    public function test_invalid_names_and_extra_fields_cannot_modify_identity(): void
    {
        $initial = $this->owner->getRawOriginal();
        $this->actingAs($this->owner);
        foreach ([[], ' ', '<script>bad()</script>', "A\u{202E}B", str_repeat('界', 121)] as $name) {
            $this->patch('/account/profile', ['name' => $name])->assertSessionHasErrors('name');
        }
        $this->patch('/account/profile', ['name' => 'Altered', 'email' => $this->other->email,
            'role' => 'admin', 'user_id' => $this->other->id, 'google_id' => 'bad',
            'password' => 'sensitive-form-value'])->assertSessionHasErrors('name')
            ->assertSessionMissing('_old_input.password');
        $this->assertSame($initial['name'], $this->owner->fresh()->name);
        $this->assertSame('customer', $this->owner->fresh()->role);
        $this->assertSame($this->owner->email, $this->owner->fresh()->email);
    }

    public function test_name_write_throttle_does_not_modify_profiles_after_limit(): void
    {
        $this->actingAs($this->owner);
        for ($n = 1; $n <= 10; $n++) {
            $this->patch('/account/profile', ['name' => 'Player '.$n])->assertRedirect();
        }
        $this->patch('/account/profile', ['name' => 'Rate limited'])->assertStatus(429);
        $this->assertSame('Player 10', $this->owner->fresh()->name);
    }
}
