<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ShareTcGuideGreetingVisibility
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $showGreeting = true;

        if ($user !== null) {
            $sessionKey = 'tc_guide_greeting_seen_'.$user->getKey();
            $showGreeting = ! $request->session()->get($sessionKey, false);

            if ($showGreeting) {
                $request->session()->put($sessionKey, true);
            }
        }

        View::share('tcGuideGreetingVisible', $showGreeting);

        return $next($request);
    }
}
