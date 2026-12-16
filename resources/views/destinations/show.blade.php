<x-public-layout :title="__('messages.destination_trips_title', ['destination' => $destination])" :description="__('messages.destination_trips_description', ['destination' => $destination])">
    <x-site-header />
    <main>
        <section class="border-b border-[#e7eceb] bg-[#f1f6f4]">
            <div class="mx-auto max-w-7xl px-6 py-14 lg:px-8 lg:py-20">
                <a href="{{ route('home') }}#destinations" class="text-sm font-bold text-[#607985] hover:text-[#e76f51]">{{ __('messages.back_to_destinations') }}</a>
                <p class="mt-8 text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.destination_trips_eyebrow') }}</p>
                <h1 class="mt-3 font-serif text-4xl tracking-tight text-[#173042] sm:text-5xl">{{ __('messages.destination_trips_heading', ['destination' => $destination]) }}</h1>
                <p class="mt-4 max-w-2xl leading-7 text-[#607985]">{{ __('messages.destination_trips_description', ['destination' => $destination]) }}</p>
                <p class="mt-5 text-sm font-bold text-[#173042]">{{ trans_choice('messages.destination_packages_count', $packages->total(), ['count' => $packages->total()]) }}</p>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-6 py-12 lg:px-8 lg:py-16" aria-label="{{ __('messages.destination_trips_heading', ['destination' => $destination]) }}">
            <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($packages as $package)
                    @php($packageImage = $package->images->firstWhere('is_primary', true)?->publicUrl() ?? $package->images->first()?->publicUrl())
                    <article class="flex min-w-0 flex-col overflow-hidden border border-[#e7eceb] bg-white">
                        @if ($packageImage)
                            <img src="{{ $packageImage }}" alt="{{ $package->images->firstWhere('is_primary', true)?->caption ?: $package->title }}" class="h-56 w-full object-cover" loading="lazy" decoding="async">
                        @else
                            <div class="flex h-56 items-center justify-center bg-gradient-to-br from-[#173042] to-[#386575]" aria-hidden="true">
                                <span class="font-serif text-2xl text-white">{{ $destination }}</span>
                            </div>
                        @endif
                        <div class="flex flex-1 flex-col p-5">
                            <p class="text-xs font-bold uppercase tracking-[.15em] text-[#e76f51]">{{ $package->agency->company_name }}</p>
                            <h2 class="mt-2 font-serif text-2xl text-[#173042]">{{ $package->title }}</h2>
                            <p class="mt-3 line-clamp-3 text-sm leading-6 text-[#607985]">{{ $package->summary }}</p>
                            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-[#e7eceb] pt-4 text-sm">
                                <span class="font-semibold text-[#607985]">{{ trans_choice('messages.duration_days_label', $package->duration_days, ['count' => $package->duration_days]) }}</span>
                                <span class="font-bold text-[#173042]">{{ __('messages.from_price_per_traveler', ['price' => number_format((float) $package->price_from, 2)]) }}</span>
                            </div>
                            <div class="mt-5 flex flex-wrap gap-4">
                                <a href="{{ auth()->user()?->isTraveler()
                                    ? route('account.packages.show', ['package' => $package->id, 'lang' => app()->getLocale()])
                                    : route('packages.show', ['package' => $package->id, 'lang' => app()->getLocale()]) }}" class="inline-flex w-fit items-center gap-2 text-sm font-bold text-[#173042] hover:text-[#e76f51]">
                                    {{ __('messages.view_package_details') }}
                                    <span aria-hidden="true">→</span>
                                </a>
                                <a href="{{ route('agency.show', ['slug' => \Illuminate\Support\Str::slug($package->agency->company_name)]) }}#package-{{ $package->id }}" class="inline-flex w-fit items-center gap-2 text-sm font-semibold text-[#607985] hover:text-[#e76f51]">
                                    {{ __('messages.view_agency_profile') }}
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($packages->hasPages())
                <div class="mt-10">{{ $packages->links() }}</div>
            @endif
        </section>
    </main>
    <x-site-footer />
</x-public-layout>
