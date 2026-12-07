<?php

namespace App\Http\Controllers;

use App\Enums\TravelerProfileCategory;
use App\Enums\UserRole;
use App\Mail\AdminPasswordResetNoticeMail;
use App\Models\User;
use App\Notifications\PasswordResetCode;
use App\Services\AdminAuthenticationService;
use App\Services\AdminLoginSecurityService;
use App\Services\AdminOperationalNotificationService;
use App\Services\UserLoginSecurityService;
use App\Services\UserSecurityNotificationService;
use App\Support\PhoneCountries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AuthController extends Controller
{
    public function updateProfilePhoto(Request $request): RedirectResponse
    {
        $request->validate(
            ['profile_photo' => ['required', 'image', 'max:5120']],
            ['profile_photo.max' => __('messages.image_upload_too_large', ['size' => 5])],
        );
        $user = $request->user();
        $disk = config('filesystems.default') === 's3' ? 's3' : 'public';

        if ($user->profile_photo_path) {
            try {
                Storage::disk($disk)->delete($user->profile_photo_path);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $user->update([
            'profile_photo_path' => $request->file('profile_photo')->store('profile-photos', $disk),
        ]);

        return back()->with('status', 'Profile photo updated.');
    }

    public function updatePassword(
        Request $request,
        UserSecurityNotificationService $securityNotifications,
        UserLoginSecurityService $loginSecurity,
    ): RedirectResponse {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        $user->update(['password' => $data['password']]);
        $loginSecurity->revokeDevices($user);
        $securityNotifications->send($user, 'password_changed', [
            'ip_address' => $request->ip(),
            'device' => $request->userAgent() ?? '',
        ]);

        return back()->with('password_status', __('messages.password_updated_successfully'));
    }

    public function updateProfile(
        Request $request,
        UserSecurityNotificationService $securityNotifications,
        UserLoginSecurityService $loginSecurity,
    ): RedirectResponse {
        $this->normalizeEmailInput($request);
        $user = $request->user();
        $profileRules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email,'.$user->id],
        ];
        $hasCountryPhoneFields = $request->hasAny(['phone_country', 'phone_number']);

        if ($hasCountryPhoneFields) {
            $profileRules['phone_country'] = [
                'required',
                'string',
                Rule::in(array_keys(PhoneCountries::all())),
            ];
            $profileRules['phone_number'] = [
                'nullable',
                'string',
                'max:30',
                'regex:/^[0-9\s().-]+$/',
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }

                    $countryCode = $request->string('phone_country')->toString();
                    $country = PhoneCountries::find($countryCode);
                    if ($country === null || PhoneCountries::isValidNationalNumber($countryCode, $value)) {
                        return;
                    }

                    $fail(__('messages.phone_country_invalid', [
                        'country' => app()->getLocale() === 'fr' ? $country['name_fr'] : $country['name'],
                    ]));
                },
            ];
        } else {
            $profileRules['phone'] = ['nullable', 'string', 'max:30'];
        }

        if ($user->isTraveler()) {
            $profileRules['profile_category'] = [
                'nullable',
                Rule::in(array_map(
                    fn (TravelerProfileCategory $category): string => $category->value,
                    TravelerProfileCategory::cases(),
                )),
            ];
        }

        $data = $request->validate($profileRules);
        $data['email'] = Str::lower(trim($data['email']));
        $phone = $hasCountryPhoneFields
            ? PhoneCountries::format($data['phone_country'], $data['phone_number'] ?? '')
            : ($data['phone'] ?? null);

        $previousEmail = $user->email;
        $emailChanged = $previousEmail !== $data['email'];
        $phoneChanged = $user->phone !== $phone;
        $securityContext = [
            'ip_address' => $request->ip(),
            'device' => $securityNotifications->deviceName($request),
        ];
        $user->forceFill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $phone,
            ...($user->isTraveler() ? ['profile_category' => $data['profile_category'] ?? null] : []),
            ...($emailChanged ? [
                'email_verified_at' => null,
                'email_verification_required' => true,
            ] : []),
        ])->save();

        if ($emailChanged) {
            $loginSecurity->invalidatePendingChallenges($user);
            $securityNotifications->sendToAddress(
                $previousEmail,
                $user->name,
                'email_changed_old',
                ['new_email' => $user->email, ...$securityContext],
                $user->id,
                $user->preferredLocale(),
            );
            $securityNotifications->send($user, 'email_changed_new', [
                'old_email' => $previousEmail,
                ...$securityContext,
            ]);

            if ($phoneChanged) {
                $securityNotifications->sendToAddress(
                    $previousEmail,
                    $user->name,
                    'phone_changed',
                    $securityContext,
                    userId: $user->id,
                    locale: $user->preferredLocale(),
                );
            }

            $request->session()->put('pending_email_verification_user_id', $user->id);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('pending_email_verification_user_id', $user->id);

            $sent = $securityNotifications->sendVerificationLink($user);

            return redirect()->route('verification.notice')->with('status', $sent
                ? __('messages.email_verification_sent_after_change')
                : __('messages.email_verification_send_failed'));
        }

        if ($phoneChanged) {
            $securityNotifications->send($user, 'phone_changed', $securityContext);
        }

        return back()->with('status', __('messages.profile_updated'));
    }

    public function registerTraveler(
        Request $request,
        UserSecurityNotificationService $securityNotifications,
    ): RedirectResponse {
        $this->normalizeEmailInput($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'location' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'terms' => ['accepted'],
        ], [
            'email.unique' => 'An account with this email already exists. Please use another email or log in.',
            'password.min' => 'Your password must be at least 6 characters.',
            'password.confirmed' => 'Your passwords do not match.',
            'terms.accepted' => 'You must accept the terms to create an account.',
        ]);

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        $user->forceFill([
            'role' => UserRole::TRAVELER,
            'email_verification_required' => true,
            'location' => $data['location'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
        ])->save();
        $request->session()->put('pending_email_verification_user_id', $user->id);
        $sent = $securityNotifications->sendVerificationLink($user);

        return redirect()->route('verification.notice')->with('status', $sent
            ? __('messages.email_verification_sent')
            : __('messages.email_verification_send_failed'));
    }

    public function registerAgency(
        Request $request,
        AdminOperationalNotificationService $adminNotifications,
        UserSecurityNotificationService $securityNotifications,
    ): RedirectResponse {
        $this->normalizeEmailInput($request);

        $data = $request->validate([
            'agency_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'terms' => ['accepted'],
        ], [
            'email.unique' => 'An account with this email already exists. Please use another email or log in.',
            'password.min' => 'Your password must be at least 6 characters.',
            'password.confirmed' => 'Your passwords do not match.',
            'terms.accepted' => 'You must accept the terms to create an account.',
        ]);

        $user = DB::transaction(function () use ($data, $adminNotifications): User {
            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            $user->forceFill([
                'role' => UserRole::AGENCY_OWNER,
                'email_verification_required' => true,
            ])->save();

            $agency = $user->agency()->create([
                'company_name' => $data['agency_name'],
                'description' => '',
                'license_number' => '',
                'email' => $data['email'],
                'address' => $data['address'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
            ]);

            DB::afterCommit(fn () => $adminNotifications->agencyRegistered($agency));

            return $user;
        });

        $request->session()->put('pending_email_verification_user_id', $user->id);
        $sent = $securityNotifications->sendVerificationLink($user);

        return redirect()->route('verification.notice')->with('status', $sent
            ? __('messages.email_verification_sent')
            : __('messages.email_verification_send_failed'));
    }

    public function storeLocation(Request $request): RedirectResponse
    {
        $request->validate([
            'skip_location' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();

        if ($request->boolean('skip_location')) {
            $user->forceFill(['location_prompt_pending' => false])->save();

            return redirect()->route('dashboard');
        }

        $data = $request->validate([
            'location' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ]);

        $user->forceFill([
            'location' => $data['location'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'location_prompt_pending' => false,
        ])->save();

        return redirect()->route('dashboard')->with('status', __('messages.location_saved'));
    }

    public function login(
        Request $request,
        AdminAuthenticationService $adminAuthentication,
        AdminLoginSecurityService $adminSecurity,
        UserLoginSecurityService $userLoginSecurity,
    ): RedirectResponse {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $credentials['email'] = Str::lower(trim($credentials['email']));
        $user = User::query()->where('email', $credentials['email'])->first()
            ?? User::query()->whereRaw('LOWER(email) = ?', [$credentials['email']])->first();

        if ($user?->isAdmin() && $adminSecurity->isPasswordLockedOut($user)) {
            $adminSecurity->recordPasswordLockoutAttempt($user, $credentials['email'], $request);

            return back()->withErrors(['email' => __('messages.credentials_invalid')])->onlyInput('email');
        }

        $authenticationCredentials = $credentials;
        if ($user) {
            $authenticationCredentials['email'] = $user->email;
        }

        if (! Auth::validate($authenticationCredentials)) {
            $adminSecurity->recordFailedPasswordAttempt($user, $credentials['email'], $request);
            if ($user && ! $user->isAdmin()) {
                $userLoginSecurity->recordFailedPasswordAttempt($user, $request);
            }

            return back()->withErrors(['email' => __('messages.credentials_invalid')])->onlyInput('email');
        }

        if (! $user) {
            return back()->withErrors(['email' => __('messages.credentials_invalid')])->onlyInput('email');
        }

        if ($user->requiresEmailVerification()) {
            $request->session()->put('pending_email_verification_user_id', $user->id);

            return redirect()->route('verification.notice')
                ->with('status', __('messages.email_verification_required_to_sign_in'));
        }

        if ($user->isAdmin()) {
            try {
                $adminAuthentication->begin($user, $request);
            } catch (TransportExceptionInterface $exception) {
                Log::warning('Admin login code email could not be delivered.', [
                    'admin_id' => $user->id,
                    'exception' => $exception,
                ]);

                return back()->withErrors(['email' => __('messages.admin_login_code_delivery_failed')])->onlyInput('email');
            }

            return redirect()->route('admin.login.verify', ['lang' => app()->getLocale()])
                ->with('status', $adminAuthentication->adminUsesAuthenticator($user)
                    ? __('messages.admin_totp_login_required')
                    : __('messages.admin_login_code_sent'));
        }

        return $userLoginSecurity->authenticateOrChallenge(
            $user,
            $request,
            $request->boolean('remember'),
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->user()?->forceFill([
            'is_online' => false,
            'last_active_at' => now(),
        ])->saveQuietly();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function sendResetLink(
        Request $request,
        UserSecurityNotificationService $securityNotifications,
    ): RedirectResponse {
        $email = Str::lower($request->validate(['email' => ['required', 'email']])['email']);
        $user = User::where('email', $email)->first();
        $neutralMessage = __('messages.password_reset_neutral');

        if ($user?->isAdmin()) {
            try {
                Mail::to($user)->send(new AdminPasswordResetNoticeMail($user->name));
            } catch (TransportExceptionInterface $exception) {
                Log::warning('Admin password reset notice email could not be delivered.', [
                    'admin_id' => $user->id,
                    'exception' => $exception,
                ]);
            }

            Log::notice('Self-service password reset requested for an admin account.', [
                'admin_id' => $user->id,
                'ip_address' => $request->ip(),
            ]);

            $request->session()->put('password_reset_email', $email);

            return redirect()->route('password.code')->with('status', $neutralMessage);
        }

        if (! $user) {
            $this->performDummyResetWork();
            $request->session()->put('password_reset_email', $email);

            return redirect()->route('password.code')->with('status', $neutralMessage);
        }

        $securityNotifications->send($user, 'password_reset_requested', [
            'ip_address' => $request->ip(),
            'device' => $request->userAgent() ?? '',
        ]);

        $code = (string) random_int(100000, 999999);
        DB::table('password_reset_codes')->updateOrInsert(
            ['email' => $email],
            [
                'code_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => now()->addMinute(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );

        try {
            $user->notify(new PasswordResetCode($code));
        } catch (TransportExceptionInterface $exception) {
            DB::table('password_reset_codes')->where('email', $email)->delete();
            Log::error('Password reset code email could not be sent.', [
                'email' => $email,
                'exception' => $exception,
            ]);

            return back()->with('status', $neutralMessage);
        }

        $request->session()->put('password_reset_email', $email);

        return redirect()->route('password.code')->with('status', $neutralMessage);
    }

    public function showCodeForm(Request $request): View
    {
        return view('auth.verify-reset-code', ['email' => session('password_reset_email')]);
    }

    public function verifyResetCode(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'digits:6'],
        ]);
        $email = Str::lower($data['email']);
        $user = User::query()->where('email', $email)->first();
        if ($user?->isAdmin()) {
            return back()->withErrors(['code' => 'This verification code is invalid or expired.'])->withInput();
        }

        $resetCode = DB::table('password_reset_codes')->where('email', $email)->first();

        if (! $resetCode || now()->greaterThan($resetCode->expires_at) || $resetCode->attempts >= 5) {
            return back()->withErrors(['code' => 'This verification code is invalid or expired.'])->withInput();
        }

        if (! Hash::check($data['code'], $resetCode->code_hash)) {
            DB::table('password_reset_codes')->where('email', $email)->increment('attempts');

            return back()->withErrors(['code' => 'This verification code is incorrect.'])->withInput();
        }

        DB::table('password_reset_codes')->where('email', $email)->delete();
        $request->session()->put('password_reset_verified_email', $email);

        return redirect()->route('password.reset');
    }

    public function showResetForm(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('password_reset_verified_email')) {
            return redirect()->route('password.request');
        }

        return view('auth.reset-password');
    }

    public function resetPassword(
        Request $request,
        UserSecurityNotificationService $securityNotifications,
        UserLoginSecurityService $loginSecurity,
    ): RedirectResponse {
        $email = $request->session()->get('password_reset_verified_email');
        if (! $email) {
            return redirect()->route('password.request');
        }

        if (User::query()->where('email', $email)->where('role', UserRole::ADMIN)->exists()) {
            $request->session()->forget(['password_reset_email', 'password_reset_verified_email']);

            return redirect()->route('password.request')->with('status', __('messages.password_reset_neutral'));
        }

        $data = $request->validate(['password' => ['required', 'string', 'min:8', 'confirmed']]);
        $user = User::where('email', $email)->first();

        if (! $user) {
            return redirect()->route('password.request')->withErrors(['email' => 'We could not find that account.']);
        }

        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();
        $loginSecurity->revokeDevices($user);
        $request->session()->forget(['password_reset_email', 'password_reset_verified_email']);
        $securityNotifications->send($user, 'password_changed_after_reset', [
            'ip_address' => $request->ip(),
            'device' => $request->userAgent() ?? '',
        ]);

        return redirect()->route('login')->with('status', 'Your password has been reset.');
    }

    private function performDummyResetWork(): void
    {
        Hash::make(Str::random(32));
    }

    private function normalizeEmailInput(Request $request): void
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }
    }
}
