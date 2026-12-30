<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class GuideAskController extends Controller
{
    public function ask(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'lang' => ['nullable', 'string', 'in:en,fr'],
            'page' => ['nullable', 'string', 'max:500'],
        ]);

        $url = (string) config('services.tc_guide.url');
        $key = (string) config('services.tc_guide.key');
        $username = (string) config('services.tc_guide.basic_auth_username');
        $password = (string) config('services.tc_guide.basic_auth_password');

        if ($url === '' || (($username === '') !== ($password === ''))) {
            report(new \RuntimeException('TC Guide integration is not configured.'));

            return response()->json([
                'answer' => app()->getLocale() === 'fr'
                    ? 'Le guide est temporairement indisponible. Veuillez réessayer plus tard.'
                    : 'The guide is temporarily unavailable. Please try again later.',
                'language' => app()->getLocale() === 'fr' ? 'fr' : 'en',
                'role' => $this->guideRole($request),
                'grounded' => false,
                'sources' => [],
                'disclosure' => 'AI assistant',
            ], 503);
        }

        try {
            $pendingRequest = Http::connectTimeout(3)
                ->timeout(20)
                ->acceptJson();

            if ($username !== '') {
                $pendingRequest = $pendingRequest->withBasicAuth($username, $password);
            }

            if ($key !== '') {
                $pendingRequest = $pendingRequest->withHeader('X-TC-Key', $key);
            }

            $response = $pendingRequest->post($url, [
                'message' => mb_substr(trim((string) $validated['message']), 0, 2000),
                'role' => $this->guideRole($request),
                'lang' => $validated['lang'] ?? (app()->getLocale() === 'fr' ? 'fr' : 'en'),
                'page' => $validated['page'] ?? '',
                'sessionId' => $request->session()->getId(),
            ]);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'answer' => app()->getLocale() === 'fr'
                    ? 'Le guide est temporairement indisponible. Veuillez réessayer plus tard.'
                    : 'The guide is temporarily unavailable. Please try again later.',
                'language' => app()->getLocale() === 'fr' ? 'fr' : 'en',
                'role' => $this->guideRole($request),
                'grounded' => false,
                'sources' => [],
                'disclosure' => 'AI assistant',
            ], 502);
        }

        if (! $response->successful()) {
            report(new \RuntimeException('TC Guide returned HTTP '.$response->status()));

            return response()->json([
                'answer' => app()->getLocale() === 'fr'
                    ? 'Le guide est temporairement indisponible. Veuillez réessayer plus tard.'
                    : 'The guide is temporarily unavailable. Please try again later.',
                'language' => app()->getLocale() === 'fr' ? 'fr' : 'en',
                'role' => $this->guideRole($request),
                'grounded' => false,
                'sources' => [],
                'disclosure' => 'AI assistant',
            ], 502);
        }

        $data = $response->json();

        if (! is_array($data)) {
            return response()->json([
                'answer' => app()->getLocale() === 'fr'
                    ? 'Le guide est temporairement indisponible. Veuillez réessayer plus tard.'
                    : 'The guide is temporarily unavailable. Please try again later.',
                'language' => app()->getLocale() === 'fr' ? 'fr' : 'en',
                'role' => $this->guideRole($request),
                'grounded' => false,
                'sources' => [],
                'disclosure' => 'AI assistant',
            ], 502);
        }

        return response()->json($data);
    }

    private function guideRole(Request $request): string
    {
        $user = $request->user();

        if (! $user) {
            return 'visitor';
        }

        if ($user->isAdmin()) {
            return 'admin';
        }

        if ($user->isAgencyOwner()) {
            return 'agency';
        }

        if ($user->isTraveler()) {
            return 'traveler';
        }

        return 'visitor';
    }
}
