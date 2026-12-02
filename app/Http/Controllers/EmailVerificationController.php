<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\UserLoginSecurityService;
use App\Services\UserSecurityNotificationService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): View
    {
        $userId = $request->session()->get('pending_email_verification_user_id');
        $user = is_numeric($userId) ? User::query()->find($userId) : null;

        return view('auth.verify-email', [
            'verificationEmail' => $user?->requiresEmailVerification() ? $user->email : null,
        ]);
    }

    public function resend(
        Request $request,
        UserSecurityNotificationService $notifications,
    ): RedirectResponse {
        $userId = $request->session()->get('pending_email_verification_user_id');
        $user = is_numeric($userId) ? User::query()->find($userId) : null;

        if (! $user?->requiresEmailVerification()) {
            return redirect()->route('login');
        }

        $sent = $notifications->sendVerificationLink($user);

        return back()->with('status', $sent
            ? __('messages.email_verification_resent')
            : __('messages.email_verification_send_failed'));
    }

    public function verify(Request $request, int $id, string $hash): View|RedirectResponse
    {
        $user = $this->verificationUser($id, $hash);

        if (! $user->requiresEmailVerification()) {
            return redirect()->route('login')->with('status', __('messages.account_email_verified'));
        }

        return view('auth.confirm-email', [
            'verificationUrl' => $request->fullUrl(),
        ]);
    }

    public function confirm(
        Request $request,
        int $id,
        string $hash,
        UserLoginSecurityService $loginSecurity,
    ): RedirectResponse {
        $user = $this->verificationUser($id, $hash);

        if (! $user->hasVerifiedEmail()) {
            abort_unless($user->requiresEmailVerification(), 403);

            $user->forceFill([
                'email_verified_at' => now(),
                'email_verification_required' => false,
            ])->save();
            event(new Verified($user));
        }

        $request->session()->forget('pending_email_verification_user_id');

        return redirect()->route('login')
            ->with('status', __('messages.account_email_verified'))
            ->withCookie($loginSecurity->trustCurrentDevice($user, $request));
    }

    private function verificationUser(int $id, string $hash): User
    {
        $user = User::query()->findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        return $user;
    }
}
