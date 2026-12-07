<?php

namespace Tests\Feature;

use App\Mail\VerifyAccountMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_user_cannot_sign_in_and_can_resend_verification_email(): void
    {
        Mail::fake();
        $user = User::factory()->unverified()->create([
            'email_verification_required' => true,
            'preferred_locale' => 'fr',
        ]);
        $this->withSession(['pending_email_verification_user_id' => $user->id])
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee($user->email);

        $this->withSession(['pending_email_verification_user_id' => $user->id])
            ->post(route('verification.send'))
            ->assertSessionHas('status', __('messages.email_verification_resent'));

        Mail::assertSent(
            VerifyAccountMail::class,
            function (VerifyAccountMail $mail) use ($user): bool {
                if (! $mail->hasTo($user->email) || $mail->locale !== 'fr') {
                    return false;
                }

                $mail->assertSeeInText('&lang=fr&')
                    ->assertDontSeeInText('&amp;');

                return str_contains($mail->verificationUrl, 'lang=fr');
            },
        );
    }

    public function test_verification_link_is_valid_before_its_two_minute_expiry(): void
    {
        Mail::fake();
        $user = User::factory()->unverified()->create([
            'email_verification_required' => true,
            'preferred_locale' => 'fr',
        ]);
        $this->withSession(['pending_email_verification_user_id' => $user->id])
            ->post(route('verification.send'))
            ->assertRedirect();

        $verificationUrl = null;
        Mail::assertSent(
            VerifyAccountMail::class,
            function (VerifyAccountMail $mail) use (&$verificationUrl): bool {
                $verificationUrl = $mail->verificationUrl;

                return true;
            },
        );
        $this->assertIsString($verificationUrl);

        $this->travel(1)->minute();
        $this->withSession([])->get($verificationUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', __('messages.email_verified_login_prompt', [], 'fr'));

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertGuest();
        $this->assertDatabaseCount('user_devices', 0);
    }

    public function test_verification_link_expires_after_two_minutes(): void
    {
        Mail::fake();
        $user = User::factory()->unverified()->create([
            'email_verification_required' => true,
        ]);
        $this->withSession(['pending_email_verification_user_id' => $user->id])
            ->post(route('verification.send'))
            ->assertRedirect();

        $verificationUrl = null;
        Mail::assertSent(
            VerifyAccountMail::class,
            function (VerifyAccountMail $mail) use (&$verificationUrl): bool {
                $verificationUrl = $mail->verificationUrl;

                return true;
            },
        );
        $this->assertIsString($verificationUrl);

        $this->travel(2)->minutes();
        $this->travel(1)->seconds();
        $this->get($verificationUrl)
            ->assertOk()
            ->assertSee(__('messages.email_verification_invalid'))
            ->assertSee(__('messages.email_verification_resend'));

        $this->assertNull($user->fresh()->email_verified_at);

        $this->post(route('verification.send'))
            ->assertRedirect()
            ->assertSessionHas('status', __('messages.email_verification_resent'));
        Mail::assertSent(VerifyAccountMail::class, 2);
    }

    public function test_an_already_verified_email_redirects_to_login_without_authenticating(): void
    {
        $user = User::factory()->create([
            'email_verification_required' => true,
        ]);
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(2),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ],
        );

        $this->get($verificationUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', __('messages.account_email_already_verified'));

        $this->assertGuest();
    }

    public function test_a_signed_link_with_an_invalid_user_hash_offers_to_resend_verification(): void
    {
        $user = User::factory()->unverified()->create([
            'email_verification_required' => true,
        ]);
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(2),
            [
                'id' => $user->id,
                'hash' => str_repeat('a', 40),
            ],
        );

        $this->get($verificationUrl)
            ->assertOk()
            ->assertSee(__('messages.email_verification_invalid'))
            ->assertSee($user->email)
            ->assertSee(__('messages.email_verification_resend'));

        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertGuest();
    }
}
