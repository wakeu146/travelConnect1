@php
    $guideLanguage = app()->getLocale() === 'fr' ? 'fr' : 'en';
    $guideUser = auth()->user();
    $guideAudience = $guideUser?->isAdmin()
        ? 'admin'
        : ($guideUser?->isAgencyOwner() ? 'agency' : ($guideUser?->isTraveler() ? 'traveler' : 'visitor'));
    $guideGreetings = [
        'en' => [
            'visitor' => [
                'Hi! I’m TC Guide. How can I help you today?',
                'Exploring TravelConnect? Ask me how to get started.',
                'Need help finding an agency or using the platform? Ask away.',
            ],
            'traveler' => [
                'Hi! Planning a trip? I can help you use TravelConnect.',
                'Need help finding an agency or package? Just ask.',
                'Questions about your bookings or account? Ask me.',
            ],
            'agency' => [
                'Hi! Need a hand with your agency workspace?',
                'Need help managing packages or bookings? Ask away.',
                'Questions about your agency profile? I’m here to help.',
            ],
            'admin' => [
                'Hi! Need a hand navigating the admin workspace?',
                'Questions about platform tools or processes? Ask me.',
                'Need help with TravelConnect? I’m here to guide you.',
            ],
        ],
        'fr' => [
            'visitor' => [
                'Bonjour ! Je suis TC Guide. Comment puis-je vous aider ?',
                'Vous découvrez TravelConnect ? Demandez-moi par où commencer.',
                'Besoin d’aide pour trouver une agence ou utiliser la plateforme ?',
            ],
            'traveler' => [
                'Bonjour ! Vous préparez un voyage ? Je peux vous aider avec TravelConnect.',
                'Besoin d’aide pour trouver une agence ou un forfait ? Demandez-moi.',
                'Une question sur vos réservations ou votre compte ? Je suis là.',
            ],
            'agency' => [
                'Bonjour ! Besoin d’aide avec votre espace agence ?',
                'Une question sur vos forfaits ou réservations ? Demandez-moi.',
                'Besoin d’aide avec votre profil d’agence ? Je suis là.',
            ],
            'admin' => [
                'Bonjour ! Besoin d’aide pour naviguer dans l’espace admin ?',
                'Une question sur les outils ou procédures de la plateforme ?',
                'Besoin d’aide avec TravelConnect ? Je suis là pour vous guider.',
            ],
        ],
    ];
    $guideGreetingMessages = $guideGreetings[$guideLanguage][$guideAudience];
@endphp

<aside data-tc-guide data-guide-open="false" data-guide-language="{{ $guideLanguage }}" class="fixed bottom-4 left-4 z-[70] flex flex-col items-start gap-3 sm:bottom-6 sm:left-6" aria-label="{{ $guideLanguage === 'fr' ? 'Assistant TC Guide' : 'TC Guide assistant' }}">
    <section data-tc-guide-panel class="relative hidden h-[min(34rem,calc(100vh-7rem))] w-[min(24rem,calc(100vw-2rem))] overflow-hidden rounded-2xl border border-[#cbd9d8] bg-[#fbfaf7] shadow-[0_20px_48px_rgba(23,48,66,0.22)]" aria-label="{{ $guideLanguage === 'fr' ? 'Conversation avec TC Guide' : 'Conversation with TC Guide' }}">
        <header class="flex h-[4.75rem] items-center justify-between gap-3 border-b border-[#dbe3e5] bg-white px-4">
            <div class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('images/tc-guide-bot.jpeg') }}" alt="" class="h-11 w-11 shrink-0 rounded-full object-cover">
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold text-[#173042]">TC Guide</p>
                    <p class="mt-1 flex items-center gap-1.5 text-xs font-semibold text-[#607985]">
                        <span data-tc-guide-status>
                        {{ $guideLanguage === 'fr' ? 'Toujours là pour vous aider' : 'Always here to help you' }}
                        </span>
                        <span class="h-2 w-2 shrink-0 rounded-full bg-[#3b9b78]" aria-label="{{ $guideLanguage === 'fr' ? 'En ligne' : 'Online' }}"></span>
                    </p>
                </div>
            </div>
            <button type="button" data-tc-guide-close class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-transparent text-[#607985] hover:border-[#dbe3e5] hover:bg-[#f7f8f6] hover:text-[#173042] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6259d9]" aria-label="{{ $guideLanguage === 'fr' ? 'Fermer le guide' : 'Close guide' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </header>
        <div data-tc-guide-messages class="h-[calc(100%-11.25rem)] overflow-y-auto px-4 py-4" aria-live="polite">
            <div data-tc-guide-welcome class="flex items-start gap-2">
                <img src="{{ asset('images/tc-guide-bot.jpeg') }}" alt="" class="mt-1 h-8 w-8 shrink-0 rounded-full object-cover">
                <p class="max-w-[15rem] rounded-2xl rounded-tl-sm border border-[#dfe8e5] bg-white px-3 py-2.5 text-[13px] leading-5 text-[#173042] shadow-sm">
                    {{ $guideLanguage === 'fr'
                        ? 'Bonjour. Comment puis-je vous aider avec TravelConnect ?'
                        : 'Hello. How can I help you with TravelConnect?' }}
                </p>
            </div>
        </div>
        <button type="button" data-tc-guide-scroll-latest class="absolute bottom-[7.25rem] left-1/2 z-10 hidden h-10 w-10 -translate-x-1/2 grid place-items-center rounded-full border border-[#dbe3e5] bg-white p-0 text-[#173042] leading-none shadow-lg hover:bg-[#f1f0ff] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6259d9] focus-visible:ring-offset-2" aria-label="{{ $guideLanguage === 'fr' ? 'Revenir aux derniers messages' : 'Scroll to latest messages' }}" aria-hidden="true" tabindex="-1">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="block h-5 w-5" aria-hidden="true"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
        </button>
        <form data-tc-guide-form class="flex h-[6.5rem] gap-2 border-t border-[#dbe3e5] bg-white p-3">
            @csrf
            <label for="tc-guide-message" class="sr-only">{{ $guideLanguage === 'fr' ? 'Votre question' : 'Your question' }}</label>
            <input id="tc-guide-message" data-tc-guide-input name="message" type="text" maxlength="2000" required autocomplete="off"
                   placeholder="{{ $guideLanguage === 'fr' ? 'Posez une question...' : 'Ask a question...' }}"
                   class="min-w-0 flex-1 self-start rounded-full border border-[#cbd9d8] bg-white px-4 py-3 text-sm outline-none focus:border-[#173042] focus:ring-0">
            <button type="submit" data-tc-guide-send class="flex h-11 w-11 shrink-0 self-start items-center justify-center rounded-full bg-[#173042] text-white hover:bg-[#e76f51] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#e76f51] focus-visible:ring-offset-2" aria-label="{{ $guideLanguage === 'fr' ? 'Envoyer' : 'Send' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true"><path d="M4 4l16 8-16 8 3-8-3-8Z"/><path d="M7 12h13"/></svg>
            </button>
        </form>
    </section>
    <div data-tc-guide-greeting-wrap data-tc-guide-greeting-visible="{{ $tcGuideGreetingVisible ? 'true' : 'false' }}" class="relative max-w-[min(19rem,calc(100vw-2rem))] {{ $tcGuideGreetingVisible ? '' : 'hidden' }}">
        <button type="button" data-tc-guide-greeting class="flex max-w-full items-center gap-3 rounded-2xl border border-[#dbe3e5] bg-white py-3 pl-4 pr-10 text-left shadow-[0_8px_24px_rgba(23,48,66,0.16)]" aria-label="{{ $guideLanguage === 'fr' ? 'Ouvrir TC Guide' : 'Open TC Guide' }}">
            <img src="{{ asset('images/tc-guide-bot.jpeg') }}" alt="" class="h-10 w-10 shrink-0 rounded-full object-cover">
            <span class="text-sm leading-5 text-[#173042]">
                <span data-tc-guide-greeting-copy>{{ $guideGreetingMessages[0] }}</span>
                @foreach (array_slice($guideGreetingMessages, 1) as $greetingMessage)
                    <span data-tc-guide-greeting-option class="hidden">{{ $greetingMessage }}</span>
                @endforeach
            </span>
        </button>
        <button type="button" data-tc-guide-greeting-dismiss class="absolute right-1 top-1 flex h-7 w-7 items-center justify-center rounded-full text-[#607985] hover:bg-[#f1f6f4] hover:text-[#173042] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6259d9]" aria-label="{{ $guideLanguage === 'fr' ? 'Fermer le message de TC Guide' : 'Dismiss TC Guide greeting' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>
    <div class="relative h-16 w-16 shrink-0">
        <span data-tc-guide-ripple aria-hidden="true" class="pointer-events-none absolute -inset-1.5 rounded-full border border-[#6259d9]/45 opacity-0"></span>
        <span data-tc-guide-ripple aria-hidden="true" class="pointer-events-none absolute -inset-1.5 rounded-full border border-[#6259d9]/35 opacity-0"></span>
        <button type="button" data-tc-guide-toggle class="relative z-10 flex h-16 w-16 items-center justify-center overflow-hidden rounded-full border-2 border-white bg-[#173042] shadow-[0_12px_30px_rgba(23,48,66,0.28)] ring-1 ring-[#cbd9d8] hover:scale-[1.03] focus-visible:outline-none focus-visible:ring-0 focus-visible:border-[#e76f51] motion-safe:transition" aria-label="{{ $guideLanguage === 'fr' ? 'Ouvrir TC Guide' : 'Open TC Guide' }}" aria-expanded="false">
            <img src="{{ asset('images/tc-guide-bot.jpeg') }}" alt="" class="h-full w-full rounded-full object-cover">
        </button>
    </div>
</aside>
