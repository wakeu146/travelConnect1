<?php

namespace Tests\Feature;

use App\Mail\UserLoginConfirmationMail;
use App\Mail\UserSecurityAlertMail;
use App\Models\User;
use App\Models\UserLoginChallenge;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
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

    public function test_trusted_device_remains_recognized_after_its_ip_address_changes(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $token = Str::random(64);
        $user->trustedUserDevices()->create([
            'token_hash' => hash('sha256', $token),
            'user_agent' => 'Feature test browser',
            'first_ip' => '203.0.113.10',
            'last_ip' => '203.0.113.10',
        ]);
        $deviceToken = Str::random(64);
        $user->userDevices()->create([
            'token_hash' => hash('sha256', $deviceToken),
            'user_agent' => 'Old browser',
            'first_ip' => '203.0.113.10',
            'last_ip' => '203.0.113.10',
        ]);

        $response = $this->withCookie('travelconnect_trusted_device', $token)
            ->withCookie('device_token', $deviceToken)
            ->withServerVariables([
                'REMOTE_ADDR' => '203.0.113.25',
                'HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
            ])
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ]);

        $response->assertRedirect(route('auth.success'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('user_login_challenges', 0);
        $this->assertDatabaseHas('trusted_user_devices', [
            'user_id' => $user->id,
            'last_ip' => '203.0.113.25',
        ]);
        $this->assertDatabaseHas('user_devices', [
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $deviceToken),
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
            'last_ip' => '203.0.113.25',
        ]);
        Mail::assertNothingSent();
    }

    public function test_a_new_device_sends_one_alert_and_sets_a_year_long_device_cookie(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $trustedToken = Str::random(64);
        $user->trustedUserDevices()->create([
            'token_hash' => hash('sha256', $trustedToken),
            'user_agent' => 'Trusted browser',
        ]);
        $user->forceFill(['device_alerts_enabled_at' => now()])->save();

        Str::createRandomStringsUsing(fn (int $length): string => str_repeat('N', $length));
        $this->app->instance('env', 'production');
        $this->withoutMiddleware(PreventRequestForgery::class);

        try {
            $response = $this->withCookie('travelconnect_trusted_device', $trustedToken)
                ->withServerVariables([
                    'REMOTE_ADDR' => '203.0.113.40',
                    'HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                ])
                ->post(route('login.store'), [
                    'email' => $user->email,
                    'password' => 'password',
                ]);
        } finally {
            Str::createRandomStringsNormally();
        }

        $response->assertRedirect(route('auth.success'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('user_devices', [
            'user_id' => $user->id,
            'token_hash' => hash('sha256', str_repeat('N', 64)),
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
            'first_ip' => '203.0.113.40',
            'last_ip' => '203.0.113.40',
        ]);
        $this->assertDatabaseMissing('user_devices', [
            'token_hash' => str_repeat('N', 64),
        ]);

        $deviceCookie = collect($response->baseResponse->headers->getCookies())
            ->first(fn ($cookie): bool => $cookie->getName() === 'device_token');
        $this->assertNotNull($deviceCookie);
        $this->assertTrue($deviceCookie->isHttpOnly());
        $this->assertTrue($deviceCookie->isSecure());
        $this->assertSame('lax', $deviceCookie->getSameSite());
        $this->assertSame(365 * 24 * 60 * 60, $deviceCookie->getMaxAge());

        Mail::assertSent(UserSecurityAlertMail::class, function (UserSecurityAlertMail $mail): bool {
            $mail->assertSeeInHtml('Chrome on Windows 10')
                ->assertSeeInHtml('203.0.113.40')
                ->assertSeeInHtml($mail->time)
                ->assertSeeInHtml(route('password.request'))
                ->assertSeeInHtml(__('messages.security_alert_unrecognized_action'));

            return $mail->mailSubject === __('messages.new_device_login_subject')
                && $mail->device === 'Chrome on Windows 10'
                && $mail->ipAddress === '203.0.113.40'
                && $mail->actionUrl === route('password.request');
        }, 1);
    }

    public function test_sign_in_approval_on_another_device_only_authenticates_the_requesting_session(): void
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
        $targetSessionId = $this->app['session']->getId();
        $approverSessionId = Str::random(40);

        $this->withCookie(config('session.cookie'), $targetSessionId)
            ->get(route('login'))
            ->assertSee('id="login-approval-status"', false)
            ->assertSee(route('user-login.approval-status'), false);

        $this->withCookie(config('session.cookie'), $approverSessionId)
            ->get(route('user-login.confirm', ['token' => $confirmationToken]))
            ->assertOk()
            ->assertViewIs('auth.confirm-login');
        $this->assertGuest();

        $this->withCookie(config('session.cookie'), $approverSessionId)
            ->post(route('user-login.confirm.store', ['token' => $confirmationToken]))
            ->assertOk()
            ->assertSee(__('messages.login_confirmation_approved'));
        $this->assertGuest();

        $this->withCookie(config('session.cookie'), $approverSessionId)
            ->get(route('user-login.approval-status'))
            ->assertJsonPath('state', 'expired');

        $this->withCookie(config('session.cookie'), $targetSessionId)
            ->get(route('user-login.approval-status'))
            ->assertJsonPath('state', 'approved');

        $this->withCookie(config('session.cookie'), $targetSessionId)
            ->post(route('user-login.approval-complete'))
            ->assertRedirect(route('auth.success'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('trusted_user_devices', ['user_id' => $user->id]);
        $this->assertDatabaseHas('user_devices', ['user_id' => $user->id]);
        $challenge = UserLoginChallenge::query()->where('user_id', $user->id)->sole();
        $this->assertNotNull($challenge->fresh()->consumed_at);
        Mail::assertNotSent(UserSecurityAlertMail::class);
    }

    public function test_approval_is_not_blocked_by_an_unrelated_authenticated_post_rate_limit(): void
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

        $this->actingAs($user);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('account.issues.store'))
                ->assertSessionHasErrors('type');
        }

        $this->post(route('user-login.confirm.store', ['token' => $confirmationToken]))
            ->assertOk()
            ->assertSee(__('messages.login_confirmation_approved'));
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
