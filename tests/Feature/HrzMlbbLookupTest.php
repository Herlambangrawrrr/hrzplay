<?php

namespace Tests\Feature;

use App\Models\Game;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class HrzMlbbLookupTest extends TestCase
{
    private const IDS = ['user_id'=>'12345678','zone_id'=>'1234'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default'=>'array','session.driver'=>'array','hrz_order.ggapi_key'=>'fixture']);
        $this->migrateSelected(['create_games_table']);
        config(['games.availability.mobile-legends'=>true]);
        Game::create(['name'=>'Mobile Legends','slug'=>'mobile-legends','category'=>'MOBA','status'=>'available','is_active'=>true]);
        Http::preventStrayRequests();
        $this->withCredentials()->withCookie(config('session.cookie'), Str::random(40));
    }

    public function test_lookup_requires_a_real_provider_result(): void
    {
        Http::fake(['https://use.ggapi.co.id/api/game-check/validate*'=>
            Http::response(['found'=>true,'nickname'=>'Contoh'])]);
        $response = $this->postJson(route('hrz.mlbb.lookup'), self::IDS)
            ->assertOk()->assertJsonPath('nickname','Contoh')->assertJsonStructure(['proof','ttl']);
        $record = Cache::get('hrz:live:v2:'.$response->json('proof'));
        $this->assertSame('1234', $record['zone_id']);
        $this->assertSame('12345678', $record['user_id']);
        Http::assertSent(fn($r)=>$r->hasHeader('x-ggapi-co-id','fixture')
            && str_contains($r->url(),'user_id=12345678') && str_contains($r->url(),'zone_id=1234'));
        $this->postJson(route('hrz.mlbb.lookup'), self::IDS)->assertOk();
        Http::assertSentCount(1);
    }

    public function test_no_manual_names_or_missing_key(): void
    {
        Http::fake();
        $this->postJson(route('hrz.mlbb.lookup'), self::IDS+['nickname'=>'Fake'])->assertStatus(422);
        config(['hrz_order.ggapi_key'=>'']);
        $this->postJson(route('hrz.mlbb.lookup'), self::IDS)->assertStatus(503)->assertJsonMissingPath('proof');
        Http::assertNothingSent();
    }

    public function test_unavailable_game_cannot_issue_proof_or_contact_provider(): void
    {
        Http::fake();
        $game = Game::where('slug', 'mobile-legends')->firstOrFail();
        config(['games.availability.mobile-legends'=>false]);
        $this->postJson(route('hrz.mlbb.lookup'), self::IDS)->assertNotFound()->assertJsonPath('error','game_unavailable')->assertJsonMissingPath('proof');
        config(['games.availability.mobile-legends'=>true]);
        $game->update(['status'=>'maintenance']);
        $this->postJson(route('hrz.mlbb.lookup'), self::IDS)->assertNotFound()->assertJsonMissingPath('proof');
        $game->update(['status'=>'available','is_active'=>false]);
        $this->postJson(route('hrz.mlbb.lookup'), self::IDS)->assertNotFound()->assertJsonMissingPath('proof');
        $game->delete();
        $this->postJson(route('hrz.mlbb.lookup'), self::IDS)->assertNotFound()->assertJsonMissingPath('proof');
        Http::assertNothingSent();
    }

    public function test_no_proof_on_failure(): void
    {
        Http::fakeSequence()->push(['found'=>false])->push([],401)->push(['found'=>true]);
        foreach ([404,503,502] as $code) {
            $this->postJson(route('hrz.mlbb.lookup'), self::IDS)->assertStatus($code)->assertJsonMissingPath('proof');
        }
    }
}
