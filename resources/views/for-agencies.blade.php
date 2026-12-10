@php
    $isAccountUser = auth()->user()?->isTraveler() || auth()->user()?->isAgencyOwner();
    $layoutComponent = $isAccountUser ? 'account-shell' : 'public-layout';
@endphp
<x-dynamic-component :component="$layoutComponent" :title="__('public_pages.agencies.title')" :description="__('public_pages.agencies.description')">
    @unless ($isAccountUser)
        <x-site-header />
    @endunless
    <main>
        <section class="border-b border-[#e7eceb] bg-[#f1f6f4]">
            <div class="mx-auto grid max-w-7xl items-center gap-10 px-6 py-16 lg:grid-cols-[1.2fr_.8fr] lg:px-8 lg:py-24">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('public_pages.agencies.eyebrow') }}</p>
                    <h1 class="mt-4 max-w-3xl font-serif text-5xl leading-tight tracking-tight text-[#173042] sm:text-6xl">{{ __('public_pages.agencies.heading') }}</h1>
                    <p class="mt-6 max-w-2xl text-lg leading-8 text-[#607985]">{{ __('public_pages.agencies.intro') }}</p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ route('register.agency', ['lang' => app()->getLocale()]) }}" class="inline-flex items-center gap-3 border border-[#173042] bg-[#173042] px-5 py-3.5 text-sm font-bold text-white transition hover:bg-[#26495d]">
                            {{ __('public_pages.agencies.join_action') }} <span aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="{{ route('faq', ['lang' => app()->getLocale()]) }}" class="inline-flex items-center border border-[#cbd9d8] bg-white px-5 py-3.5 text-sm font-bold text-[#173042] transition hover:border-[#e76f51]">
                            {{ __('public_pages.agencies.faq_action') }}
                        </a>
                    </div>
                </div>
                <aside class="border border-[#dbe3e5] bg-white p-7 sm:p-9">
                    <p class="text-xs font-bold uppercase tracking-[.18em] text-[#e76f51]">{{ __('public_pages.agencies.benefits_heading') }}</p>
                    <ol class="mt-6 grid gap-5">
                        @foreach (array_slice(__('public_pages.agencies.benefits'), 0, 3) as $benefit)
                            <li class="flex gap-4">
                                <span class="font-serif text-2xl text-[#e76f51]" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <div>
                                    <h2 class="font-bold text-[#173042]">{{ $benefit['title'] }}</h2>
                                    <p class="mt-1 text-sm leading-6 text-[#607985]">{{ $benefit['body'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </aside>
            </div>
        </section>

        <section id="join" class="mx-auto max-w-7xl px-6 py-16 lg:px-8 lg:py-20">
            <div class="max-w-3xl">
                <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.for_travel_professionals') }}</p>
                <h2 class="mt-3 font-serif text-4xl tracking-tight text-[#173042] sm:text-5xl">{{ __('public_pages.agencies.benefits_heading') }}</h2>
            </div>
            <div class="mt-10 grid gap-5 md:grid-cols-2">
                @foreach (__('public_pages.agencies.benefits') as $benefit)
                    <article class="border border-[#e7eceb] bg-white p-7">
                        <span class="font-serif text-3xl text-[#e76f51]" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="mt-5 text-lg font-bold text-[#173042]">{{ $benefit['title'] }}</h3>
                        <p class="mt-3 text-sm leading-7 text-[#607985]">{{ $benefit['body'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="border-y border-[#e7eceb] bg-white">
            <div class="mx-auto max-w-7xl px-6 py-16 lg:px-8 lg:py-20">
                <div class="max-w-3xl">
                    <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.simple_verification') }}</p>
                    <h2 class="mt-3 font-serif text-4xl tracking-tight text-[#173042] sm:text-5xl">{{ __('public_pages.agencies.steps_heading') }}</h2>
                </div>
                <ol class="mt-10 grid gap-5 md:grid-cols-2 xl:grid-cols-4">
                    @foreach (__('public_pages.agencies.steps') as $step)
                        <li class="border-t-2 border-[#e76f51] bg-[#fbfaf7] p-6">
                            <span class="text-xs font-bold tracking-[.18em] text-[#e76f51]" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <h3 class="mt-4 font-bold text-[#173042]">{{ $step['title'] }}</h3>
                            <p class="mt-3 text-sm leading-7 text-[#607985]">{{ $step['body'] }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section id="verification" class="mx-auto grid max-w-7xl gap-10 px-6 py-16 lg:grid-cols-[1fr_.85fr] lg:px-8 lg:py-20">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.simple_verification') }}</p>
                <h2 class="mt-3 font-serif text-4xl tracking-tight text-[#173042] sm:text-5xl">{{ __('public_pages.agencies.verification_heading') }}</h2>
                <p class="mt-5 text-base leading-7 text-[#607985]">{{ __('public_pages.agencies.verification_intro') }}</p>
                <ul class="mt-6 grid gap-3">
                    @foreach (__('public_pages.agencies.verification_documents') as $document)
                        <li class="flex items-start gap-3 text-sm leading-6 text-[#526b76]">
                            <span class="mt-2 h-2 w-2 shrink-0 bg-[#e76f51]" aria-hidden="true"></span>
                            <span>{{ $document }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-6 border-l-4 border-[#e76f51] bg-[#fbf2ee] p-5 text-sm leading-7 text-[#526b76]">{{ __('public_pages.agencies.verification_note') }}</p>
            </div>
            <aside class="border border-[#dbe3e5] bg-[#f1f6f4] p-7 sm:p-9">
                <h2 class="font-serif text-3xl tracking-tight text-[#173042]">{{ __('public_pages.agencies.standards_heading') }}</h2>
                <ul class="mt-6 grid gap-4">
                    @foreach (__('public_pages.agencies.standards') as $standard)
                        <li class="flex items-start gap-3 text-sm leading-7 text-[#526b76]">
                            <span class="mt-2 h-2 w-2 shrink-0 bg-[#e76f51]" aria-hidden="true"></span>
                            <span>{{ $standard }}</span>
                        </li>
                    @endforeach
                </ul>
            </aside>
        </section>

        <section class="border-y border-[#e7eceb] bg-[#173042]">
            <div class="mx-auto flex max-w-7xl flex-col gap-8 px-6 py-14 sm:flex-row sm:items-center sm:justify-between lg:px-8 lg:py-16">
                <div class="max-w-2xl">
                    <h2 class="font-serif text-3xl tracking-tight text-white sm:text-4xl">{{ __('public_pages.agencies.closing_heading') }}</h2>
                    <p class="mt-4 text-sm leading-7 text-white/70">{{ __('public_pages.agencies.closing_body') }}</p>
                </div>
                <div class="flex shrink-0 flex-wrap gap-3">
                    <a href="{{ route('register.agency', ['lang' => app()->getLocale()]) }}" class="inline-flex items-center gap-3 border border-[#e76f51] bg-[#e76f51] px-5 py-3.5 text-sm font-bold text-white transition hover:bg-[#d95f42]">
                        {{ __('public_pages.agencies.join_action') }} <span aria-hidden="true">&rarr;</span>
                    </a>
                    <a href="{{ route('contact', ['lang' => app()->getLocale()]) }}" class="inline-flex items-center border border-white/40 px-5 py-3.5 text-sm font-bold text-white transition hover:border-white">
                        {{ __('public_pages.agencies.contact_action') }}
                    </a>
                </div>
            </div>
        </section>
    </main>
    @unless ($isAccountUser)
        <x-site-footer />
    @endunless
</x-dynamic-component>
