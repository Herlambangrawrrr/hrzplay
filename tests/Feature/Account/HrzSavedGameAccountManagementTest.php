<?php
namespace Tests\Feature\Account;

use App\Models\User;
use App\Models\SavedGameAccount;
use Illuminate\Support\Facades\Cache;

final class HrzSavedGameAccountManagementTest extends TransactionCase
{
    private function account(User $owner, string $name = 'PlayerOne', bool $favorite = false): SavedGameAccount
    {
        $a = new SavedGameAccount(['label'=>$name, 'is_favorite'=>$favorite]);
        $a->forceFill(['game_id'=>$this->roblox->id,'game_user_id'=>(string)(100+$owner->savedGameAccounts()->count()),'game_zone_id'=>'','username'=>'PlayerOne','display_name'=>$name,'last_verified_at'=>now()]);
        $owner->savedGameAccounts()->save($a);
        return $a;
    }
    public function test_guest_and_admin_policy(): void
    {
        $this->get(route('account.game-accounts'))->assertRedirect(route('login'));
        $this->postJson(route('account.game-accounts.store'), [])->assertUnauthorized();
        $this->actingAs(User::factory()->create(['role'=>'admin']));
        $this->getJson(route('account.game-accounts'))->assertForbidden();
        $this->postJson(route('account.game-accounts.store'), [])->assertForbidden();
    }
    public function test_listing_is_owned_and_escaped(): void
    {
        $this->account($this->owner, '<script>Owned</script>');
        $this->account($this->other, 'ForeignSecret');
        $this->actingAs($this->owner)->get(route('account.game-accounts'))->assertOk()->assertSee('<script>Owned</script>')->assertDontSee('ForeignSecret')->assertDontSee('<script>Owned</script>', false);
    }
    public function test_search_and_favorite_filter(): void
    {
        $this->account($this->owner,'MainAccount',true);
        $this->account($this->owner,'SecondAccount');
        $this->actingAs($this->owner)->get(route('account.game-accounts',['filter'=>'favorite']))->assertOk()->assertSee('MainAccount')->assertDontSee('SecondAccount');
        $this->get(route('account.game-accounts',['q'=>'second']))->assertOk()->assertSee('SecondAccount')->assertDontSee('MainAccount');
        $this->get(route('account.game-accounts',['q'=>'%']))->assertOk()->assertSee('Tidak ada akun ditemukan');
    }
    public function test_empty_and_invalid_filters(): void
    {
        $this->actingAs($this->owner)->get(route('account.game-accounts'))->assertOk()->assertSee('Belum ada akun tersimpan');
        $this->getJson(route('account.game-accounts',['filter'=>'bad']))->assertUnprocessable();
    }
    public function test_store_rejects_missing_and_invalid_proof(): void
    {
        $this->actingAs($this->owner)->postJson(route('account.game-accounts.store'),['game'=>'roblox'])->assertUnprocessable()->assertJsonValidationErrors('proof');
        $this->postJson(route('account.game-accounts.store'),['game'=>'roblox','proof'=>str_repeat('X',48)])->assertUnprocessable()->assertJsonValidationErrors('proof');
        $this->assertSame(0,$this->owner->savedGameAccounts()->count());
    }
    public function test_store_verified_proof(): void
    {
        $this->actingAs($this->owner)->withSession(['saved_fixture'=>true]);
        $proof=str_repeat('A',48);
        Cache::put('hrz:rbx:proof:'.$proof,['game'=>'roblox','customer_id'=>$this->owner->id,'verified_at'=>now()->timestamp,'sid'=>app('session')->driver()->getId(),'user'=>['id'=>'156','name'=>'PlayerOne','display'=>'Player One']],600);
        // The HTTP request must use the same session as the provider proof.
        $this->withCookie(config('session.cookie'), app('session')->driver()->getId());
        $this->post(route('account.game-accounts.store'),['game'=>'roblox','proof'=>$proof,'label'=>'Main','user_id'=>$this->other->id,'username'=>'Fake'])->assertRedirect(route('account.game-accounts'));
        $this->assertDatabaseHas('saved_game_accounts',['user_id'=>$this->owner->id,'game_user_id'=>'156','username'=>'PlayerOne','label'=>'Main']);
    }
    public function test_update_only_metadata(): void
    {
        $a=$this->account($this->owner);
        $this->actingAs($this->owner)->patch(route('account.game-accounts.update',$a->id),['label'=>'New','is_favorite'=>'1','game_user_id'=>'999','user_id'=>$this->other->id])->assertRedirect(route('account.game-accounts'));
        $this->assertDatabaseHas('saved_game_accounts',['id'=>$a->id,'label'=>'New','is_favorite'=>1,'game_user_id'=>'100','user_id'=>$this->owner->id]);
    }
    public function test_foreign_update_and_delete_denied(): void
    {
        $a=$this->account($this->other);
        $this->actingAs($this->owner)->patchJson(route('account.game-accounts.update',$a->id),['label'=>'New','is_favorite'=>true])->assertNotFound();
        $this->deleteJson(route('account.game-accounts.destroy',$a->id))->assertNotFound();
        $this->assertDatabaseHas('saved_game_accounts',['id'=>$a->id,'label'=>'PlayerOne']);
    }
    public function test_delete_owned_account(): void
    {
        $a=$this->account($this->owner);
        $this->actingAs($this->owner)->delete(route('account.game-accounts.destroy',$a->id))->assertRedirect(route('account.game-accounts'));
        $this->assertDatabaseMissing('saved_game_accounts',['id'=>$a->id]);
    }
    public function test_abnormal_route_ids_are_rejected_without_mutation(): void
    {
        $a = $this->account($this->owner);
        $this->actingAs($this->owner);
        foreach (['0', '-1', '0001', str_repeat('9', 40)] as $id) {
            $this->patchJson(route('account.game-accounts.update', $id), ['label'=>'Changed','is_favorite'=>true])->assertNotFound();
            $this->deleteJson(route('account.game-accounts.destroy', $id))->assertNotFound();
        }
        $this->assertDatabaseHas('saved_game_accounts', ['id'=>$a->id,'label'=>'PlayerOne']);
    }
    public function test_unavailable_game_is_not_selectable_but_existing_account_remains_manageable(): void
    {
        $a = $this->account($this->owner);
        $this->roblox->update(['status'=>'maintenance']);
        $this->actingAs($this->owner)->get(route('account.game-accounts'))->assertOk()
            ->assertViewHas('availableGames', fn ($games) => !$games->contains('slug', 'roblox'))
            ->assertSee('PlayerOne');
        $this->patch(route('account.game-accounts.update', $a->id), ['label'=>'Updated','is_favorite'=>true])->assertRedirect(route('account.game-accounts'));
        $this->delete(route('account.game-accounts.destroy', $a->id))->assertRedirect(route('account.game-accounts'));
        $this->assertDatabaseMissing('saved_game_accounts', ['id'=>$a->id]);
    }
}
