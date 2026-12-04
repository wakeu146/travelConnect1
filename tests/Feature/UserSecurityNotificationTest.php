<?php

namespace Tests\Feature;

use App\Mail\UserSecurityAlertMail;
use App\Mail\VerifyAccountMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserSecurityNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_change_sends_a_security_alert(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $challenge = $user->loginChallenges()->create([
            'token_hash' => hash('sha256', 'pending-login-token'),
            'expires_at' => now()->addMinutes(15),
        ]);

        $this->actingAs($user)
            ->put(route('settings.password'), [
                'password' => 'a-new-secure-password',
                'password_confirmation' => 'a-new-secure-password',
            ])
            ->assertSessionHas('password_status');

        $this->assertNotNull($challenge->fresh()->consumed_at);
        Mail::assertSent(
            UserSecurityAlertMail::class,
            fn (UserSecurityAlertMail $mail): bool => $mail->hasTo($user->email)
                && $mail->eventMessage === __('messages.security_events.password_changed'),
        );
    }

    public function test_changing_account_email_requires_reverification_and_notifies_both_addresses(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'email' => 'old-address@example.com',
        ]);
        $challenge = $user->loginChallenges()->create([
            'token_hash' => hash('sha256', 'pending-login-token'),
            'expires_at' => now()->addMinutes(15),
        ]);

        $this->actingAs($user)
            ->put(route('settings.profile'), [
                'name' => $user->name,
                'email' => 'new-address@example.com',
                'phone' => $user->phone,
            ])
            ->assertRedirect(route('verification.notice'));

        $user->refresh();
        $this->assertGuest();
        $this->assertSame('new-address@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue($user->requiresEmailVerification());
        $this->assertNotNull($challenge->fresh()->consumed_at);
        Mail::assertSent(VerifyAccountMail::class, fn (VerifyAccountMail $mail): bool => $mail->hasTo($user->email));
        Mail::assertSent(
            UserSecurityAlertMail::class,
            fn (UserSecurityAlertMail $mail): bool => $mail->hasTo('old-address@example.com')
                && $mail->eventMessage === __('messages.security_events.email_changed_old', [
                    'new_email' => 'new-address@example.com',
                ]),
        );
        Mail::assertSent(
            UserSecurityAlertMail::class,
            fn (UserSecurityAlertMail $mail): bool => $mail->hasTo('new-address@example.com')
                && $mail->eventMessage === __('messages.security_events.email_changed_new', [
                    'old_email' => 'old-address@example.com',
                ]),
        );
    }

    public function test_phone_change_email_uses_the_users_locale_and_request_context(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'phone' => null,
            'preferred_locale' => 'fr',
        ]);

        $this->from(route('settings'))
            ->actingAs($user)
            ->withServerVariables([
                'REMOTE_ADDR' => '203.0.113.15',
                'HTTP_USER_AGENT' => 'TravelConnect test browser',
            ])
            ->put(route('settings.profile'), [
                'name' => $user->name,
                'email' => $user->email,
                'phone_country' => 'CM',
                'phone_number' => '677123456',
                'profile_category' => 'student',
            ])
            ->assertRedirect(route('settings'))
            ->assertSessionHas('status', 'Profil mis à jour.');

        Mail::assertSent(
            UserSecurityAlertMail::class,
            fn (UserSecurityAlertMail $mail): bool => $mail->hasTo($user->email)
                && $mail->locale === 'fr'
                && $mail->eventMessage === __('messages.security_events.phone_changed', [], 'fr')
                && $mail->ipAddress === '203.0.113.15'
                && $mail->device === 'TravelConnect test browser',
        );
    }
}
