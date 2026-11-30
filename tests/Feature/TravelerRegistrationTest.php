<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TravelerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_traveler_registration_redirects_to_the_traveler_dashboard(): void
    {
        $response = $this->post(route('register.traveler.store'), [
            'name' => 'Nadia Stone',
            'email' => 'nadia@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('auth.success'))
            ->assertSessionHas('success_redirect', route('dashboard'));

        $this->assertAuthenticatedAs(User::query()->where('email', 'nadia@example.com')->firstOrFail());
    }

    public function test_mixed_case_registration_email_is_normalized_and_can_log_in(): void
    {
        $registrationResponse = $this->post(route('register.traveler.store'), [
            'name' => 'Nadia Stone',
            'email' => 'Nadia.Example@Example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => '1',
        ]);
        $user = User::query()->where('email', 'nadia.example@example.com')->firstOrFail();

        $registrationResponse->assertRedirect(route('auth.success'))
            ->assertSessionHas('success_redirect', route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->post(route('login.store'), [
            'email' => 'NADIA.EXAMPLE@EXAMPLE.COM',
            'password' => 'secret-password',
        ])->assertRedirect(route('auth.success'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_accepts_case_variations_for_an_existing_account(): void
    {
        $user = User::factory()->create([
            'email' => 'Legacy.User@example.com',
        ]);

        $this->post(route('login.store'), [
            'email' => 'legacy.user@example.com',
            'password' => 'password',
        ])->assertRedirect(route('auth.success'));

        $this->assertAuthenticatedAs($user);
    }
}
