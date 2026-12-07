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

    public function test_registration_form_does_not_request_location_before_consent(): void
    {
        $this->get(route('register.traveler'))
            ->assertOk()
            ->assertDontSee('name="location"', false)
            ->assertDontSee('name="latitude"', false);
    }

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

    public function test_traveler_registration_ignores_location_until_the_user_grants_consent(): void
    {
        Mail::fake();

        $this->post(route('register.traveler.store'), [
            'name' => 'Nadia Stone',
            'email' => 'nadia@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'location' => 'Douala, Cameroon',
            'latitude' => '4.0511',
            'longitude' => '9.7679',
            'terms' => '1',
        ])->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'nadia@example.com')->firstOrFail();
        $this->assertNull($user->location);
        $this->assertNull($user->latitude);
        $this->assertNull($user->longitude);
        $this->assertTrue($user->location_prompt_pending);
        $this->assertArrayNotHasKey('latitude', $user->toArray());
        $this->assertArrayNotHasKey('location', $user->toArray());
    }

    public function test_login_triggers_the_browser_location_request_for_a_traveler_without_saved_coordinates(): void
    {
        $user = User::factory()->create();
        $trustedToken = Str::random(64);
        $user->trustedUserDevices()->create([
            'token_hash' => hash('sha256', $trustedToken),
            'user_agent' => 'Feature test browser',
        ]);

        $this->withCookie('travelconnect_trusted_device', $trustedToken)
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect(route('auth.success'));

        $this->assertTrue($user->fresh()->location_prompt_pending);
        $this->get(route('dashboard'))
            ->assertSee('data-location-consent-request', false)
            ->assertDontSee('data-location-consent-dialog', false)
            ->assertSee(route('account.location.store'), false);
    }

    public function test_login_does_not_prompt_a_traveler_with_saved_coordinates(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['latitude' => 4.0511, 'longitude' => 9.7679])->save();
        $trustedToken = Str::random(64);
        $user->trustedUserDevices()->create([
            'token_hash' => hash('sha256', $trustedToken),
            'user_agent' => 'Feature test browser',
        ]);

        $this->withCookie('travelconnect_trusted_device', $trustedToken)
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect(route('auth.success'));

        $this->assertFalse($user->fresh()->location_prompt_pending);
        $this->get(route('dashboard'))
            ->assertDontSee('data-location-consent-request', false);
    }

    public function test_traveler_registration_does_not_save_unconsented_coordinates(): void
    {
        Mail::fake();

        $this->from(route('register.traveler'))
            ->post(route('register.traveler.store'), [
                'name' => 'Nadia Stone',
                'email' => 'nadia@example.com',
                'password' => 'secret-password',
                'password_confirmation' => 'secret-password',
                'latitude' => '91',
                'longitude' => '9.7679',
                'terms' => '1',
            ])
            ->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'nadia@example.com')->firstOrFail();
        $this->assertNull($user->latitude);
        $this->assertNull($user->longitude);
        $this->assertTrue($user->location_prompt_pending);
    }

    public function test_verification_link_marks_email_verified_without_authenticating(): void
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

        $this->withSession([])->get($verificationUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', __('messages.email_verified_login_prompt'));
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
