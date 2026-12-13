@php
    $isAccountUser = auth()->user()?->isTraveler() || auth()->user()?->isAgencyOwner();
    $layoutComponent = $isAccountUser ? 'account-shell' : 'public-layout';
@endphp
<x-dynamic-component :component="$layoutComponent" :title="__('public_pages.how.title')" :description="__('public_pages.how.description')">
    @unless ($isAccountUser)
        <x-site-header />
    @endunless
    <main>
        <section class="border-b border-[#e7eceb] bg-[#f1f6f4]">
            <div class="mx-auto max-w-7xl px-6 py-16 lg:px-8 lg:py-24">
                <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.one_trusted_marketplace') }}</p>
                <h1 class="mt-4 max-w-3xl font-serif text-5xl leading-tight tracking-tight text-[#173042] sm:text-6xl">{{ __('public_pages.how.heading') }}</h1>
                <p class="mt-6 max-w-3xl text-lg leading-8 text-[#607985]">{{ __('public_pages.how.intro') }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('discover', ['lang' => app()->getLocale()]) }}" class="inline-flex items-center gap-3 border border-[#e76f51] bg-[#e76f51] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#d95f42]">
                        {{ __('public_pages.how.directory_action') }} <span aria-hidden="true">&rarr;</span>
                    </a>
                    <a href="{{ route('faq') }}" class="inline-flex items-center border border-[#cbd9d8] bg-white px-5 py-3 text-sm font-bold text-[#173042] transition hover:border-[#e76f51]">
                        {{ __('public_pages.how.help_action') }}
                    </a>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-6 py-16 lg:px-8 lg:py-20" aria-labelledby="traveler-steps-heading">
            <div class="max-w-3xl">
                <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.for_travelers') }}</p>
                <h2 id="traveler-steps-heading" class="mt-3 font-serif text-4xl tracking-tight text-[#173042] sm:text-5xl">{{ __('public_pages.how.traveler_heading') }}</h2>
            </div>
            <ol class="mt-10 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach (__('public_pages.how.traveler_steps') as $step)
                    <li class="border border-[#e7eceb] bg-white p-7">
                        <span class="font-serif text-3xl text-[#e76f51]" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="mt-5 text-lg font-bold text-[#173042]">{{ $step['title'] }}</h3>
                        <p class="mt-3 text-sm leading-7 text-[#607985]">{{ $step['body'] }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="border-y border-[#e7eceb] bg-white">
            <div class="mx-auto grid max-w-7xl gap-10 px-6 py-16 lg:grid-cols-2 lg:px-8 lg:py-20">
                <div class="border-l-4 border-[#e76f51] pl-6">
                    <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.verified_agency') }}</p>
                    <h2 class="mt-3 font-serif text-3xl tracking-tight text-[#173042]">{{ __('public_pages.how.verification_heading') }}</h2>
                    <p class="mt-4 text-sm leading-7 text-[#607985]">{{ __('public_pages.how.verification_body') }}</p>
                </div>
                <div class="border border-[#e7eceb] bg-[#fbfaf7] p-7">
                    <h2 class="font-serif text-3xl tracking-tight text-[#173042]">{{ __('public_pages.how.agency_heading') }}</h2>
                    <p class="mt-4 text-sm leading-7 text-[#607985]">{{ __('public_pages.how.agency_body') }}</p>
                    <a href="{{ route('for-agencies') }}" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-[#b94d35] underline decoration-[#e76f51] underline-offset-4">
                        {{ __('public_pages.how.agency_action') }} <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>
        </section>
    </main>
    @unless ($isAccountUser)
        <x-site-footer />
    @endunless
</x-dynamic-component>
