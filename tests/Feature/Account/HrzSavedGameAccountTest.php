<?php
namespace Tests\Feature\Account;

use App\Models\Game;
use App\Models\User;
use App\Services\SavedGameAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class HrzSavedGameAccountTest extends TestCase
{
    private User $owner;
    private Request $request;
    private SavedGameAccountService $service;
    private string $proof;
    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateSelected(['create_users_table','create_games_table','add_role_to_users_table','create_saved_game_accounts_table']);
        Http::preventStrayRequests();
        config(['games.availability.roblox'=>true,'games.availability.mobile-legends'=>true]);
        foreach (['roblox','mobile-legends'] as $slug) {
            Game::create(['name'=>$slug,'slug'=>$slug,'category'=>'Game','status'=>'available']);
        }
        $this->owner = User::factory()->create(['role'=>'customer']);
        $this->request = Request::create('/');
        $this->request->setLaravelSession(app('session')->driver());
        $this->request->setUserResolver(fn()=> $this->owner);
        $this->service = app(SavedGameAccountService::class);
        $this->proof = str_repeat('A',48);
        $this->seedProof();
    }
    private function seedProof(string $id='156', ?string $sid=null): void
    {
        Cache::put('hrz:rbx:proof:'.$this->proof,['game'=>'roblox','customer_id'=>$this->owner->id,'verified_at'=>now()->timestamp,'sid'=>$sid ?? $this->request->session()->getId(), 'user'=>['id'=>$id,'name'=>'PlayerOne','display'=>'Player One']],600);
    }
    public function test_verified_identity_ignores_request_fields(): void
    {
        $this->request->merge(['user_id'=>999,'username'=>'Fake','game_user_id'=>'999','last_verified_at'=>'2000-01-01']);
        $a=$this->service->save($this->request,'roblox',$this->proof,' Main ',true);
        $this->assertSame($this->owner->id,$a->user_id);
        $this->assertSame('156',$a->game_user_id);
        $this->assertSame('',$a->game_zone_id);
        $this->assertSame('PlayerOne',$a->username);
        $this->assertSame('Main',$a->label);
        $this->assertTrue($a->is_favorite);
        $this->assertNotNull($a->last_verified_at);
    }
    public function test_duplicate_rejected(): void
    {
        $this->service->save($this->request,'roblox',$this->proof);
        $this->expectException(ValidationException::class);
        $this->service->save($this->request,'roblox',$this->proof);
    }
    public function test_multiple_accounts_and_quota(): void
    {
        config(['hrz_saved_accounts.max_per_customer'=>2]);
        $this->service->save($this->request,'roblox',$this->proof);
        $this->seedProof('157');
        $this->service->save($this->request,'roblox',$this->proof);
        $this->assertSame(2,$this->owner->savedGameAccounts()->count());
        $this->seedProof('158');
        $this->expectException(ValidationException::class);
        $this->service->save($this->request,'roblox',$this->proof);
    }
    public function test_other_customer_can_save_same_identity(): void
    {
        $this->service->save($this->request,'roblox',$this->proof);
        $this->owner=User::factory()->create(['role'=>'customer']);
        $this->seedProof();
        $a=$this->service->save($this->request,'roblox',$this->proof);
        $this->assertSame($this->owner->id,$a->user_id);
    }
    public function test_foreign_session_proof_rejected(): void
    {
        $this->seedProof('156','foreign-session');
        $this->expectException(ValidationException::class);
        $this->service->save($this->request,'roblox',$this->proof);
    }
    public function test_missing_proof_rejected(): void
    {
        Cache::forget('hrz:rbx:proof:'.$this->proof);
        $this->expectException(ValidationException::class);
        $this->service->save($this->request,'roblox',$this->proof);
    }
    public function test_admin_rejected(): void
    {
        $this->owner->forceFill(['role'=>'admin'])->save();
        $this->expectException(HttpException::class);
        $this->service->save($this->request,'roblox',$this->proof);
    }
    public function test_guest_rejected(): void
    {
        $this->request->setUserResolver(fn()=>null);
        $this->expectException(HttpException::class);
        $this->service->save($this->request,'roblox',$this->proof);
    }
    public function test_disabled_game_rejected(): void
    {
        config(['games.availability.roblox'=>false]);
        $this->expectException(ValidationException::class);
        $this->service->save($this->request,'roblox',$this->proof);
    }
    public function test_mlbb_uses_exact_verified_ids(): void
    {
        Cache::put('hrz:live:v2:'.$this->proof,['game'=>'mobile-legends','customer_id'=>$this->owner->id,'verified_at'=>now()->timestamp,'session'=>$this->request->session()->getId(),'user_id'=>'123456789','zone_id'=>'1234','nickname'=>'Nickname'],600);
        $a=$this->service->save($this->request,'mobile-legends',$this->proof);
        $this->assertSame('123456789',$a->game_user_id);
        $this->assertSame('1234',$a->game_zone_id);
        $this->assertSame('Nickname',$a->display_name);
        $this->assertNull($a->username);
    }
    public function test_update_and_delete_owned_account(): void
    {
        $a=$this->service->save($this->request,'roblox',$this->proof);
        $a=$this->service->update($this->request,$a->id,'New',true);
        $this->assertSame('New',$a->label);
        $this->assertTrue($a->is_favorite);
        $this->assertSame('156',$a->game_user_id);
        $this->service->delete($this->request,$a->id);
        $this->assertSame(0,$this->owner->savedGameAccounts()->count());
    }
    public function test_foreign_update_rejected(): void
    {
        $a=$this->service->save($this->request,'roblox',$this->proof);
        $this->owner=User::factory()->create(['role'=>'customer']);
        $this->expectException(ModelNotFoundException::class);
        $this->service->update($this->request,$a->id,'Fake',true);
    }
    public function test_foreign_delete_rejected(): void
    {
        $a=$this->service->save($this->request,'roblox',$this->proof);
        $this->owner=User::factory()->create(['role'=>'customer']);
        $this->expectException(ModelNotFoundException::class);
        $this->service->delete($this->request,$a->id);
    }
    public function test_proof_cannot_cross_customer_even_in_same_session(): void
    {
        $this->owner=User::factory()->create(['role'=>'customer']);
        $this->expectException(ValidationException::class);
        $this->service->save($this->request,'roblox',$this->proof);
    }
}
