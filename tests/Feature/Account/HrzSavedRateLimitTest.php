<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Support\Facades\Http;

final class HrzSavedRateLimitTest extends TransactionCase
{
    public function test_guest_lookup_limit_survives_session_rotation(): void
    {
        $url = route('hrz.mlbb.lookup');
        for ($i = 0; $i < 12; $i++) {
            $this->postJson($url, [])->assertUnprocessable();
        }
        app('session')->driver()->regenerate();
        $this->postJson($url, [])->assertStatus(429)->assertHeader('Retry-After');
        Http::assertNothingSent();
        $this->travel(61)->seconds();
        $this->postJson($url, [])->assertUnprocessable();
    }

    public function test_customer_limit_is_independent_of_ip_and_other_customer(): void
    {
        $url = route('hrz.rbx.profile');
        $this->actingAs($this->owner);
        for ($i = 0; $i < 15; $i++) {
            $this->postJson($url, ['saved_account'=>'invalid'])->assertUnprocessable();
        }
        $this->withServerVariables(['REMOTE_ADDR'=>'192.0.2.10']);
        $this->postJson($url, ['saved_account'=>'invalid'])->assertStatus(429);
        $this->actingAs($this->other)->postJson($url, ['saved_account'=>'invalid'])->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_shared_ip_limit_applies_across_customers(): void
    {
        $url = route('hrz.mlbb.lookup');
        $this->withServerVariables(['REMOTE_ADDR'=>'192.0.2.20']);
        foreach ([$this->owner, $this->other, User::factory()->create(['role'=>'customer'])] as $user) {
            $this->actingAs($user);
            for ($i = 0; $i < 12; $i++) {
                $this->postJson($url, [])->assertUnprocessable();
            }
        }
        $this->actingAs(User::factory()->create(['role'=>'customer']))
            ->postJson($url, [])->assertStatus(429);
        Http::assertNothingSent();
    }

    public function test_saved_write_limit_does_not_mutate_accounts(): void
    {
        $this->actingAs($this->owner);
        $url = route('account.game-accounts.store');
        for ($i = 0; $i < 15; $i++) {
            $this->postJson($url, [])->assertUnprocessable();
        }
        $this->postJson($url, [])->assertStatus(429);
        $this->assertDatabaseCount('saved_game_accounts', 0);
    }
}
