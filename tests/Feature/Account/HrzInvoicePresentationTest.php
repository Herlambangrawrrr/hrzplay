<?php

declare(strict_types=1);

namespace Tests\Feature\Account;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;

#[Group('hrz-invoice-ui')]
final class HrzInvoicePresentationTest extends TransactionCase
{
    public function test_both_receipts_use_one_storefront_and_the_shared_assets(): void
    {
        $this->actingAs($this->owner);
        foreach ([$this->regular(), $this->robloxOrder()] as $order) {
            $page = $this->get($this->receipt($order))->assertOk()
                ->assertDontSee('<header class="navbar"', false)
                ->assertDontSee('hrz-roblox/invoice.css')
                ->assertSee('data-state="awaiting_payment"', false)
                ->assertSee('aria-current="step"', false)
                ->assertSee('31/12/2026, 01:30 WIB')
                ->assertSee('Rp13.100');
            foreach (['id="hrzBar"', '<footer ', 'id="hrzInvoice"', 'id="orderCode"',
                'assets/invoice/receipt.css', 'assets/invoice/receipt.js'] as $marker) {
                $this->assertSame(1, substr_count($page->getContent(), $marker), $marker);
            }
            $this->assertTrue($page->headers->hasCacheControlDirective('no-store'));
        }
    }

    public function test_regular_receipt_escapes_snapshots_and_keeps_the_post_form(): void
    {
        $product = '<i>Item & bonus</i>';
        $order = $this->regular([], $product);
        $this->actingAs($this->owner)->get($this->receipt($order))->assertOk()
            ->assertSee($product)->assertDontSee($product, false)
            ->assertSee('c•••@example.test')->assertSee('<details data-hi-contact>', false)
            ->assertSee('method="POST" action="'.route('orders.payment.create', $order->order_code).'"', false)
            ->assertSee('name="_token"', false)->assertDontSee('id="rbPay"', false);
    }

    public function test_missing_contact_and_closed_regular_orders_do_not_offer_payment(): void
    {
        $this->actingAs($this->owner);
        foreach ([
            'awaiting_payment' => ['customer_email' => null],
            'cancelled' => ['status' => 'cancelled'],
            'failed' => ['status' => 'failed'],
            'payment_failed' => ['payment_status' => 'failed'],
            'refunded' => ['payment_status' => 'refunded'],
        ] as $expected => $fields) {
            $page = $this->get($this->receipt($this->regular($fields)))->assertOk()
                ->assertSee('data-state="'.$expected.'"', false)
                ->assertDontSee('class="od-pay-form"', false);
            if ($expected === 'awaiting_payment') {
                $page->assertSee('Email kontak belum tersedia')->assertDontSee('data-hi-contact');
            } else {
                $page->assertDontSee('class="hi-steps"', false);
            }
        }
    }

    public function test_paid_does_not_imply_delivery_on_either_channel(): void
    {
        $this->actingAs($this->owner);
        foreach (['pending' => 'paid', 'processing' => 'processing', 'completed' => 'completed'] as $status => $state) {
            $fields = ['payment_status' => 'paid', 'paid_at' => now(), 'status' => $status];
            foreach ([$this->regular($fields), $this->robloxOrder($fields, 'paid')] as $order) {
                $page = $this->get($this->receipt($order))->assertOk()
                    ->assertSee('data-state="'.$state.'"', false)
                    ->assertSee('31/12/2026, 00:30 WIB')
                    ->assertDontSee('class="od-pay-form"', false)
                    ->assertDontSee('id="rbPay"', false)->assertDontSee('id="rbSync"', false);
                $this->assertSame($status === 'completed' ? 4 : 2,
                    substr_count($page->getContent(), 'data-phase="done"'));
            }
        }
    }

    public function test_ready_roblox_checkout_preserves_snap_controls_without_rendering_server_key(): void
    {
        $server = $this->enableTestGateway();
        $order = $this->robloxOrder();
        DB::table('hrz_roblox_checkouts')->where('order_id', $order->id)->update(['payment_choice' => 'qr']);
        $this->actingAs($this->owner)->get($this->receipt($order))->assertOk()
            ->assertSee('id="rbx"', false)->assertSee('class="rbInvoice"', false)
            ->assertSee('data-channels="other_qris"', false)
            ->assertSee('data-pay="'.route('hrz.rbx.pay', $order->order_code, false).'"', false)
            ->assertSee('data-sync="'.route('hrz.rbx.sync', $order->order_code, false).'"', false)
            ->assertSee('id="rbAll"', false)->assertSee('id="rbPay"', false)
            ->assertSee('id="rbSync"', false)->assertSee('id="rbResult"', false)
            ->assertSee('app.sandbox.midtrans.com/snap/snap.js')->assertSee('hrz-roblox/payment.js')
            ->assertSee('Rp14.000')->assertSee('−Rp900')
            ->assertDontSee($server)->assertDontSee($order->customer_email);
    }

    public function test_unavailable_and_reviewed_roblox_orders_do_not_load_snap(): void
    {
        $this->actingAs($this->owner)->get($this->receipt($this->robloxOrder()))->assertOk()
            ->assertDontSee('id="rbPay"', false)->assertDontSee('id="rbSync"', false)
            ->assertDontSee('/snap/snap.js');
        $this->enableTestGateway();
        $this->get($this->receipt($this->robloxOrder([], 'review')))->assertOk()
            ->assertSee('Perlu pemeriksaan')->assertSee('id="rbSync"', false)
            ->assertDontSee('id="rbPay"', false)->assertDontSee('/snap/snap.js');
    }

    private function enableTestGateway(): string
    {
        // Ephemeral placeholders for rendering only. TransactionCase blocks real HTTP requests.
        $server = 'SB-Mid-server-'.Str::random(16);
        config(['hrz_roblox.sandbox' => ['server' => $server, 'client' => 'SB-Mid-client-'.Str::random(16)]]);

        return $server;
    }
}
