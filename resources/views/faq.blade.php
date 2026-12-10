@php
    $isAccountUser = auth()->user()?->isTraveler() || auth()->user()?->isAgencyOwner();
    $layoutComponent = $isAccountUser ? 'account-shell' : 'public-layout';
@endphp
<x-dynamic-component :component="$layoutComponent" :title="__('public_pages.faq.title')" :description="__('public_pages.faq.description')">
    @unless ($isAccountUser)
        <x-site-header />
    @endunless
    <main>
        <section class="border-b border-[#e7eceb] bg-[#f1f6f4]">
            <div class="mx-auto max-w-5xl px-6 py-14 lg:px-8 lg:py-20">
                <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.support_center') }}</p>
                <h1 class="mt-4 font-serif text-5xl leading-tight tracking-tight text-[#173042] sm:text-6xl">{{ __('public_pages.faq.heading') }}</h1>
                <p class="mt-5 max-w-3xl text-lg leading-8 text-[#607985]">{{ __('public_pages.faq.intro') }}</p>
                <a href="{{ route('how-it-works') }}" class="mt-6 inline-flex text-sm font-bold text-[#b94d35] underline decoration-[#e76f51] underline-offset-4">
                    {{ __('messages.how_it_works') }} <span class="ml-2" aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </section>

        <div class="mx-auto max-w-5xl px-6 py-12 lg:px-8 lg:py-16">
            @foreach (__('public_pages.faq.groups') as $group)
                <section class="mb-12" aria-labelledby="faq-group-{{ $loop->iteration }}">
                    <h2 id="faq-group-{{ $loop->iteration }}" class="border-b border-[#173042] pb-4 font-serif text-3xl tracking-tight text-[#173042]">{{ $group['title'] }}</h2>
                    <div class="mt-2 divide-y divide-[#e7eceb] border-b border-[#e7eceb]">
                        @foreach ($group['items'] as $item)
                            <details class="group py-1">
                                <summary class="flex cursor-pointer list-none items-start justify-between gap-5 py-5 text-left text-base font-bold leading-7 text-[#173042] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#e76f51] [&::-webkit-details-marker]:hidden">
                                    <span>{{ $item['question'] }}</span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="mt-1 h-5 w-5 shrink-0 text-[#e76f51] transition-transform group-open:rotate-45" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                </summary>
                                <p class="max-w-4xl pb-5 pr-8 text-sm leading-7 text-[#607985]">{{ $item['answer'] }}</p>
                            </details>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <section class="border border-[#dbe3e5] bg-[#f1f6f4] p-7 sm:p-9">
                <h2 class="font-serif text-3xl tracking-tight text-[#173042]">{{ __('public_pages.faq.still_need_help') }}</h2>
                <p class="mt-3 max-w-2xl text-sm leading-7 text-[#607985]">{{ __('messages.contact_intro') }}</p>
                <a href="{{ route('contact') }}" class="mt-5 inline-flex items-center gap-3 border border-[#e76f51] bg-[#e76f51] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#d95f42]">
                    {{ __('public_pages.faq.contact_action') }} <span aria-hidden="true">&rarr;</span>
                </a>
            </section>
        </div>
    </main>
    @unless ($isAccountUser)
        <x-site-footer />
    @endunless
</x-dynamic-component>
