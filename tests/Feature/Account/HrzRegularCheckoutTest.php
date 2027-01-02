<?php

namespace Tests\Feature\Account;

use App\Models\Game;
use App\Models\GameProduct;
use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class HrzRegularCheckoutTest extends TransactionCase
{
    private Game $sample;
    private GameProduct $product;
    private string $url;
    private array $fields;

    protected function setUp(): void
    {
        parent::setUp();
        config(['games.availability.checkout-fixture' => true]);
        $this->sample = Game::create(['name' => 'Fixture', 'slug' => 'checkout-fixture', 'category' => 'Game',
            'status' => 'available', 'id_type' => 'User ID dan Zone ID']);
        $this->product = GameProduct::create(['game_id' => $this->sample->id, 'code' => 'SAMPLE',
            'name' => '100 Units', 'amount' => 100, 'unit' => 'Unit', 'price' => 13100]);
        $this->url = route('orders.store', $this->sample->slug);
        $this->fields = ['user_id' => '00012345', 'zone_id' => '003', 'customer_email' => ' Guest@Example.test ',
            'product_id' => $this->product->id, 'expected_price' => 13100];
    }

    private function intent(): array
    {
        return $this->fields + ['checkout_intent' => $this->regularIntent($this->sample)];
    }

    public function test_guest_retry_uses_identical_snapshot_and_recovers_after_lost_grant(): void
    {
        $body = $this->intent();
        $url = $this->postJson($this->url, $body)->assertCreated()->json('url');
        $order = Order::sole();
        $this->assertSame('guest@example.test', $order->customer_email);
        $this->assertSame('00012345', $order->game_user_id);
        $this->assertSame('003', $order->game_zone_id);
        $this->assertSame(13100, $order->total_amount);
        $this->assertSame(13100, $order->items()->sole()->price);
        $this->assertNull($order->user_id);
        $this->assertNull($order->payment_mode);
        $this->assertSame($this->receipt($order), $url);
        session()->forget('hrz.order_access.'.$order->id);
        session()->save();
        $this->get($url)->assertNotFound();
        $this->product->update(['is_active' => false, 'price' => 25000]);
        $body['customer_email'] = 'guest@example.test';
        $body['product_id'] = (string) $this->product->id;
        $this->postJson($this->url, $body)->assertOk()->assertExactJson(['url' => $url]);
        $this->get($url)->assertOk();
        foreach (['orders','order_items','regular_checkout_intents','guest_invoice_recoveries'] as $table) {
            $this->assertDatabaseCount($table, 1);
        }
        $row = DB::table('regular_checkout_intents')->sole();
        foreach (['actor_hash','intent_hash','payload_hash'] as $field) {
            $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/D', $row->$field);
        }
    }

    public function test_same_intent_different_payload_is_rejected_even_if_product_reference_is_gone(): void
    {
        $body = $this->intent();
        $this->postJson($this->url, $body)->assertCreated();
        $this->product->delete();
        foreach (['user_id' => '12345', 'zone_id' => '3', 'product_id' => 100, 'customer_email' => 'new@example.test',
            'expected_price' => 1] as $field => $value) {
            $this->postJson($this->url, [$field => $value] + $body)->assertStatus(409)->assertJsonMissingPath('url');
        }
        $this->postJson($this->url, $body)->assertOk();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_repeated_purchase_requires_a_new_intent(): void
    {
        $this->actingAs($this->owner);
        $one = $this->intent();
        $a = $this->postJson($this->url, $one)->assertCreated()->json('url');
        $this->postJson($this->url, $one)->assertOk()->assertJsonPath('url', $a);
        $b = $this->postJson($this->url, $this->intent())->assertCreated()->json('url');
        $this->assertNotSame($a, $b);
        $this->assertSame(2, Order::where('user_id', $this->owner->id)->count());
        $this->assertDatabaseCount('guest_invoice_recoveries', 0);
        $this->actingAs($this->other)->postJson($this->url, $one)->assertNotFound();
        $this->get($a)->assertNotFound();
    }

    public function test_another_guest_cannot_claim_or_create_with_foreign_ticket(): void
    {
        $one = $this->intent();
        $unused = $this->intent();
        $url = $this->postJson($this->url, $one)->assertCreated()->json('url');
        session()->invalidate();
        $this->withCookie(config('session.cookie'), Str::random(40));
        $this->postJson($this->url, $one)->assertNotFound();
        $this->postJson($this->url, $unused)->assertNotFound();
        $this->get($url)->assertNotFound();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_even_same_customer_cannot_submit_ticket_from_other_session(): void
    {
        $this->actingAs($this->owner);
        $one = $this->intent();
        session()->invalidate();
        $this->withCookie(config('session.cookie'), Str::random(40));
        $this->postJson($this->url, $one)->assertNotFound();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_missing_malformed_and_expired_intents_cannot_write(): void
    {
        $data = $this->intent();
        $this->postJson($this->url, $this->fields)->assertStatus(419);
        $this->postJson($this->url, ['checkout_intent' => 'forged'] + $data)->assertStatus(419);
        $this->travel(31)->minutes();
        $this->postJson($this->url, $data)->assertStatus(419);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_price_cannot_be_overridden_and_existing_form_handles_stale_price(): void
    {
        $body = $this->intent();
        foreach (['price','total_amount','subtotal','quantity','expected_price'] as $field) {
            $this->postJson($this->url, [$field => 1] + $body)->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->product->update(['price' => 25000]);
        $this->postJson($this->url, $body)->assertUnprocessable()->assertJsonValidationErrors('expected_price');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('regular_checkout_intents', 0);
    }

    public function test_product_game_and_snapshot_availability_checked_inside_checkout(): void
    {
        $body = $this->intent();
        $this->product->update(['is_active' => false]);
        $this->postJson($this->url, $body)->assertUnprocessable();
        $this->product->update(['is_active' => true, 'game_id' => $this->roblox->id]);
        $this->postJson($this->url, $body)->assertUnprocessable();
        $this->sample->update(['status' => 'coming_soon']);
        $this->postJson($this->url, $body)->assertNotFound();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_invalid_html_submission_flashes_only_safe_fields_and_can_be_corrected(): void
    {
        $body = $this->intent();
        $this->from(route('games.show', $this->sample->slug))->post($this->url, [
            'customer_email' => 'invalid', 'mlbb_proof' => 'private', 'product_id' => ['invalid'],
            'unrelated' => 'private',
        ] + $body)->assertRedirect()->assertSessionHasErrors(['customer_email', 'product_id']);
        $this->assertSame(['user_id'=>'00012345','zone_id'=>'003','customer_email'=>'invalid'], session()->getOldInput());
        $this->postJson($this->url, $body)->assertCreated();
    }

    public function test_actor_throttle_counts_malformed_input_and_localizes_retry(): void
    {
        $body = $this->intent();
        $this->withUnencryptedCookie('hrz_locale', 'en');
        for ($n=0; $n<8; $n++) {
            $this->postJson($this->url, [])->assertUnprocessable();
        }
        $this->postJson($this->url, $body)->assertStatus(429)->assertHeader('Retry-After', '60')
            ->assertJsonPath('message', __('checkout.throttled', ['seconds'=>60], 'en'));
        $this->assertDatabaseCount('orders', 0);
        $this->travel(61)->seconds();
        $this->postJson($this->url, $body)->assertCreated();
    }

    public function test_customer_limit_survives_ip_change_but_not_shared_by_another_customer(): void
    {
        $this->actingAs($this->owner);
        for ($n=0; $n<8; $n++) {
            $this->postJson($this->url, [])->assertUnprocessable();
        }
        $this->withServerVariables(['REMOTE_ADDR'=>'192.0.2.17'])->postJson($this->url, [])->assertStatus(429);
        $this->actingAs($this->other)->postJson($this->url, [])->assertUnprocessable();
    }

    public function test_guest_session_rotation_hits_shared_guest_limit(): void
    {
        for ($n=0; $n<32; $n++) {
            $this->withCookie(config('session.cookie'), Str::random(40))->postJson($this->url, [])->assertUnprocessable();
        }
        $this->withCookie(config('session.cookie'), Str::random(40))->postJson($this->url, [])->assertStatus(429);
        $this->actingAs($this->owner)->postJson($this->url, [])->assertUnprocessable();
    }

    public function test_committed_order_can_be_recovered_after_verification_expiry_without_new_write(): void
    {
        // Same isolated, mocked provider as HrzCheckoutSecurityTest.
        config(['games.availability.mobile-legends'=>true, 'hrz_order.ggapi_key'=>'fixture']);
        Http::fake(['https://use.ggapi.co.id/api/game-check/validate*'=>Http::response(['found'=>true,'nickname'=>'Fixture'])]);
        $this->product->update(['game_id'=>$this->game->id]);
        $url = route('orders.store', $this->game->slug);
        $body = $this->fields + ['checkout_intent'=>$this->regularIntent($this->game)];
        $unused = $this->regularIntent($this->game);
        $proof = $this->postJson(route('hrz.mlbb.lookup'), array_intersect_key($body, array_flip(['user_id','zone_id'])))
            ->assertOk()->json('proof');
        $body['mlbb_proof'] = $proof;
        $path = $this->postJson($url, $body)->assertCreated()->json('url');
        Cache::forget('hrz:live:v2:'.$proof);
        $this->postJson($url, ['checkout_intent'=>$unused] + $body)->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->travel(31)->minutes();
        $this->postJson($url, $body)->assertOk()->assertJsonPath('url', $path);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_shared_ip_budget_spans_authenticated_accounts(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->actingAs(\App\Models\User::factory()->create(['role'=>'customer']));
            for ($j = 0; $j < 8; $j++) {
                $this->postJson($this->url, [])->assertUnprocessable();
            }
        }
        $this->actingAs($this->owner)->postJson($this->url, [])->assertStatus(429);
    }

    public function test_failure_at_ledger_insert_rolls_back_every_row(): void
    {
        $body = $this->intent();
        $this->withoutExceptionHandling();
        DB::listen(static function ($event) {
            if (str_starts_with(strtolower($event->sql), 'insert into "regular_checkout_intents"')) {
                throw new \LogicException('Synthetic rollback');
            }
        });
        try {
            $this->postJson($this->url, $body);
            $this->fail('Expected fixture failure');
        } catch (\LogicException $e) {
            $this->assertSame('Synthetic rollback', $e->getMessage());
        }
        foreach (['orders', 'order_items', 'regular_checkout_intents', 'guest_invoice_recoveries'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertSame(0, DB::transactionLevel());
    }

    public function test_checkout_translations_and_form_render_in_both_languages(): void
    {
        $this->artisan('hrz:roblox --sync')->assertSuccessful();
        foreach (['checkout', 'checkout_form', 'robux', 'robux_feedback'] as $group) {
            $this->assertSame(array_keys(__($group, [], 'id')), array_keys(__($group, [], 'en')));
        }
        foreach (['id','en','id'] as $locale) {
            $this->withUnencryptedCookie('hrz_locale', $locale);
            $this->get(route('games.show', $this->sample->slug))->assertOk()->assertSee(__('checkout.summary', [], $locale))
                ->assertSee('name="checkout_intent"', false);
            $this->get(route('games.show', 'roblox'))->assertOk()->assertSee(__('checkout.summary', [], $locale));
        }
    }
}
