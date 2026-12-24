<?php

namespace App\Http\Middleware;

use App\Support\TcGuideGreetingState;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ShareTcGuideGreetingVisibility
{
    public function __construct(
        private readonly TcGuideGreetingState $greetingState,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $delayMilliseconds = $this->greetingState->remainingMilliseconds($request);

        View::share('tcGuideGreetingVisible', $delayMilliseconds === 0);
        View::share('tcGuideGreetingDelayMs', $delayMilliseconds);

        return $next($request);
    }
}
