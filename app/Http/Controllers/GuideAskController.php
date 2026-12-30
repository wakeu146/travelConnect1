<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class GuideAskController extends Controller
{
    private const FRENCH_LANGUAGE_MARKERS = [
        'agence', 'avec', 'bonjour', 'comment', 'des', 'est', 'je', 'les', 'merci',
        'nous', 'où', 'pour', 'pourquoi', 'que', 'quel', 'quelle', 'quels', 'quelles',
        'réserver', 'réservation', 'sont', 'sur', 'tu', 'une', 'vous', 'voyage',
    ];

    private const ENGLISH_LANGUAGE_MARKERS = [
        'agency', 'are', 'book', 'booking', 'can', 'do', 'does', 'for', 'hello',
        'how', 'is', 'please', 'thanks', 'the', 'travel', 'trip', 'what', 'when',
        'where', 'which', 'who', 'why', 'with', 'you', 'your',
    ];

    public function ask(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'lang' => ['nullable', 'string', 'in:en,fr'],
            'page' => ['nullable', 'string', 'max:500'],
        ]);

        $lang = $this->detectLanguage($validated['message'], $validated['lang'] ?? null);
        $url = (string) config('services.tc_guide.url');
        $key = (string) config('services.tc_guide.key');
        $username = (string) config('services.tc_guide.basic_auth_username');
        $password = (string) config('services.tc_guide.basic_auth_password');

        if ($url === '' || (($username === '') !== ($password === ''))) {
            report(new \RuntimeException('TC Guide integration is not configured.'));

            return response()->json([
                'answer' => $lang === 'fr'
                    ? 'Le guide est temporairement indisponible. Veuillez réessayer plus tard.'
                    : 'The guide is temporarily unavailable. Please try again later.',
                'language' => $lang,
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
                'lang' => $lang,
                'page' => $validated['page'] ?? '',
                'sessionId' => $request->session()->getId(),
            ]);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'answer' => $lang === 'fr'
                    ? 'Le guide est temporairement indisponible. Veuillez réessayer plus tard.'
                    : 'The guide is temporarily unavailable. Please try again later.',
                'language' => $lang,
                'role' => $this->guideRole($request),
                'grounded' => false,
                'sources' => [],
                'disclosure' => 'AI assistant',
            ], 502);
        }

        if (! $response->successful()) {
            report(new \RuntimeException('TC Guide returned HTTP '.$response->status()));

            return response()->json([
                'answer' => $lang === 'fr'
                    ? 'Le guide est temporairement indisponible. Veuillez réessayer plus tard.'
                    : 'The guide is temporarily unavailable. Please try again later.',
                'language' => $lang,
                'role' => $this->guideRole($request),
                'grounded' => false,
                'sources' => [],
                'disclosure' => 'AI assistant',
            ], 502);
        }

        $data = $response->json();

        if (! is_array($data)) {
            return response()->json([
                'answer' => $lang === 'fr'
                    ? 'Le guide est temporairement indisponible. Veuillez réessayer plus tard.'
                    : 'The guide is temporarily unavailable. Please try again later.',
                'language' => $lang,
                'role' => $this->guideRole($request),
                'grounded' => false,
                'sources' => [],
                'disclosure' => 'AI assistant',
            ], 502);
        }

        return response()->json($data);
    }

    private function detectLanguage(string $message, ?string $hint): string
    {
        preg_match_all('/[\p{L}]+/u', mb_strtolower($message, 'UTF-8'), $matches);
        $words = $matches[0] ?? [];
        $frenchHits = count(array_intersect($words, self::FRENCH_LANGUAGE_MARKERS));
        $englishHits = count(array_intersect($words, self::ENGLISH_LANGUAGE_MARKERS));

        if (preg_match('/[àâçéèêëîïôûùüÿœ]/u', $message) === 1) {
            $frenchHits += 2;
        }

        if ($frenchHits > $englishHits) {
            return 'fr';
        }

        if ($englishHits > $frenchHits) {
            return 'en';
        }

        return $hint === 'fr' ? 'fr' : 'en';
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
