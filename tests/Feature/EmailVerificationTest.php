<?php

namespace Tests\Feature;

use App\Mail\VerifyAccountMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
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
            fn (VerifyAccountMail $mail): bool => $mail->hasTo($user->email)
                && $mail->locale === 'fr'
                && str_contains($mail->verificationUrl, 'lang=fr'),
        );
    }

    public function test_verification_link_is_valid_before_its_two_minute_expiry(): void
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

        $this->travel(1)->minute();
        $this->post($verificationUrl)->assertRedirect(route('login'));
        $this->assertNotNull($user->fresh()->email_verified_at);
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
        $this->get($verificationUrl)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }
}
