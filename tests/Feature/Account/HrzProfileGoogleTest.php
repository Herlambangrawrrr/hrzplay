<?php

namespace Tests\Feature\Account;

use App\Models\User;
use App\Services\Account\GoogleConnection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Mockery;

final class HrzProfileGoogleTest extends TransactionCase
{
    private string $password;
    private const BASE = '/account/profile/google';

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateSelected(['create_profile_email_changes_table']);
        $this->password = Str::random(36);
        $this->owner->forceFill(['email' => 'profile.test@gmail.com', 'email_verified_at' => null,
            'password' => Hash::make($this->password)])->save();
        $this->actingAs($this->owner);
        config(['services.google' => [
            'client_id' => Str::random(20), 'client_secret' => Str::random(30),
            'redirect' => route('google.callback'),
        ]]);
    }

    private function begin(string $state): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('scopes')->once()->andReturnSelf();
        $provider->shouldReceive('with')->once()->andReturnSelf();
        $provider->shouldReceive('redirect')->once()->andReturnUsing(function () use ($state) {
            session()->put('state', $state);
            return redirect()->away('https://oauth.example.test/consent');
        });
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
        $this->post(self::BASE.'/start')->assertRedirect('https://oauth.example.test/consent');
    }

    private function finish(string $email, bool $verified = true): void
    {
        $profile = Mockery::mock();
        $profile->shouldReceive('getId')->andReturn('provider-subject-79');
        $profile->shouldReceive('getEmail')->andReturn($email);
        $profile->shouldReceive('getRaw')->andReturn(['email_verified' => $verified]);
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($profile);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
        $this->get(route('google.callback', ['state' => 'test-state']))->assertRedirect(route('account.profile'));
    }

    private function confirmation(): string
    {
        $step = session(GoogleConnection::KEY);
        $this->assertIsArray($step);

        return $step['ref'];
    }

    public function test_matching_callback_only_stages_link_and_password_confirmation_consumes_it_once(): void
    {
        $this->begin('test-state');
        $this->finish($this->owner->email);
        $this->assertNull($this->owner->fresh()->google_id);
        $this->get('/account/profile')->assertSee('Konfirmasi sambungan')->assertDontSee('provider-subject-79');
        $body = ['confirmation' => $this->confirmation(), 'current_password' => $this->password,
            'google_id' => 'ignored', 'user_id' => $this->other->id];
        $this->post(self::BASE.'/confirm', $body)->assertSessionHasNoErrors();
        $this->assertSame('provider-subject-79', $this->owner->fresh()->google_id);
        $this->assertNotNull($this->owner->fresh()->email_verified_at);
        $this->assertNull($this->other->fresh()->google_id);
        $this->post(self::BASE.'/confirm', $body)->assertSessionHasErrors('identity');
    }

    public function test_invalid_state_and_cancellation_clear_pending_authorization(): void
    {
        $this->begin('test-state');
        $this->get(route('google.callback', ['state' => 'different']))->assertSessionHasErrors('identity')
            ->assertSessionMissing(GoogleConnection::KEY)->assertSessionMissing('state');
        $this->begin('test-state');
        $this->delete(self::BASE)->assertSessionMissing(GoogleConnection::KEY)->assertSessionMissing('state');
        $this->assertNull($this->owner->fresh()->google_id);
    }

    public function test_wrong_email_unverified_email_or_wrong_password_do_not_link(): void
    {
        $this->begin('test-state');
        $this->finish($this->other->email);
        $this->assertNull(session(GoogleConnection::KEY));
        $this->begin('test-state');
        $this->finish($this->owner->email, false);
        $this->assertNull(session(GoogleConnection::KEY));
        $this->begin('test-state');
        $this->finish($this->owner->email);
        $this->post(self::BASE.'/confirm', ['confirmation' => $this->confirmation(),
            'current_password' => 'wrong'])->assertSessionHasErrors('identity')->assertSessionMissing('_old_input.current_password');
        $this->assertNull($this->owner->fresh()->google_id);
    }

    public function test_identity_cannot_be_reassigned_if_another_account_has_claimed_it(): void
    {
        $this->begin('test-state');
        $this->finish($this->owner->email);
        $this->other->forceFill(['google_id' => 'provider-subject-79'])->save();
        $this->post(self::BASE.'/confirm', ['confirmation' => $this->confirmation(),
            'current_password' => $this->password])->assertSessionHasErrors('identity');
        $this->assertNull($this->owner->fresh()->google_id);
        $this->assertSame('provider-subject-79', $this->other->fresh()->google_id);
    }

    public function test_disconnect_is_unavailable_without_a_working_password_and_explicit_confirmation(): void
    {
        $this->owner->forceFill(['google_id' => 'existing-subject'])->save();
        $this->get('/account/profile')->assertDontSee('Lepas sambungan Google</button>', false);
        $this->post(self::BASE.'/prepare', ['current_password' => 'unknown'])->assertSessionHasErrors('identity');
        $this->post(self::BASE.'/confirm', ['confirmation' => 'fake'])->assertSessionHasErrors('identity');
        $this->assertSame('existing-subject', $this->owner->fresh()->google_id);
        $this->post(self::BASE.'/prepare', ['current_password' => $this->password]);
        $ref = $this->confirmation();
        $this->post(self::BASE.'/confirm', ['confirmation' => $ref])->assertSessionHasNoErrors();
        $this->assertNull($this->owner->fresh()->google_id);
        $this->assertTrue(Hash::check($this->password, $this->owner->fresh()->password));
    }

    public function test_expired_or_cross_customer_confirmation_cannot_disconnect(): void
    {
        $this->owner->forceFill(['google_id' => 'existing-subject'])->save();
        $this->post(self::BASE.'/prepare', ['current_password' => $this->password]);
        $post = ['confirmation' => $this->confirmation()];
        $this->actingAs($this->other)->post(self::BASE.'/confirm', $post)->assertSessionHasErrors('identity');
        $this->travel(5)->minutes();
        $this->actingAs($this->owner)->post(self::BASE.'/confirm', $post)->assertSessionHasErrors('identity');
        $this->assertSame('existing-subject', $this->owner->fresh()->google_id);
    }

    public function test_guest_and_admin_are_blocked_from_sensitive_profile_actions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        foreach (['google/start', 'google/prepare', 'google/confirm', 'email/request', 'email/confirm'] as $path) {
            $this->actingAs($admin)->postJson('/account/profile/'.$path)->assertForbidden();
        }
        $this->app['auth']->forgetGuards();
        $this->postJson(self::BASE.'/start')->assertUnauthorized();
        $this->postJson('/account/profile/email/request')->assertUnauthorized();
    }
}
