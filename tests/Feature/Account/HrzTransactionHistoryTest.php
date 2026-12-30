<?php

namespace Tests\Feature\Account;

use App\Models\User;
use App\Services\PaymentReviewService;
use Illuminate\Support\Carbon;

final class HrzTransactionHistoryTest extends TransactionCase
{
    public function test_guest_and_admin_follow_the_existing_account_policy(): void
    {
        foreach (['account.index', 'account.transactions'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
            $this->getJson(route($name))->assertUnauthorized();
        }
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (['account.index', 'account.transactions'] as $name) {
            $this->get(route($name), ['Accept' => 'text/html'])->assertRedirect(route('admin.dashboard'));
            $this->getJson(route($name))->assertForbidden();
        }
    }

    public function test_overview_and_history_share_ownership_even_with_matching_contact_email(): void
    {
        $mine = $this->regular();
        $foreign = $this->regular(['user_id' => $this->other->id, 'customer_email' => $this->owner->email]);
        $guest = $this->regular(['user_id' => null, 'customer_email' => $this->owner->email]);
        $this->codes(['q' => 'Diamond', 'user_id' => $this->other->id], [$mine->order_code]);
        $this->codes(['q' => 'Mobile'], [$mine->order_code]);
        $this->codes(['q' => $foreign->order_code], []);
        $this->codes(['q' => $guest->order_code], []);
        foreach (['account.index', 'account.transactions'] as $route) {
            $response = $this->get(route($route))->assertOk()->assertSee($mine->order_code)
                ->assertDontSee($foreign->order_code)->assertDontSee($guest->order_code);
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        }
        $this->actingAs($this->other)->get(route('account.transactions'))
            ->assertSee($foreign->order_code)->assertDontSee($mine->order_code);
    }

    public function test_search_by_partial_code_game_and_snapshot_is_literal(): void
    {
        $a = $this->regular([], 'Paket 50%_Bonus!');
        $this->regular([], 'Paket 50xxBonus');
        $b = $this->robloxOrder();
        $this->codes(['q' => substr($a->order_code, -9)], [$a->order_code]);
        $this->codes(['q' => '  Roblox  '], [$b->order_code]);
        $this->codes(['q' => '100 Robux'], [$b->order_code]);
        foreach (['%', '_', '!', '50%_Bonus!'] as $literal) {
            $this->codes(['q' => $literal], [$a->order_code]);
        }
    }

    public function test_all_status_filters_include_only_the_expected_derived_state(): void
    {
        $cases = [
            'awaiting_payment' => [],
            'paid' => ['payment_status' => 'paid'],
            'processing' => ['status' => 'processing', 'payment_status' => 'paid'],
            'completed' => ['status' => 'completed', 'payment_status' => 'paid'],
            'refunded' => ['status' => 'completed', 'payment_status' => 'refunded'],
            'cancelled' => ['status' => 'cancelled'],
            'failed' => ['status' => 'failed', 'payment_status' => 'paid'],
            'payment_failed' => ['payment_status' => 'failed'],
            'expired' => ['expires_at' => now()],
            'check' => ['payment_status' => 'pending'],
            'on_review' => ['payment_status' => 'paid'],
        ];
        $expected = [];
        foreach ($cases as $state => $values) {
            $order = $this->regular($values);
            $expected[$state] = $order->order_code;
            if ($state === 'on_review') {
                PaymentReviewService::hold($order->id, 'regular', 'DEMO1', 'review');
            }
        }
        $all = $this->history(['status' => 'all']);
        $this->assertSame(count($expected), $all->viewData('transactions')->total());
        $this->assertEqualsCanonicalizing(['all', ...array_keys($expected)], array_keys($all->viewData('states')));
        foreach ($expected as $state => $code) {
            $this->codes(['status' => $state], [$code]);
            $this->assertSame($state, $this->history(['status' => $state])->viewData('transactions')->items()[0]['state']);
        }
    }

    public function test_roblox_review_and_unmatched_checkout_are_not_awaiting_payment(): void
    {
        $active = $this->robloxOrder();
        $review = $this->robloxOrder([], 'review');
        $missing = $this->regular(['checkout_channel' => 'roblox', 'game_id' => $this->roblox->id]);
        $this->codes(['status' => 'on_review'], [$review->order_code]);
        $this->codes(['status' => 'check'], [$missing->order_code]);
        $this->codes(['status' => 'awaiting_payment'], [$active->order_code]);
    }

    public function test_period_boundaries_use_midnight_in_jakarta_not_utc(): void
    {
        // Today is Dec 31 WIB. Boundaries are the previous day's 17:00 UTC.
        foreach ([7 => '2026-12-24', 30 => '2026-12-01', 90 => '2026-10-02'] as $days => $date) {
            $boundary = Carbon::parse($date.' 17:00:00', 'UTC');
            $q = 'Period-'.$days;
            $this->regular(['created_at' => $boundary->copy()->subSecond()], $q);
            $included = $this->regular(['created_at' => $boundary], $q);
            $this->codes(['q' => $q, 'period' => (string) $days], [$included->order_code]);
        }
        $this->history(['period' => '7'])->assertSee('2026-12-25T00:00:00+07:00', false)
            ->assertSee('00:00 WIB')->assertSee('Desember 2026');
    }

    public function test_same_timestamp_pagination_keeps_valid_filters_and_drops_unknown_parameters(): void
    {
        $filters = ['q' => 'Diamond', 'status' => 'completed', 'period' => '30'];
        $finished = ['status' => 'completed', 'payment_status' => 'paid'];
        $codes = [];
        for ($i = 0; $i < 15; $i++) {
            $codes[] = $this->regular($finished)->order_code;
        }
        $this->regular($finished + ['created_at' => now()->subDays(40)]);
        $this->regular($finished + ['user_id' => $this->other->id]);
        $this->regular($finished, 'Bonus');
        $this->regular();
        $first = $this->history($filters + ['noise' => 'drop-me'])->assertSee('Berikutnya');
        $page = $first->viewData('transactions');
        $this->assertSame(10, $page->perPage());
        $this->assertSame(15, $page->total());
        $this->assertSame(2, $page->lastPage());
        $next = $page->nextPageUrl();
        $this->assertNotNull($next);
        $first->assertSee('href="'.e($next).'"', false);
        parse_str(parse_url($next, PHP_URL_QUERY), $query);
        $this->assertEquals($filters + ['page' => '2'], $query);
        $last = $this->get($next)->assertOk()->assertSee('Sebelumnya')->viewData('transactions');
        $this->assertCount(10, $page->items());
        $this->assertCount(5, $last->items());
        $this->assertNull($last->nextPageUrl());
        $this->assertSame(array_reverse($codes), array_column([...$page->items(), ...$last->items()], 'code'));
        $this->assertSame(array_column($page->items(), 'code'),
            array_column($this->get($last->previousPageUrl())->assertOk()->viewData('transactions')->items(), 'code'));
    }

    public function test_stale_page_returns_to_first_filtered_page_without_a_loop(): void
    {
        $order = $this->regular();
        foreach (['Diamond', 'Missing'] as $term) {
            $filters = ['q' => $term, 'status' => 'awaiting_payment', 'period' => '7'];
            $this->actingAs($this->owner)->get(route('account.transactions', $filters + ['page' => 99]))
                ->assertRedirect(route('account.transactions', $filters));
            $this->codes($filters, $term === 'Diamond' ? [$order->order_code] : []);
        }
    }

    public function test_empty_states_clear_search_reset_link_and_unenhanced_get_form(): void
    {
        $this->history()->assertSee('Belum ada transaksi')->assertDontSee('Transaksi tidak ditemukan')
            ->assertSee('method="GET"', false)->assertSee('data-ha-history-filter')
            ->assertSee('ha-filter-apply')->assertSee('Terapkan')->assertSee('data-ha-search-clear')
            ->assertSee('data-ha-status-more')->assertDontSee('ha-filter-reset');
        $a = $this->regular();
        $this->regular(['payment_status' => 'paid']);
        $filters = ['period' => '7', 'status' => 'awaiting_payment'];
        $missing = $this->history(['q' => 'Missing'] + $filters)->assertSee('Transaksi tidak ditemukan')
            ->assertDontSee('Belum ada transaksi')->assertSee('Reset filter');
        $this->assertMatchesRegularExpression(
            '~class="ha-filter-reset"\\s+href="'.preg_quote(route('account.transactions'), '~').'"~',
            $missing->getContent()
        );
        $this->codes(['q' => ''] + $filters, [$a->order_code]);
        $this->assertSame(2, $this->history()->viewData('transactions')->total());
    }

    public function test_invalid_query_parameters_are_rejected(): void
    {
        $this->actingAs($this->owner);
        foreach ([
            ['q' => ['bad']], ['q' => str_repeat('x', 101)], ['period' => '8'], ['period' => ['7']],
            ['status' => 'bogus'], ['status' => ['paid']], ['page' => '0'], ['page' => '2.5'],
            ['page' => '1000001'], ['page' => ['1']],
        ] as $query) {
            $this->getJson(route('account.transactions', $query))
                ->assertUnprocessable()->assertJsonValidationErrors(array_keys($query));
        }
    }

    public function test_rendered_snapshot_is_escaped_and_excludes_contact_target_and_internal_fields(): void
    {
        $name = '<b>Fixture & Test</b>';
        $order = $this->regular([], $name);
        PaymentReviewService::hold($order->id, 'regular', 'PRIVATE-AUDIT', 'review');
        $order->payments()->create(['gateway_order_id' => 'PRIVATE-PAY', 'gross_amount' => 13100]);
        $this->history()->assertSee($name)->assertDontSee($name, false)
            ->assertDontSee($order->customer_email)->assertDontSee($order->game_user_id)
            ->assertDontSee('PRIVATE-AUDIT')->assertDontSee('PRIVATE-PAY');
    }

    public function test_sandbox_visibility_uses_app_environment_only_and_never_switches_the_gateway(): void
    {
        $this->regular();
        $liveLabel = $this->regular(['payment_mode' => 'production']);
        $legacy = $this->regular(['payment_mode' => null]);
        $this->regular(['payment_mode' => 'unknown']);
        $this->regular(['checkout_channel' => 'unknown']);
        $this->assertSame(3, $this->history()->viewData('transactions')->total());
        $this->app->instance('env', 'staging');
        try {
            $this->codes([], [$legacy->order_code, $liveLabel->order_code]);
            $this->assertFalse(config('services.midtrans.is_production'));
            $this->assertSame('sandbox', config('hrz_roblox.mode'));
        } finally {
            $this->app->instance('env', 'testing');
        }
    }
}
