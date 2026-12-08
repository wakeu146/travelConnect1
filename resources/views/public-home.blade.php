<x-public-layout :title="__('messages.seo.home.title')" :description="__('messages.seo.home.description')">
    <x-site-header />
    <main>
        <section class="relative overflow-hidden bg-[#173042] text-white"><img src="{{ asset('images/destinations/new-york.jpg') }}" alt="New York City skyline" class="absolute inset-0 h-full w-full object-cover opacity-45"><div class="absolute inset-0 bg-[#173042]/75"></div><div class="relative mx-auto max-w-7xl px-6 py-28 lg:px-8 lg:py-36"><p class="text-xs font-bold uppercase tracking-[.25em] text-[#f6c9bb]">{{ __('messages.trusted_travel_connections') }}</p><h1 class="mt-5 max-w-3xl font-serif text-5xl leading-tight sm:text-7xl">{{ __('messages.seo.home.heading') }}</h1><p class="mt-6 max-w-xl text-lg leading-8 text-white/75">{{ __('messages.public_home_intro') }}</p><a href="#destinations" class="mt-9 inline-flex rounded-xl bg-[#e76f51] px-6 py-3.5 text-sm font-bold text-white">{{ __('messages.explore_destinations') }} <span class="ml-3">→</span></a></div></section>
        <section id="destinations" class="mx-auto max-w-7xl px-6 py-16 lg:px-8 lg:py-24"><div class="max-w-2xl"><p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.popular_destinations') }}</p><h2 class="mt-3 font-serif text-4xl tracking-tight sm:text-5xl">{{ __('messages.where_travelers_are_going_next') }}</h2><p class="mt-4 leading-7 text-[#607985]">{{ __('messages.browse_places') }}</p></div><div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">@foreach ([['name' => 'Paris', 'country' => 'France', 'image' => 'paris.jpg'], ['name' => 'Santorini', 'country' => 'Greece', 'image' => 'santorini.jpg'], ['name' => 'Marrakesh', 'country' => 'Morocco', 'image' => 'marrakesh.jpg'], ['name' => 'Kyoto', 'country' => 'Japan', 'image' => 'kyoto.jpg'], ['name' => 'Bali', 'country' => 'Indonesia', 'image' => 'bali.jpg'], ['name' => 'New York', 'country' => 'United States', 'image' => 'new-york.jpg']] as $destination)<article class="group overflow-hidden border border-[#e7eceb] bg-white"><img src="{{ asset('images/destinations/'.$destination['image']) }}" alt="{{ $destination['name'] }}, {{ $destination['country'] }}" class="h-56 w-full object-cover transition duration-500 group-hover:scale-105"><div class="p-5"><p class="text-xs font-bold uppercase tracking-[.15em] text-[#e76f51]">{{ $destination['country'] }}</p><h3 class="mt-2 font-serif text-2xl">{{ $destination['name'] }}</h3></div></article>@endforeach</div></section>
        @if ($featuredAgencies->isNotEmpty())
            <section id="featured-agencies" aria-labelledby="featured-agencies-heading" class="border-y border-[#e7eceb] bg-white" data-carousel data-carousel-mobile-only data-carousel-dot-label="{{ __('messages.show_agency_group') }}">
                <div class="mx-auto max-w-7xl px-6 py-16 lg:px-8 lg:py-20">
                    <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                        <div class="max-w-2xl">
                            <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.cameroon_travel') }}</p>
                            <h2 id="featured-agencies-heading" class="mt-3 font-serif text-4xl tracking-tight sm:text-5xl">{{ __('messages.featured_agencies') }}</h2>
                            <p class="mt-4 leading-7 text-[#607985]">{{ __('messages.seo.home.description') }}</p>
                        </div>
                        <div class="flex items-center gap-2 md:hidden">
                            <button type="button" data-carousel-prev aria-label="{{ __('messages.previous_agencies') }}" class="flex h-10 w-10 items-center justify-center border border-[#cbd9d8] text-lg text-[#173042] hover:border-[#e76f51] hover:text-[#e76f51]">&larr;</button>
                            <button type="button" data-carousel-next aria-label="{{ __('messages.next_agencies') }}" class="flex h-10 w-10 items-center justify-center border border-[#cbd9d8] text-lg text-[#173042] hover:border-[#e76f51] hover:text-[#e76f51]">&rarr;</button>
                        </div>
                    </div>
                    <div class="mt-8 overflow-hidden md:overflow-visible">
                        <div data-carousel-track class="-mx-2 flex transition-transform duration-500 ease-out md:mx-0 md:grid md:grid-cols-2 md:gap-6 md:transition-none xl:grid-cols-3">
                            @include('discover.partials.agency-cards', ['agencies' => $featuredAgencies, 'savedAgencyIds' => [], 'isCarousel' => true])
                        </div>
                    </div>
                    <div class="mt-6 flex justify-center gap-2 md:hidden" data-carousel-dots></div>
                    <div class="mt-10 flex flex-col gap-5 border border-[#e7eceb] bg-[#f1f6f4] p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
                        <div class="max-w-2xl">
                            <h3 class="font-serif text-2xl text-[#173042]">{{ __('messages.home_more_agencies_heading') }}</h3>
                            <p class="mt-2 text-sm leading-6 text-[#607985]">{{ __('messages.home_more_agencies_description') }}</p>
                        </div>
                        <div class="flex shrink-0 flex-col gap-3 sm:flex-row">
                            <a href="{{ route('login') }}" class="inline-flex items-center justify-center border border-[#173042] px-5 py-3 text-sm font-bold text-[#173042] hover:border-[#e76f51] hover:text-[#e76f51]">{{ __('messages.view_more_agencies') }}</a>
                            <a href="{{ route('register.traveler') }}" class="inline-flex items-center justify-center border border-[#e76f51] bg-[#e76f51] px-5 py-3 text-sm font-bold text-white hover:bg-[#d95f42]">{{ __('messages.create_free_traveler_account') }}</a>
                        </div>
                    </div>
                </div>
            </section>
        @endif
        <section class="border-y border-[#e7eceb] bg-[#f1f6f4]"><div class="mx-auto grid max-w-7xl gap-10 px-6 py-16 lg:grid-cols-2 lg:px-8 lg:py-24"><div><p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.one_trusted_marketplace') }}</p><h2 class="mt-3 font-serif text-4xl tracking-tight">{{ __('messages.simpler_way_to_connect') }}</h2></div><p class="max-w-xl leading-8 text-[#607985]">{{ __('messages.public_home_info') }}</p></div></section>
    </main>
    <x-site-footer />
</x-public-layout>