<?php

namespace Tests\Feature\Account;

use App\Mail\ProfileIdentityMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

final class HrzProfileEmailTest extends TransactionCase
{
    private const DESTINATION = 'next@example.test';
    private const ENDPOINT = '/account/profile/email';
    private string $password;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateSelected(['create_profile_email_changes_table']);
        $this->password = Str::random(32);
        $this->owner->forceFill(['password' => Hash::make($this->password)])->save();
        // No transport is contacted. The facade intercepts every send.
        Mail::fake();
        config(['mail.default' => 'smtp']);
        $this->actingAs($this->owner);
    }

    private function issue(string $email = self::DESTINATION): string
    {
        $this->post(self::ENDPOINT.'/request', ['new_email' => $email, 'current_password' => $this->password])
            ->assertSessionHasNoErrors()->assertSessionHas('profile_notice');
        $mail = Mail::sent(ProfileIdentityMail::class)->last();
        $this->assertTrue($mail->hasTo(strtolower(trim($email))));

        return $mail->verificationCode;
    }

    public function test_email_promotion_is_single_use_and_preserves_ownership_and_contacts(): void
    {
        $order = $this->regular();
        $old = $this->owner->email;
        $remember = $this->owner->getRememberToken();
        foreach ([$old, self::DESTINATION, $this->other->email] as $email) {
            DB::table('password_reset_tokens')->insert(['email' => $email, 'token' => Str::random(32)]);
        }
        $code = $this->issue(' Next@EXAMPLE.test ');
        $pending = DB::table('profile_email_changes')->first();
        $this->assertNotSame(self::DESTINATION, $pending->destination);
        $this->assertNotSame($code, $pending->code_digest);
        $this->assertSame($old, $this->owner->fresh()->email);
        $this->get('/account/profile')->assertSee('id="hp-code"', false)->assertDontSee($code);
        $this->post(self::ENDPOINT.'/confirm', ['verification_code' => $code])->assertSessionHasNoErrors();
        $account = $this->owner->fresh();
        $this->assertSame(self::DESTINATION, $account->email);
        $this->assertNotNull($account->email_verified_at);
        $this->assertNotSame($remember, $account->getRememberToken());
        $this->assertDatabaseCount('profile_email_changes', 0);
        $this->assertDatabaseCount('password_reset_tokens', 1);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $this->other->email]);
        $this->assertSame($order->customer_email, $order->fresh()->customer_email);
        $this->assertSame($account->id, $order->fresh()->user_id);
        Mail::assertSent(ProfileIdentityMail::class, fn ($m) => $m->hasTo($old) && $m->verificationCode === null);
        $this->post(self::ENDPOINT.'/confirm', ['verification_code' => $code])->assertSessionHasErrors('identity');
        Mail::assertSent(ProfileIdentityMail::class, 2);
    }

    public function test_wrong_password_and_log_mailer_never_issue_or_flash_credentials(): void
    {
        foreach (['smtp', 'log'] as $transport) {
            config(['mail.default' => $transport]);
            $this->post(self::ENDPOINT.'/request', ['current_password' => $transport === 'log' ? $this->password : 'incorrect',
                'new_email' => self::DESTINATION])->assertSessionHasErrors('identity')
                ->assertSessionMissing('_old_input.current_password')->assertSessionMissing('_old_input.new_email');
        }
        $this->assertDatabaseCount('profile_email_changes', 0);
        Mail::assertNothingSent();
    }

    public function test_duplicate_address_cannot_be_promoted_or_disclose_another_user(): void
    {
        $old = $this->owner->email;
        $taken = $this->other->email;
        $code = $this->issue($taken);
        $this->post(self::ENDPOINT.'/confirm', ['verification_code' => $code])->assertSessionHasErrors('identity');
        $this->assertSame($old, $this->owner->fresh()->email);
        $this->assertSame($taken, $this->other->fresh()->email);
        $this->assertDatabaseCount('profile_email_changes', 0);
    }

    public function test_new_request_supersedes_the_old_one_and_cancellation_removes_it(): void
    {
        $this->issue();
        $before = DB::table('profile_email_changes')->first()->code_digest;
        $this->issue('second@example.test');
        $this->assertDatabaseCount('profile_email_changes', 1);
        $this->assertNotSame($before, DB::table('profile_email_changes')->first()->code_digest);
        $this->delete(self::ENDPOINT)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('profile_email_changes', 0);
    }

    public function test_wrong_codes_are_bounded_and_expired_challenge_is_rejected(): void
    {
        $old = $this->owner->email;
        $this->issue();
        for ($i = 0; $i < 5; $i++) {
            $this->post(self::ENDPOINT.'/confirm', ['verification_code' => '00000000'])
                ->assertSessionHasErrors('identity')->assertSessionMissing('_old_input.verification_code');
        }
        $this->assertDatabaseCount('profile_email_changes', 0);
        $code = $this->issue();
        $this->travel(10)->minutes();
        $this->post(self::ENDPOINT.'/confirm', ['verification_code' => $code])->assertSessionHasErrors('identity');
        $this->assertSame($old, $this->owner->fresh()->email);
    }

    public function test_owner_and_authentication_state_are_bound_to_the_challenge(): void
    {
        $old = $this->owner->email;
        $code = $this->issue();
        $this->actingAs($this->other)->post(self::ENDPOINT.'/confirm',
            ['verification_code' => $code, 'user_id' => $this->owner->id])->assertSessionHasErrors('identity');
        $this->assertDatabaseCount('profile_email_changes', 1);
        $this->owner->forceFill(['password' => Hash::make(Str::random(24))])->save();
        $this->actingAs($this->owner)->post(self::ENDPOINT.'/confirm', ['verification_code' => $code])
            ->assertSessionHasErrors('identity');
        $this->assertSame($old, $this->owner->fresh()->email);
    }

    public function test_linked_google_blocks_address_change_but_allows_same_address_verification(): void
    {
        $this->owner->forceFill(['email_verified_at' => null, 'google_id' => 'subject'])->save();
        $this->post(self::ENDPOINT.'/request', ['new_email' => self::DESTINATION,
            'current_password' => $this->password])->assertSessionHasErrors('identity');
        $code = $this->issue($this->owner->email);
        $this->post(self::ENDPOINT.'/confirm', ['verification_code' => $code])->assertSessionHasNoErrors();
        $this->assertNotNull($this->owner->fresh()->email_verified_at);
        $this->assertSame('subject', $this->owner->fresh()->google_id);
    }

    public function test_delivery_failure_clears_pending_change(): void
    {
        $old = $this->owner->email;
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('private-transport-error'));
        $this->post(self::ENDPOINT.'/request', ['new_email' => self::DESTINATION,
            'current_password' => $this->password])->assertSessionHasErrors('identity');
        $this->assertDatabaseCount('profile_email_changes', 0);
        $this->assertSame($old, $this->owner->fresh()->email);
    }

    public function test_another_session_cannot_redeem_the_code(): void
    {
        $code = $this->issue();
        $this->withCookie(config('session.cookie'), Str::random(40))->post(self::ENDPOINT.'/confirm',
            ['verification_code' => $code])->assertSessionHasErrors('identity');
        $this->assertDatabaseCount('profile_email_changes', 1);
    }
}
