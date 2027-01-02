<?php

namespace Tests\Feature\Account;

use App\Jobs\SendGuestInvoiceOtp;
use App\Models\GameProduct;
use App\Models\Order;
use App\Models\User;
use App\Services\GuestInvoiceRecoveryService;
use App\Services\MidtransService;
use App\Services\PaymentReviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

final class HrzTransactionInvoiceTest extends TransactionCase
{
    public function test_owner_can_follow_both_invoice_links_with_no_store(): void
    {
        $regular = $this->regular();
        $roblox = $this->robloxOrder();
        $list = $this->history()->assertSee('100 Robux')->assertDontSee('[SANDBOX] 100 Robux');
        foreach ([$regular, $roblox] as $order) {
            $url = $this->receipt($order);
            $list->assertSee('href="'.$url.'"', false);
            $response = $this->get($url)->assertOk()->assertSee($order->order_code);
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        }
        $this->get(route('orders.show', $roblox->order_code))->assertRedirect(route('hrz.rbx.receipt', $roblox->order_code));
    }

    public function test_guest_other_customer_and_admin_cannot_use_customer_invoice_or_payment_actions(): void
    {
        $regular = $this->regular();
        $roblox = $this->robloxOrder();
        $this->mock(MidtransService::class)->shouldNotReceive('createSnapTransaction');
        foreach ([null, $this->other, User::factory()->create(['role' => 'admin'])] as $user) {
            if ($user) {
                $this->actingAs($user);
            }
            foreach ([$regular, $roblox] as $order) {
                $this->get($this->receipt($order))->assertNotFound()
                    ->assertDontSee($order->customer_email)->assertDontSee($order->game_user_id);
            }
            $this->post(route('orders.payment.create', $regular->order_code))->assertNotFound();
            $this->postJson(route('hrz.rbx.pay', $roblox->order_code))->assertNotFound();
            $this->postJson(route('hrz.rbx.sync', $roblox->order_code))->assertNotFound();
        }
        $this->assertDatabaseCount('order_payments', 0);
    }

    public function test_legacy_roblox_redirect_still_checks_access_at_the_destination(): void
    {
        $rbx = $this->robloxOrder();
        $this->actingAs($this->other)->followingRedirects()
            ->get(route('orders.show', $rbx->order_code))->assertNotFound();
    }

    public function test_roblox_receipt_requires_matching_reference_channel_and_mode(): void
    {
        $this->actingAs($this->owner);
        foreach ([
            ['payment_mode' => null], ['checkout_channel' => 'regular'], ['order_code' => 'OTHER-REF'],
        ] as $change) {
            $rbx = $this->robloxOrder();
            DB::table('orders')->where('id', $rbx->id)->update($change);
            $this->get($this->receipt($rbx))->assertNotFound();
        }
    }

    public function test_regular_invoice_hides_payment_for_expired_or_held_orders_only(): void
    {
        $active = $this->regular();
        $expired = $this->regular(['expires_at' => now()]);
        $held = $this->regular();
        PaymentReviewService::hold($held->id, 'regular', 'HOLD1', 'review');
        $this->actingAs($this->owner);
        $this->get($this->receipt($active))->assertOk()->assertSee('class="od-pay-form"', false);
        $this->get($this->receipt($expired))->assertOk()->assertSee('Batas pembayaran telah berakhir')
            ->assertDontSee('class="od-pay-form"', false)->assertDontSee('Pesanan menunggu pembayaran');
        $this->get($this->receipt($held))->assertOk()->assertSee('Pembayaran sedang ditinjau')
            ->assertDontSee('class="od-pay-form"', false)->assertDontSee('HOLD1');
        $this->mock(MidtransService::class)->shouldNotReceive('createSnapTransaction');
        $this->post(route('orders.payment.create', $held->order_code))->assertSessionHas('error')
            ->assertRedirect(route('orders.show', $held->order_code));
        $this->assertDatabaseCount('order_payments', 0);
    }

    public function test_roblox_activity_hold_and_checkout_review_both_hide_payment(): void
    {
        $active = $this->robloxOrder();
        $held = $this->robloxOrder();
        $review = $this->robloxOrder([], 'review');
        PaymentReviewService::hold($held->id, 'roblox', 'HOLD2', 'review');
        $this->actingAs($this->owner);
        // No gateway credentials. Check the permission separately from SDK readiness.
        $this->get($this->receipt($active))->assertOk()->assertViewHas('canPay', true);
        foreach ([$held, $review] as $order) {
            $this->get($this->receipt($order))->assertOk()->assertViewHas('canPay', false)
                ->assertSee('Perlu pemeriksaan')->assertDontSee('id="rbPay"', false);
            $this->postJson(route('hrz.rbx.pay', $order->order_code))->assertStatus(409);
        }
    }

    private function checkout(): Order
    {
        $product = GameProduct::create([
            'game_id' => $this->game->id, 'code' => 'ML100', 'name' => '100 Diamond',
            'amount' => 100, 'unit' => 'Diamond', 'price' => 13100,
        ]);
        config(['games.availability.mobile-legends'=>true, 'hrz_order.ggapi_key'=>'fixture']);
        Http::fake(['https://use.ggapi.co.id/api/game-check/validate*'=>Http::response(['found'=>true,'nickname'=>'Fixture'])]);
        $proof = $this->postJson(route('hrz.mlbb.lookup'), ['user_id'=>'12345678','zone_id'=>'1234'])->assertOk()->json('proof');
        $response = $this->post(route('orders.store', ['game' => $this->game->slug]), [
            'checkout_intent' => $this->regularIntent($this->game), 'expected_price' => $product->price,
            'user_id' => '12345678', 'zone_id' => '1234', 'mlbb_proof'=>$proof,
            'customer_email' => 'checkout@example.test', 'product_id' => $product->id,
        ]);
        $response->assertRedirect();
        $order = Order::query()->sole();
        $response->assertRedirect(route('orders.show', $order->order_code));
        $this->assertSame('12345678', $order->game_user_id);
        $this->assertSame('regular', $order->checkout_channel);
        $this->assertNull($order->payment_mode);
        $this->assertSame('100 Diamond', $order->items()->sole()->product_name);

        return $order;
    }

    public function test_regular_checkout_binds_session_owner_not_game_id_or_contact_email(): void
    {
        $this->actingAs($this->owner);
        $order = $this->checkout();
        $this->assertSame($this->owner->id, $order->user_id);
        $this->assertDatabaseCount('guest_invoice_recoveries', 0);
        $this->codes(['q' => '100 Diamond'], [$order->order_code]);
    }

    public function test_guest_purchase_grant_is_limited_to_that_order_and_session(): void
    {
        $order = $this->checkout();
        $this->assertNull($order->user_id);
        $this->assertDatabaseHas('guest_invoice_recoveries', ['order_id' => $order->id]);
        $this->get($this->receipt($order))->assertOk();
        $this->get($this->receipt($this->regular(['user_id' => null])))->assertNotFound();
        $this->assertTrue(session()->invalidate());
        $this->withCookie(config('session.cookie'), Str::random(40));
        $this->get($this->receipt($order))->assertNotFound();
    }

    private function identity(Order $order): array
    {
        return ['order_code' => $order->order_code, 'email' => $order->customer_email];
    }

    public function test_recovery_response_is_generic_and_only_eligible_guests_queue_a_message(): void
    {
        $guest = $this->regular(['user_id' => null]);
        $guest->guestInvoiceRecovery()->create([]);
        $unlisted = $this->regular(['user_id' => null]);
        $member = $this->regular();
        $url = route('orders.recovery.request');
        $wrong = ['email' => 'wrong@example.test'] + $this->identity($guest);
        $generic = $this->postJson($url, $wrong)->assertStatus(202)->json();
        $this->assertSame(['message'], array_keys($generic));
        foreach ([$unlisted, $member] as $ineligible) {
            $this->postJson($url, $this->identity($ineligible))->assertStatus(202)->assertExactJson($generic);
        }
        Queue::assertNothingPushed();
        for ($i = 0; $i < 2; $i++) {
            $this->postJson($url, $this->identity($guest))->assertStatus(202)->assertExactJson($generic);
        }
        Queue::assertPushed(SendGuestInvoiceOtp::class, 1);
        $this->assertNotNull($guest->guestInvoiceRecovery()->firstOrFail()->code_hash);
    }

    private function issue(Order $guest): string
    {
        $guest->guestInvoiceRecovery()->create([]);
        // Keep the code in memory. Never read email, logs or private queue properties.
        $issued = app(GuestInvoiceRecoveryService::class)->issue(
            Request::create('/', 'POST'), $guest->order_code, $guest->customer_email
        );
        $this->assertNotNull($issued);

        return $issued['code'];
    }

    public function test_guest_recovery_restores_regular_and_roblox_receipts_once_and_rotates_session(): void
    {
        $verify = route('orders.recovery.verify');
        foreach ([$this->regular(['user_id' => null]), $this->robloxOrder(['user_id' => null])] as $guest) {
            $cookie = config('session.cookie');
            $oldId = Str::random(40);
            $this->withCookie($cookie, $oldId);
            $this->get($this->receipt($guest))->assertNotFound();
            $otp = $this->issue($guest);
            $payload = $this->identity($guest) + ['code' => $otp];
            $wrong = ['code' => ($otp === '00000000' ? '00000001' : '00000000')] + $payload;
            $this->postJson($verify, $wrong)->assertUnprocessable();
            $this->get($this->receipt($guest))->assertNotFound();
            $result = $this->postJson($verify, $payload)->assertOk()->assertJsonPath('success', true)
                ->assertJsonPath('url', $this->receipt($guest));
            $this->assertNull($guest->guestInvoiceRecovery()->firstOrFail()->code_hash);
            $rotated = $result->getCookie($cookie);
            $this->assertNotNull($rotated);
            $this->assertNotSame($oldId, $rotated->getValue());
            $this->withCookie($cookie, $rotated->getValue());
            $this->get($this->receipt($guest))->assertOk();
            $this->postJson($verify, $payload)->assertUnprocessable();
            $this->assertEmpty(session()->getHandler()->read($oldId));
            $this->withCookie($cookie, $oldId);
            $this->flushSession();
            $this->get($this->receipt($guest))->assertNotFound();
        }
    }

    public function test_signed_in_customer_keeps_only_the_rotated_session_after_guest_invoice_recovery(): void
    {
        $guest = $this->regular(['user_id' => null]);
        $payload = $this->identity($guest) + ['code' => $this->issue($guest)];
        config(['session.driver' => 'database', 'session.connection' => 'hrz_history']);
        $old = Str::random(40);
        $cookie = config('session.cookie');
        $fingerprint = fn ($sid) => \App\Services\Account\SessionRegistry::fingerprint($sid);
        DB::table('customer_session_grants')->insert(['user_id' => $this->owner->id,
            'fingerprint' => $fingerprint($old), 'last_seen' => now()->timestamp]);
        $response = $this->actingAs($this->owner)->withCookie($cookie, $old)
            ->postJson(route('orders.recovery.verify'), $payload)->assertOk()->assertJsonPath('success', true);
        $new = $response->getCookie($cookie)->getValue();
        $this->assertNotSame($old, $new);
        $this->assertDatabaseMissing('customer_session_grants', ['fingerprint' => $fingerprint($old)]);
        $this->assertDatabaseHas('customer_session_grants', ['fingerprint' => $fingerprint($new), 'user_id' => $this->owner->id]);
        $this->withCookie($cookie, $new)->get('/account/security')->assertOk();
        $this->assertAuthenticatedAs($this->owner);
    }

    public function test_expired_guest_recovery_code_grants_no_session(): void
    {
        $guest = $this->regular(['user_id' => null]);
        $payload = $this->identity($guest) + ['code' => $this->issue($guest)];
        $this->travel(11)->minutes();
        $this->postJson(route('orders.recovery.verify'), $payload)->assertUnprocessable();
        $this->get($this->receipt($guest))->assertNotFound();
    }

    public function test_payment_return_requires_ownership_and_does_not_confirm_payment(): void
    {
        $order = $this->regular();
        $order->payments()->create(['gateway_order_id' => 'TEST-RETURN', 'gross_amount' => 13100]);
        $url = route('midtrans.finish', ['order_id' => 'TEST-RETURN', 'transaction_status' => 'settlement']);
        $this->actingAs($this->other)->get($url)->assertNotFound();
        $this->actingAs($this->owner)->get($url)->assertRedirect(route('orders.show', $order->order_code));
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_simulated_regular_sandbox_confirmation_is_verified_and_idempotent(): void
    {
        $order = $this->regular();
        $order->payments()->create(['gateway_order_id' => 'TEST-PAY', 'gross_amount' => 13100]);
        $secret = Str::random(48);
        config(['services.midtrans.signature_key' => $secret, 'services.midtrans.server_key' => Str::random(48)]);
        $url = route('midtrans.notification');
        $body = ['order_id' => 'TEST-PAY', 'status_code' => '200', 'gross_amount' => '13100.00'];
        $verified = $body + [
            'transaction_status' => 'settlement', 'transaction_id' => 'TEST-TX', 'currency' => 'IDR',
            'fraud_status' => 'accept', 'payment_type' => 'qris', 'settlement_time' => '2026-12-31 00:30:00',
        ];
        Http::fake(['https://api.sandbox.midtrans.com/v2/TEST-PAY/status' => Http::response($verified)]);
        $this->postJson($url, $body + ['signature_key' => str_repeat('0', 128)])->assertForbidden();
        Http::assertNothingSent();
        $body['signature_key'] = hash('sha512', 'TEST-PAY20013100.00'.$secret);
        $this->postJson($url, $body)->assertOk();
        $this->postJson($url, $body)->assertOk();
        Http::assertSentCount(2);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame('2026-12-30 17:30:00', $order->fresh()->paid_at->utc()->toDateTimeString());
        $this->assertSame(1, $order->activities()->where('event', 'payment_confirmed')->count());
        $this->codes(['status' => 'paid'], [$order->order_code]);
    }
}
