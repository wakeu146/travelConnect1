<?php

namespace App\Http\Controllers;

use App\Services\UserLoginSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserLoginConfirmationController extends Controller
{
    public function show(string $token, UserLoginSecurityService $loginSecurity): View|RedirectResponse
    {
        if (! $loginSecurity->hasPendingChallenge($token)) {
            return redirect()->route('login')->withErrors([
                'email' => __('messages.login_confirmation_expired'),
            ]);
        }

        return view('auth.confirm-login', ['token' => $token]);
    }

    public function confirm(
        Request $request,
        string $token,
        UserLoginSecurityService $loginSecurity,
    ): RedirectResponse {
        return $loginSecurity->confirmChallenge($request, $token)
            ?? redirect()->route('login')->withErrors([
                'email' => __('messages.login_confirmation_expired'),
            ]);
    }
}
