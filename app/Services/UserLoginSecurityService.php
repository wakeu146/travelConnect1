<?php

namespace App\Services;

use App\Models\TrustedUserDevice;
use App\Models\User;
use App\Models\UserDevice;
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

    private const DEVICE_TOKEN_COOKIE = 'device_token';

    private const PENDING_LOGIN_CHALLENGE_SESSION_KEY = 'pending_user_login_challenge_id';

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

        $currentIp = $request->ip();
        $device->update([
            'user_agent' => $this->notifications->deviceName($request),
            'last_ip' => $currentIp,
            'last_used_at' => now(),
        ]);

        return $this->completeLogin($user, $request, $remember);
    }

    public function authenticateVerifiedSignup(
        User $user,
        Request $request,
        string $message,
    ): RedirectResponse {
        $deviceCookie = $this->trustCurrentDevice($user, $request);

        return $this->completeLogin($user, $request, false, $message, false)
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

    public function challengeApprovalState(string $token): ?bool
    {
        $challenge = UserLoginChallenge::query()
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $challenge) {
            return null;
        }

        return $challenge->approved_at !== null;
    }

    public function approveChallenge(string $token): bool
    {
        return DB::transaction(function () use ($token): bool {
            $challenge = UserLoginChallenge::query()
                ->where('token_hash', hash('sha256', $token))
                ->whereNull('consumed_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (! $challenge) {
                return false;
            }

            $user = User::withTrashed()->find($challenge->user_id);
            if (! $user || $user->trashed()) {
                $challenge->forceFill(['consumed_at' => now()])->save();

                return false;
            }

            if ($challenge->approved_at === null) {
                $challenge->forceFill(['approved_at' => now()])->save();
            }

            return true;
        });
    }

    public function pendingLoginApprovalState(Request $request): string
    {
        $challengeId = filter_var(
            $request->session()->get(self::PENDING_LOGIN_CHALLENGE_SESSION_KEY),
            FILTER_VALIDATE_INT,
        );

        if ($challengeId === false || $challengeId === null) {
            return 'none';
        }

        $challenge = UserLoginChallenge::query()
            ->whereKey($challengeId)
            ->where('session_hash', hash('sha256', $request->session()->getId()))
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $challenge) {
            $request->session()->forget(self::PENDING_LOGIN_CHALLENGE_SESSION_KEY);

            return 'expired';
        }

        return $challenge->approved_at === null ? 'pending' : 'approved';
    }

    public function invalidatePendingChallenges(User $user): void
    {
        $user->loginChallenges()
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);
    }

    public function revokeDevices(User $user): void
    {
        $user->trustedUserDevices()->delete();
        $user->userDevices()->delete();
        $this->invalidatePendingChallenges($user);
    }

    public function completeApprovedChallenge(Request $request): ?RedirectResponse
    {
        return DB::transaction(function () use ($request): ?RedirectResponse {
            $challengeId = filter_var(
                $request->session()->get(self::PENDING_LOGIN_CHALLENGE_SESSION_KEY),
                FILTER_VALIDATE_INT,
            );
            if ($challengeId === false || $challengeId === null) {
                return null;
            }

            $challenge = UserLoginChallenge::query()
                ->whereKey($challengeId)
                ->where('session_hash', hash('sha256', $request->session()->getId()))
                ->whereNotNull('approved_at')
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
                $request->session()->forget(self::PENDING_LOGIN_CHALLENGE_SESSION_KEY);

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

            return $this->completeLogin($user, $request, $remember)
                ->withCookie($this->trustedDeviceCookie($deviceToken));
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
        $request->session()->forget(self::PENDING_LOGIN_CHALLENGE_SESSION_KEY);
        $user->loginChallenges()
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $token = Str::random(64);
        $challenge = $user->loginChallenges()->create([
            'token_hash' => hash('sha256', $token),
            'ip_address' => $request->ip(),
            'user_agent' => $this->notifications->deviceName($request),
            'remember' => $remember,
            'session_hash' => hash('sha256', $request->session()->getId()),
            'expires_at' => now()->addMinute(),
        ]);

        if (! $this->notifications->sendLoginConfirmation($user, $token, $request)) {
            $challenge->delete();

            return redirect()->route('login')->withErrors([
                'email' => __('messages.security_confirmation_email_failed'),
            ]);
        }

        $request->session()->put(self::PENDING_LOGIN_CHALLENGE_SESSION_KEY, $challenge->id);

        return redirect()->route('login')->with('status', __('messages.security_device_confirmation_sent'));
    }

    private function completeLogin(
        User $user,
        Request $request,
        bool $remember,
        string $message = 'Login successful',
        bool $sendNewDeviceAlert = true,
    ): RedirectResponse {
        if ($user->isTraveler()) {
            $hasSavedCoordinates = $user->latitude !== null && $user->longitude !== null;
            $user->forceFill([
                'location_prompt_pending' => ! $hasSavedCoordinates,
            ])->save();
        }

        $failedAttemptKey = $this->failedAttemptKey($user, $request);
        $failedAttempts = (int) Cache::get($failedAttemptKey, 0);
        Cache::forget($failedAttemptKey);

        if ($failedAttempts >= 3) {
            $this->notifications->send($user, 'failed_attempts_followed_by_success', [
                'ip_address' => $request->ip(),
                'device' => $this->notifications->deviceName($request),
            ]);
        }

        $deviceCookie = $this->trackSuccessfulLogin($user, $request, $sendNewDeviceAlert);
        $request->session()->forget(self::PENDING_LOGIN_CHALLENGE_SESSION_KEY);
        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->route('auth.success')
            ->with([
                'message' => $message,
                'success_redirect' => $user->isAgencyOwner()
                    ? route('agency.dashboard')
                    : route('dashboard'),
            ])
            ->withCookie($deviceCookie);
    }

    private function trackSuccessfulLogin(
        User $user,
        Request $request,
        bool $sendNewDeviceAlert,
    ): Cookie {
        $shouldSendNewDeviceAlert = $sendNewDeviceAlert && $user->device_alerts_enabled_at !== null;
        if ($user->device_alerts_enabled_at === null) {
            $user->forceFill(['device_alerts_enabled_at' => now()])->save();
        }

        $token = $request->cookie(self::DEVICE_TOKEN_COOKIE);
        $device = is_string($token) && $token !== ''
            ? $user->userDevices()->where('token_hash', hash('sha256', $token))->first()
            : null;

        if ($device instanceof UserDevice) {
            $device->update([
                'user_agent' => $request->userAgent(),
                'last_ip' => $request->ip(),
                'last_used_at' => now(),
            ]);

            return $this->deviceTokenCookie($token);
        }

        $token = Str::random(64);
        $ipAddress = $request->ip();
        $deviceDescription = $this->notifications->deviceDescription($request);

        $user->userDevices()->create([
            'token_hash' => hash('sha256', $token),
            'user_agent' => $request->userAgent(),
            'first_ip' => $ipAddress,
            'last_ip' => $ipAddress,
            'last_used_at' => now(),
        ]);

        if ($shouldSendNewDeviceAlert) {
            DB::afterCommit(function () use ($user, $ipAddress, $deviceDescription): void {
                $this->notifications->send($user, 'new_device_login', [
                    'ip_address' => $ipAddress,
                    'device' => $deviceDescription,
                    'action_url' => route('password.request'),
                ]);
            });
        }

        return $this->deviceTokenCookie($token);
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

    private function deviceTokenCookie(string $token): Cookie
    {
        return cookie(
            self::DEVICE_TOKEN_COOKIE,
            $token,
            365 * 24 * 60,
            '/',
            null,
            app()->isProduction(),
            true,
            false,
            'lax',
        );
    }
}
