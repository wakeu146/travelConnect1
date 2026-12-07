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

    public function test_registration_form_explains_location_sharing_and_allows_a_city_entry(): void
    {
        $this->get(route('register.traveler'))
            ->assertOk()
            ->assertSee('name="location"', false)
            ->assertSee('name="latitude"', false)
            ->assertSee(__('messages.location_sharing_explanation'))
            ->assertSee(__('messages.use_current_location'));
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

    public function test_traveler_registration_stores_the_entered_location_and_opted_in_coordinates(): void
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
        $this->assertSame('Douala, Cameroon', $user->location);
        $this->assertSame(4.0511, $user->latitude);
        $this->assertSame(9.7679, $user->longitude);
        $this->assertArrayNotHasKey('latitude', $user->toArray());
        $this->assertArrayNotHasKey('location', $user->toArray());
    }

    public function test_traveler_registration_rejects_coordinates_outside_geographic_bounds(): void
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
            ->assertRedirect(route('register.traveler'))
            ->assertSessionHasErrors('latitude');

        $this->assertDatabaseMissing('users', ['email' => 'nadia@example.com']);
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
