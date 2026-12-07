<?php

namespace App\Http\Controllers;

use App\Models\User;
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
            'verificationError' => null,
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
        $user = User::query()->find($id);
        if (! $request->hasValidSignature()
            || ! $user
            || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            if ($user?->requiresEmailVerification()) {
                $request->session()->put('pending_email_verification_user_id', $user->id);
            }

            return view('auth.verify-email', [
                'verificationEmail' => $user?->requiresEmailVerification() ? $user->email : null,
                'verificationError' => __('messages.email_verification_invalid'),
            ]);
        }

        if (! $user->requiresEmailVerification()) {
            return redirect()->route('login')
                ->with('status', __('messages.account_email_already_verified'));
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'email_verification_required' => false,
        ])->save();
        event(new Verified($user));
        $request->session()->forget('pending_email_verification_user_id');

        return redirect()->route('login')
            ->with('status', __('messages.email_verified_login_prompt'));
    }
}
