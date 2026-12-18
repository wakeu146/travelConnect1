<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $requestedLocale = $request->query('lang');
        $userLocale = $user?->preferred_locale;
        $sessionLocale = $request->hasSession()
            ? $request->session()->get('locale')
            : null;
        $browserLocale = null;

        foreach ($request->getLanguages() as $language) {
            $language = strtolower(explode('_', $language, 2)[0]);

            if (in_array($language, ['en', 'fr'], true)) {
                $browserLocale = $language;

                break;
            }
        }

        $locale = in_array($requestedLocale, ['en', 'fr'], true)
            ? $requestedLocale
            : (in_array($userLocale, ['en', 'fr'], true)
                ? $userLocale
                : (in_array($sessionLocale, ['en', 'fr'], true)
                    ? $sessionLocale
                    : ($browserLocale ?? config('app.locale'))));

        app()->setLocale($locale);

        if ($request->hasSession()) {
            $request->session()->put('locale', $locale);
        }

        if ($user !== null && $user->preferred_locale !== $locale) {
            $user->forceFill(['preferred_locale' => $locale])->save();
        }

        $routeMiddleware = $request->route()?->gatherMiddleware() ?? [];

        if (
            $request->isMethod('GET')
            && $request->query->has('lang')
            && ! $request->expectsJson()
            && ! $request->ajax()
            && ! $request->routeIs('verification.verify')
            && ! in_array('signed', $routeMiddleware, true)
        ) {
            if ($request->hasSession()) {
                $request->session()->reflash();
            }

            return redirect()->to($request->fullUrlWithoutQuery('lang'));
        }

        return $next($request);
    }
}
