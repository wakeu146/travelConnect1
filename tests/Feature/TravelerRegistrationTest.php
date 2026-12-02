<?php

namespace Tests\Feature;

use App\Mail\VerifyAccountMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class TravelerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_traveler_registration_requires_email_verification(): void
    {
        Mail::fake();

        $response = $this->post(route('register.traveler.store'), [
            'name' => 'Nadia Stone',
            'email' => 'nadia@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'nadia@example.com')->firstOrFail();
        $this->assertGuest();
        $this->assertTrue($user->requiresEmailVerification());
        Mail::assertSent(VerifyAccountMail::class, fn (VerifyAccountMail $mail): bool => $mail->hasTo('nadia@example.com'));
    }

    public function test_verification_link_requires_a_post_confirmation(): void
    {
        Mail::fake();
        $this->post(route('register.traveler.store'), [
            'name' => 'Nadia Stone',
            'email' => 'Nadia.Example@Example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => '1',
        ]);
        $user = User::query()->where('email', 'nadia.example@example.com')->firstOrFail();
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addHour(),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ],
        );

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('verification.notice'));
        $this->assertGuest();

        $this->get($verificationUrl)->assertOk()->assertViewIs('auth.confirm-email');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        $this->post($verificationUrl)->assertRedirect(route('login'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertFalse($user->fresh()->requiresEmailVerification());
        $this->assertGuest();
    }

    public function test_login_accepts_case_variations_on_a_trusted_device(): void
    {
        $user = User::factory()->create([
            'email' => 'Legacy.User@example.com',
        ]);
        $deviceToken = Str::random(64);
        $user->trustedUserDevices()->create([
            'token_hash' => hash('sha256', $deviceToken),
            'user_agent' => 'Feature test browser',
        ]);

        $this->withCookie('travelconnect_trusted_device', $deviceToken)
            ->post(route('login.store'), [
                'email' => 'legacy.user@example.com',
                'password' => 'password',
            ])->assertRedirect(route('auth.success'));

        $this->assertAuthenticatedAs($user);
    }
}
