<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\VerifyAccountMail;
use App\Models\Agency;
use App\Models\User;
use App\Notifications\AdminAgencyRegistered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AgencyRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_agency_registration_creates_an_agency_profile_for_the_owner(): void
    {
        Mail::fake();
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        $response = $this->post(route('register.agency.store'), [
            'agency_name' => 'North Star Travel',
            'name' => 'Alex Morgan',
            'email' => 'Alex@Example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'address' => 'Douala, Cameroon',
            'latitude' => '4.0511',
            'longitude' => '9.7679',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'alex@example.com')->firstOrFail();

        $this->assertTrue($user->isAgencyOwner());
        $this->assertGuest();
        $this->assertTrue($user->requiresEmailVerification());
        $this->assertSame('alex@example.com', $user->email);
        $this->assertDatabaseHas('agencies', [
            'user_id' => $user->id,
            'company_name' => 'North Star Travel',
            'email' => 'alex@example.com',
            'address' => 'Douala, Cameroon',
            'verification_status' => 'pending',
        ]);
        $this->assertSame(4.0511, $user->agency->latitude);
        $this->assertSame(9.7679, $user->agency->longitude);
        $this->assertInstanceOf(Agency::class, $user->fresh()->agency);
        Mail::assertSent(VerifyAccountMail::class, fn (VerifyAccountMail $mail): bool => $mail->hasTo('alex@example.com'));

        $notification = $admin->notifications()
            ->where('type', AdminAgencyRegistered::class)
            ->firstOrFail();
        $this->assertSame([
            'agency_id' => $user->agency->id,
            'agency_name' => 'North Star Travel',
        ], $notification->data);
    }
}
