<?php

namespace App\Services;

use App\Models\TrustedUserDevice;
use App\Models\User;
use App\Models\UserLoginChallenge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

class UserLoginSecurityService
{
    private const TRUSTED_DEVICE_COOKIE = 'travelconnect_trusted_device';

    private const FAILED_LOGIN_LIMIT = 5;

    public function __construct(
        private readonly UserSecurityNotificationService $notifications,
    ) {}

    public function authenticateOrChallenge(
        User $user,
        Request $request,
        bool $remember,
    ): RedirectResponse {
        $device = $this->findTrustedDevice($user, $request);

        if (! $device) {
            return $this->issueChallenge($user, $request, $remember);
        }

        $previousIp = $device->last_ip;
        $currentIp = $request->ip();
        $device->update([
            'user_agent' => $this->notifications->deviceName($request),
            'last_ip' => $currentIp,
            'last_used_at' => now(),
        ]);

        if ($previousIp !== null && $currentIp !== null && $previousIp !== $currentIp) {
            $this->notifications->send($user, 'new_location_sign_in', [
                'ip_address' => $currentIp,
                'device' => $this->notifications->deviceName($request),
            ]);
        }

        return $this->completeLogin($user, $request, $remember);
    }

    public function authenticateVerifiedSignup(
        User $user,
        Request $request,
        string $message,
    ): RedirectResponse {
        $deviceCookie = $this->trustCurrentDevice($user, $request);

        return $this->completeLogin($user, $request, false, $message)
            ->withCookie($deviceCookie);
    }

    public function recordFailedPasswordAttempt(User $user, Request $request): void
    {
        $key = $this->failedAttemptKey($user, $request);
        Cache::add($key, 0, now()->addMinutes(15));
        $attempts = Cache::increment($key);

        if ($attempts < self::FAILED_LOGIN_LIMIT) {
            return;
        }

        $alertKey = 'user-login-lockout-alert:'.$user->id.':'.hash('sha256', (string) $request->ip());

        if (! Cache::add($alertKey, true, now()->addMinutes(15))) {
            return;
        }

        $this->notifications->send($user, 'account_login_rate_limited', [
            'ip_address' => $request->ip(),
            'device' => $this->notifications->deviceName($request),
        ]);
    }

    public function hasPendingChallenge(string $token): bool
    {
        return UserLoginChallenge::query()
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->exists();
    }

    public function invalidatePendingChallenges(User $user): void
    {
        $user->loginChallenges()
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);
    }

    public function confirmChallenge(Request $request, string $token): ?RedirectResponse
    {
        return DB::transaction(function () use ($request, $token): ?RedirectResponse {
            $challenge = UserLoginChallenge::query()
                ->where('token_hash', hash('sha256', $token))
                ->whereNull('consumed_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (! $challenge) {
                return null;
            }

            $user = User::withTrashed()->find($challenge->user_id);
            if (! $user || $user->trashed()) {
                $challenge->forceFill(['consumed_at' => now()])->save();

                return null;
            }

            $remember = $challenge->remember;
            $challenge->forceFill(['consumed_at' => now()])->save();
            $deviceToken = Str::random(64);
            $deviceName = $this->notifications->deviceName($request);

            $user->trustedUserDevices()->create([
                'token_hash' => hash('sha256', $deviceToken),
                'user_agent' => $deviceName,
                'first_ip' => $request->ip(),
                'last_ip' => $request->ip(),
                'last_used_at' => now(),
            ]);

            $response = $this->completeLogin($user, $request, $remember)
                ->withCookie($this->trustedDeviceCookie($deviceToken));

            DB::afterCommit(function () use ($user, $request, $deviceName): void {
                $this->notifications->send($user, 'new_device_sign_in', [
                    'ip_address' => $request->ip(),
                    'device' => $deviceName,
                ]);
            });

            return $response;
        });
    }

    public function trustCurrentDevice(User $user, Request $request): Cookie
    {
        $token = Str::random(64);
        $user->trustedUserDevices()->create([
            'token_hash' => hash('sha256', $token),
            'user_agent' => $this->notifications->deviceName($request),
            'first_ip' => $request->ip(),
            'last_ip' => $request->ip(),
            'last_used_at' => now(),
        ]);

        return $this->trustedDeviceCookie($token);
    }

    private function findTrustedDevice(User $user, Request $request): ?TrustedUserDevice
    {
        $token = $request->cookie(self::TRUSTED_DEVICE_COOKIE);

        if (! is_string($token) || $token === '') {
            return null;
        }

        return $user->trustedUserDevices()
            ->where('token_hash', hash('sha256', $token))
            ->first();
    }

    private function issueChallenge(User $user, Request $request, bool $remember): RedirectResponse
    {
        $user->loginChallenges()
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $token = Str::random(64);
        $user->loginChallenges()->create([
            'token_hash' => hash('sha256', $token),
            'ip_address' => $request->ip(),
            'user_agent' => $this->notifications->deviceName($request),
            'remember' => $remember,
            'expires_at' => now()->addMinute(),
        ]);

        if (! $this->notifications->sendLoginConfirmation($user, $token, $request)) {
            $user->loginChallenges()->where('token_hash', hash('sha256', $token))->delete();

            return redirect()->route('login')->withErrors([
                'email' => __('messages.security_confirmation_email_failed'),
            ]);
        }

        return redirect()->route('login')->with('status', __('messages.security_device_confirmation_sent'));
    }

    private function completeLogin(
        User $user,
        Request $request,
        bool $remember,
        string $message = 'Login successful',
    ): RedirectResponse {
        $failedAttemptKey = $this->failedAttemptKey($user, $request);
        $failedAttempts = (int) Cache::get($failedAttemptKey, 0);
        Cache::forget($failedAttemptKey);

        if ($failedAttempts >= 3) {
            $this->notifications->send($user, 'failed_attempts_followed_by_success', [
                'ip_address' => $request->ip(),
                'device' => $this->notifications->deviceName($request),
            ]);
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->route('auth.success')->with([
            'message' => $message,
            'success_redirect' => $user->isAgencyOwner()
                ? route('agency.dashboard')
                : route('dashboard'),
        ]);
    }

    private function failedAttemptKey(User $user, Request $request): string
    {
        return 'user-failed-login:'.$user->id.':'.hash('sha256', (string) $request->ip());
    }

    private function trustedDeviceCookie(string $token): Cookie
    {
        return cookie(
            self::TRUSTED_DEVICE_COOKIE,
            $token,
            90 * 24 * 60,
            '/',
            null,
            app()->isProduction(),
            true,
            false,
            'lax',
        );
    }
}
