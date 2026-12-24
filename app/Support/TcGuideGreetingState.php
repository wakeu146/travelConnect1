<?php

namespace App\Support;

use Illuminate\Http\Request;

class TcGuideGreetingState
{
    private const DISMISSED_UNTIL_SESSION_PREFIX = 'tc_guide_greeting_dismissed_until_';

    private const DISMISSAL_DURATION_MINUTES = 10;

    public function dismiss(Request $request): int
    {
        $dismissedUntil = now()->addMinutes(self::DISMISSAL_DURATION_MINUTES)->timestamp;
        $request->session()->put($this->sessionKey($request), $dismissedUntil);

        return $this->remainingMilliseconds($request);
    }

    public function remainingMilliseconds(Request $request): int
    {
        $sessionKey = $this->sessionKey($request);
        $remainingSeconds = (int) $request->session()->get($sessionKey, 0) - now()->timestamp;

        if ($remainingSeconds <= 0) {
            $request->session()->forget($sessionKey);

            return 0;
        }

        return $remainingSeconds * 1000;
    }

    private function sessionKey(Request $request): string
    {
        $userId = $request->user()?->getAuthIdentifier();

        return self::DISMISSED_UNTIL_SESSION_PREFIX.($userId === null ? 'visitor' : (string) $userId);
    }
}
