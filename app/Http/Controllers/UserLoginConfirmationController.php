<?php

namespace App\Http\Controllers;

use App\Services\UserLoginSecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserLoginConfirmationController extends Controller
{
    public function show(string $token, UserLoginSecurityService $loginSecurity): View|RedirectResponse
    {
        $approvalState = $loginSecurity->challengeApprovalState($token);
        if ($approvalState === null) {
            return redirect()->route('login')->withErrors([
                'email' => __('messages.login_confirmation_expired'),
            ]);
        }

        return view('auth.confirm-login', [
            'approved' => $approvalState,
            'token' => $token,
        ]);
    }

    public function confirm(
        string $token,
        UserLoginSecurityService $loginSecurity,
    ): View|RedirectResponse {
        if (! $loginSecurity->approveChallenge($token)) {
            return redirect()->route('login')->withErrors([
                'email' => __('messages.login_confirmation_expired'),
            ]);
        }

        return view('auth.confirm-login', [
            'approved' => true,
            'token' => $token,
        ]);
    }

    public function approvalStatus(
        Request $request,
        UserLoginSecurityService $loginSecurity,
    ): JsonResponse {
        return response()->json([
            'state' => $loginSecurity->pendingLoginApprovalState($request),
        ])->header('Cache-Control', 'no-store');
    }

    public function completeApprovedLogin(
        Request $request,
        UserLoginSecurityService $loginSecurity,
    ): RedirectResponse {
        return $loginSecurity->completeApprovedChallenge($request)
            ?? redirect()->route('login')->withErrors([
                'email' => __('messages.login_confirmation_not_approved'),
            ]);
    }
}
