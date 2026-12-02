<?php

namespace Tests\Feature;

use App\Mail\UserLoginConfirmationMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserLoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_unrecognized_device_requires_email_confirmation_before_authentication(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', __('messages.security_device_confirmation_sent'));

        $this->assertGuest();
        $this->assertDatabaseCount('user_login_challenges', 1);
        Mail::assertSent(UserLoginConfirmationMail::class, 1);
    }

    public function test_confirming_sign_in_authenticates_and_trusts_the_device(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('login'));

        $confirmationToken = null;
        Mail::assertSent(
            UserLoginConfirmationMail::class,
            function (UserLoginConfirmationMail $mail) use ($user, &$confirmationToken): bool {
                $confirmationToken = basename((string) parse_url($mail->confirmationUrl, PHP_URL_PATH));

                return $mail->hasTo($user->email);
            },
        );
        $this->assertIsString($confirmationToken);

        $this->get(route('user-login.confirm', ['token' => $confirmationToken]))
            ->assertOk()
            ->assertViewIs('auth.confirm-login');
        $this->assertGuest();

        $this->post(route('user-login.confirm.store', ['token' => $confirmationToken]))
            ->assertRedirect(route('auth.success'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('trusted_user_devices', ['user_id' => $user->id]);
    }

    public function test_sign_in_confirmation_expires_after_one_minute(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('login'));

        $confirmationToken = null;
        Mail::assertSent(
            UserLoginConfirmationMail::class,
            function (UserLoginConfirmationMail $mail) use (&$confirmationToken): bool {
                $confirmationToken = basename((string) parse_url($mail->confirmationUrl, PHP_URL_PATH));

                return true;
            },
        );
        $this->assertIsString($confirmationToken);

        $this->travel(61)->seconds();

        $this->post(route('user-login.confirm.store', ['token' => $confirmationToken]))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_confirmation_cannot_sign_in_a_deactivated_account(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $confirmationToken = null;
        Mail::assertSent(
            UserLoginConfirmationMail::class,
            function (UserLoginConfirmationMail $mail) use ($user, &$confirmationToken): bool {
                $confirmationToken = basename((string) parse_url($mail->confirmationUrl, PHP_URL_PATH));

                return $mail->hasTo($user->email);
            },
        );
        $user->delete();

        $this->post(route('user-login.confirm.store', ['token' => $confirmationToken]))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
