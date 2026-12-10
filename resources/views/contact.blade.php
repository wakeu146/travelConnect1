@php
    $isAccountUser = auth()->user()?->isTraveler() || auth()->user()?->isAgencyOwner();
    $layoutComponent = $isAccountUser ? 'account-shell' : 'public-layout';
@endphp
<x-dynamic-component :component="$layoutComponent" :title="__('public_pages.contact.title')" :description="__('public_pages.contact.description')">
    @unless ($isAccountUser)
        <x-site-header />
    @endunless
    <main>
        <section class="border-b border-[#e7eceb] bg-[#f1f6f4]">
            <div class="mx-auto grid max-w-7xl items-center gap-10 px-6 py-12 lg:grid-cols-[1.1fr_.9fr] lg:px-8 lg:py-16">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('public_pages.contact.eyebrow') }}</p>
                    <h1 class="mt-4 max-w-xl font-serif text-5xl leading-tight tracking-tight text-[#173042] sm:text-6xl">{{ __('public_pages.contact.heading') }}</h1>
                    <p class="mt-6 max-w-xl text-lg leading-8 text-[#607985]">{{ __('public_pages.contact.intro') }}</p>
                    <a href="mailto:{{ __('messages.support_email') }}?subject={{ rawurlencode(__('public_pages.contact.email_subject')) }}" class="mt-8 inline-flex items-center gap-3 border border-[#e76f51] bg-[#e76f51] px-5 py-3.5 text-sm font-bold text-white transition hover:bg-[#d95f42]">
                        {{ __('public_pages.contact.email_action') }} <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>
                <aside class="border border-[#dbe3e5] bg-white p-7 sm:p-9">
                    <p class="text-xs font-bold uppercase tracking-[.18em] text-[#e76f51]">{{ __('public_pages.contact.email_heading') }}</p>
                    <a href="mailto:{{ __('messages.support_email') }}?subject={{ rawurlencode(__('public_pages.contact.email_subject')) }}" class="mt-4 inline-block break-all text-xl font-bold text-[#173042] underline decoration-[#e76f51] underline-offset-4">
                        {{ __('messages.support_email') }}
                    </a>
                    <p class="mt-4 text-sm leading-7 text-[#607985]">{{ __('public_pages.contact.email_body') }}</p>
                    <p class="mt-5 border-t border-[#e7eceb] pt-5 text-sm leading-7 text-[#607985]">{{ __('public_pages.contact.response_note') }}</p>
                </aside>
            </div>
        </section>

        <section class="mx-auto grid max-w-7xl gap-10 px-6 py-14 lg:grid-cols-[.8fr_1.2fr] lg:px-8 lg:py-20">
            <div class="border border-[#e7eceb] bg-white p-7 sm:p-9">
                <h2 class="font-serif text-3xl tracking-tight text-[#173042]">{{ __('public_pages.contact.details_heading') }}</h2>
                <ul class="mt-5 grid gap-3 text-sm leading-7 text-[#526b76]">
                    @foreach (__('public_pages.contact.details') as $detail)
                        <li class="flex gap-3">
                            <span class="mt-2 h-2 w-2 shrink-0 bg-[#e76f51]" aria-hidden="true"></span>
                            <span>{{ $detail }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="flex flex-col justify-center border-l-4 border-[#e76f51] bg-[#fbf2ee] p-7 sm:p-9">
                <h3 class="font-bold text-[#173042]">{{ __('public_pages.contact.safety_heading') }}</h3>
                <p class="mt-2 text-sm leading-7 text-[#526b76]">{{ __('public_pages.contact.safety_body') }}</p>
            </div>
        </section>

        <section class="border-y border-[#e7eceb] bg-white">
            <div class="mx-auto grid max-w-7xl gap-6 px-6 py-12 md:grid-cols-2 lg:px-8">
                <article class="border border-[#e7eceb] p-7">
                    <h2 class="font-serif text-2xl text-[#173042]">{{ __('public_pages.contact.faq_heading') }}</h2>
                    <p class="mt-3 text-sm leading-7 text-[#607985]">{{ __('public_pages.contact.faq_body') }}</p>
                    <a href="{{ route('faq') }}" class="mt-5 inline-flex text-sm font-bold text-[#b94d35] underline decoration-[#e76f51] underline-offset-4">{{ __('public_pages.contact.faq_action') }} <span class="ml-2" aria-hidden="true">&rarr;</span></a>
                </article>
                <article class="border border-[#e7eceb] p-7">
                    <h2 class="font-serif text-2xl text-[#173042]">{{ __('public_pages.contact.how_heading') }}</h2>
                    <p class="mt-3 text-sm leading-7 text-[#607985]">{{ __('public_pages.contact.how_body') }}</p>
                    <a href="{{ route('how-it-works') }}" class="mt-5 inline-flex text-sm font-bold text-[#b94d35] underline decoration-[#e76f51] underline-offset-4">{{ __('public_pages.contact.how_action') }} <span class="ml-2" aria-hidden="true">&rarr;</span></a>
                </article>
            </div>
        </section>
    </main>
    @unless ($isAccountUser)
        <x-site-footer />
    @endunless
</x-dynamic-component>
