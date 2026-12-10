@php
    $isAccountUser = auth()->user()?->isTraveler() || auth()->user()?->isAgencyOwner();
    $layoutComponent = $isAccountUser ? 'account-shell' : 'public-layout';
@endphp
<x-dynamic-component :component="$layoutComponent" :title="$seoTitle" :description="$seoDescription">
    @unless ($isAccountUser)
        <x-site-header />
    @endunless
    <main class="mx-auto w-full max-w-5xl px-6 py-16 lg:px-8 lg:py-24">
        <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">TravelConnect</p>
        <h1 class="mt-4 font-serif text-5xl tracking-tight text-[#173042]">{{ $pageTitle }}</h1>
        <p class="mt-6 max-w-3xl text-lg leading-8 text-[#607985]">{{ $pageIntro }}</p>

        @if (! empty($pageSections ?? []))
            <p class="mt-5 text-xs font-semibold uppercase tracking-[.12em] text-[#607985]">{{ $pageLastUpdated ?? '' }}</p>
            <nav class="mt-8 border border-[#dbe3e5] bg-white p-6" aria-label="{{ __('public_pages.section_navigation') }}">
                <h2 class="text-sm font-bold text-[#173042]">{{ __('public_pages.section_navigation') }}</h2>
                <ol class="mt-4 grid gap-2 text-sm sm:grid-cols-2">
                    @foreach ($pageSections as $section)
                        <li><a href="#policy-section-{{ $loop->iteration }}" class="text-[#b94d35] underline decoration-[#e76f51] underline-offset-4 hover:text-[#173042]">{{ $section['heading'] }}</a></li>
                    @endforeach
                </ol>
            </nav>
            <div class="mt-10">
                @foreach ($pageSections as $section)
                    <section id="policy-section-{{ $loop->iteration }}" class="scroll-mt-8 border-t border-[#e7eceb] py-8">
                        <h2 class="font-serif text-2xl tracking-tight text-[#173042]">{{ $section['heading'] }}</h2>
                        <p class="mt-4 text-base leading-8 text-[#526b76]">{{ $section['body'] }}</p>
                        @if (! empty($section['items'] ?? []))
                            <ul class="mt-4 grid list-disc gap-3 pl-6 text-base leading-7 text-[#526b76]">
                                @foreach ($section['items'] as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endforeach
            </div>
        @else
            <div class="mt-12 border-t border-[#e7eceb] pt-8 text-base leading-8 text-[#607985]">
                <p>{{ $pageBody }}</p>
            </div>
        @endif
    </main>
    @unless ($isAccountUser)
        <x-site-footer />
    @endunless
</x-dynamic-component>