<?php
namespace Tests\Feature\Account;

use App\Models\SavedGameAccount;
use App\Services\StorefrontSavedAccounts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class HrzSavedAccountStorefrontTest extends TransactionCase
{
    private function account($owner, $game, string $name): SavedGameAccount
    {
        $a = new SavedGameAccount(['label'=>$name]);
        $a->forceFill(['game_id'=>$game->id,'game_user_id'=>'156','game_zone_id'=>'','username'=>$name,'display_name'=>$name,'last_verified_at'=>now()]);
        $owner->savedGameAccounts()->save($a);
        return $a;
    }
    public function test_picker_service_is_scoped_to_owner_and_game(): void
    {
        $a=$this->account($this->owner,$this->roblox,'OwnPlayer');
        $this->account($this->other,$this->roblox,'ForeignPlayer');
        $this->account($this->owner,$this->game,'OtherGame');
        $request=Request::create('/games/roblox');
        $request->setUserResolver(fn()=> $this->owner);
        $service=app(StorefrontSavedAccounts::class);
        $this->assertSame([$a->id],$service->forGame($request,$this->roblox)->pluck('id')->all());
        $request->setUserResolver(fn()=>null);
        $this->assertTrue($service->forGame($request,$this->roblox)->isEmpty());
        $request->setUserResolver(fn()=> $this->owner);
        config(['games.availability.roblox'=>false]);
        $this->assertTrue($service->forGame($request,$this->roblox)->isEmpty());
    }
    public function test_quick_topup_link_contains_only_owned_record_reference(): void
    {
        $a=$this->account($this->owner,$this->roblox,'OwnPlayer');
        $b=$this->account($this->other,$this->roblox,'ForeignPlayer');
        $this->actingAs($this->owner)->get(route('account.game-accounts'))->assertOk()
            ->assertSee(route('games.show',['slug'=>'roblox','saved_account'=>$a->id]))
            ->assertDontSee(route('games.show',['slug'=>'roblox','saved_account'=>$b->id]));
    }
    public function test_roblox_picker_does_not_preselect_foreign_record(): void
    {
        $a=$this->account($this->owner,$this->roblox,'OwnPlayer');
        $b=$this->account($this->other,$this->roblox,'ForeignPlayer');
        $this->artisan('hrz:roblox --sync')->assertSuccessful();
        $this->actingAs($this->owner)->get(route('games.show',['slug'=>'roblox','saved_account'=>$b->id]))
            ->assertOk()->assertSee('id="hrzSavedChoice"',false)->assertSee('OwnPlayer')->assertDontSee('ForeignPlayer');
        $this->get(route('games.show',['slug'=>'roblox','saved_account'=>$a->id]))
            ->assertOk()->assertSee('data-username="OwnPlayer" selected',false);
    }
    public function test_guest_storefront_has_no_saved_picker(): void
    {
        $this->account($this->owner,$this->roblox,'OwnPlayer');
        $this->artisan('hrz:roblox --sync')->assertSuccessful();
        $this->get(route('games.show','roblox'))->assertOk()->assertDontSee('data-hrz-saved',false)->assertDontSee('OwnPlayer');
    }
    public function test_json_save_requires_fresh_session_proof(): void
    {
        $this->actingAs($this->owner)->withSession(['saved_fixture'=>true]);
        $proof=str_repeat('B',48);
        Cache::put('hrz:rbx:proof:'.$proof,['game'=>'roblox','customer_id'=>$this->owner->id,'verified_at'=>now()->timestamp,'sid'=>app('session')->driver()->getId(),'user'=>['id'=>'156','name'=>'OwnPlayer','display'=>'Own Player']],600);
        $this->withCookie(config('session.cookie'),app('session')->driver()->getId());
        $this->postJson(route('account.game-accounts.store'),['game'=>'roblox','proof'=>str_repeat('X',48)])->assertUnprocessable();
        $this->postJson(route('account.game-accounts.store'),['game'=>'roblox','proof'=>$proof])->assertCreated()->assertJsonStructure(['id','message']);
        $this->assertDatabaseHas('saved_game_accounts',['user_id'=>$this->owner->id,'game_user_id'=>'156']);
    }
    public function test_saved_roblox_lookup_uses_stable_id_after_rename(): void
    {
        $a = $this->account($this->owner, $this->roblox, 'OldPlayer');
        \Illuminate\Support\Facades\Http::fake([
            'https://users.roblox.com/v1/users/156' => \Illuminate\Support\Facades\Http::response(['id'=>156,'name'=>'NewPlayer','displayName'=>'New Player','isBanned'=>false]),
            'https://thumbnails.roblox.com/*' => \Illuminate\Support\Facades\Http::response([], 503),
        ]);
        $response = $this->actingAs($this->owner)->postJson(route('hrz.rbx.profile'), ['saved_account'=>(string)$a->id]);
        $response->assertOk()->assertJson(['id'=>'156','name'=>'NewPlayer'])->assertJsonStructure(['proof']);
        $this->assertSame('156', Cache::get('hrz:rbx:proof:'.$response->json('proof'))['user']['id']);
        $this->assertDatabaseHas('saved_game_accounts', ['id'=>$a->id,'game_user_id'=>'156']);
    }

    public function test_saved_roblox_lookup_rejects_foreign_and_wrong_game_records(): void
    {
        $foreign = $this->account($this->other, $this->roblox, 'ForeignPlayer');
        $wrong = $this->account($this->owner, $this->game, 'WrongGame');
        \Illuminate\Support\Facades\Http::fake();
        $this->actingAs($this->owner);
        foreach ([$foreign, $wrong] as $a) {
            $this->postJson(route('hrz.rbx.profile'), ['saved_account'=>(string)$a->id])->assertNotFound();
        }
        \Illuminate\Support\Facades\Http::assertNothingSent();
    }

    public function test_saved_roblox_lookup_rejects_provider_identity_mismatch(): void
    {
        $a = $this->account($this->owner, $this->roblox, 'OldPlayer');
        \Illuminate\Support\Facades\Http::fake([
            'https://users.roblox.com/v1/users/156' => \Illuminate\Support\Facades\Http::response(['id'=>157,'name'=>'OtherPlayer','displayName'=>'Other','isBanned'=>false]),
        ]);
        $this->actingAs($this->owner)->postJson(route('hrz.rbx.profile'), ['saved_account'=>(string)$a->id])->assertUnprocessable()->assertJsonMissingPath('proof');
    }

    public function test_guest_cannot_resolve_saved_roblox_record(): void
    {
        $a = $this->account($this->owner, $this->roblox, 'OwnPlayer');
        \Illuminate\Support\Facades\Http::fake();
        $this->postJson(route('hrz.rbx.profile'), ['saved_account'=>(string)$a->id])->assertNotFound();
        \Illuminate\Support\Facades\Http::assertNothingSent();
    }
}
