<?php

namespace Tests\Feature\Account;

use App\Models\GameProduct;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class HrzCheckoutSecurityTest extends TransactionCase
{
    private function payload(): array
    {
        config(['games.availability.mobile-legends'=>true, 'hrz_order.ggapi_key'=>'fixture']);
        $product = GameProduct::create(['game_id'=>$this->game->id,'code'=>'SEC100','name'=>'Diamond','amount'=>100,'unit'=>'Diamond','price'=>13100]);
        return ['checkout_intent'=>$this->regularIntent($this->game), 'expected_price'=>$product->price,
            'user_id'=>'12345678','zone_id'=>'1234','customer_email'=>'fixture@example.test','product_id'=>$product->id];
    }

    private function proof(array $payload): string
    {
        Http::fake(['https://use.ggapi.co.id/api/game-check/validate*'=>Http::response(['found'=>true,'nickname'=>'Fixture'])]);
        return $this->postJson(route('hrz.mlbb.lookup'), array_intersect_key($payload, array_flip(['user_id','zone_id'])))->assertOk()->json('proof');
    }

    public function test_missing_proof_cannot_create_order(): void
    {
        $this->post(route('orders.store',$this->game->slug),$this->payload())->assertSessionHasErrors('user_id');
        $this->assertDatabaseCount('orders',0);
    }

    public function test_disabled_game_rejects_even_valid_proof(): void
    {
        $payload=$this->payload();
        $payload['mlbb_proof']=$this->proof($payload);
        config(['games.availability.mobile-legends'=>false]);
        $this->post(route('orders.store',$this->game->slug),$payload)->assertNotFound();
        $this->assertDatabaseCount('orders',0);
    }

    public function test_tampered_identity_cannot_create_order(): void
    {
        $payload=$this->payload();
        $payload['mlbb_proof']=$this->proof($payload);
        $payload['zone_id']='9999';
        $this->post(route('orders.store',$this->game->slug),$payload)->assertSessionHasErrors('user_id');
        $this->assertDatabaseCount('orders',0);
    }

    public function test_malformed_and_expired_proof_rejected(): void
    {
        $payload=$this->payload();
        $payload['mlbb_proof']=$this->proof($payload);
        $key='hrz:live:v2:'.$payload['mlbb_proof'];
        $record=Cache::get($key);
        foreach (['broken',array_replace($record,['verified_at'=>now()->timestamp-600]),array_replace($record,['session'=>'foreign']),array_replace($record,['customer_id'=>$this->other->id])] as $invalid) {
            Cache::put($key,$invalid,600);
            $this->post(route('orders.store',$this->game->slug),$payload)->assertSessionHasErrors('user_id');
        }
        $this->assertDatabaseCount('orders',0);
    }

    public function test_regular_endpoint_cannot_bypass_roblox_checkout(): void
{
    $this->post(
        route('orders.store', $this->roblox->slug),
        $this->payload()
    )->assertStatus(409);

    $this->assertDatabaseCount('orders', 0);
}
}
