@php
    $packageImages = $package->images
        ->map(fn ($image): array => [
            'url' => $image->publicUrl(),
            'caption' => $image->caption,
        ])
        ->filter(fn (array $image): bool => filled($image['url']))
        ->values();
    $primaryImage = $package->images->firstWhere('is_primary', true);
    $heroImage = $primaryImage?->publicUrl() ?? $packageImages->first()['url'] ?? null;
    $agencySlug = \Illuminate\Support\Str::slug($package->agency->company_name);
    $openDepartures = $activeAvailabilities->filter(
        fn ($availability): bool => (int) ($capacitySnapshots->get($availability->id)['remaining_capacity'] ?? 0) > 0,
    );
@endphp

<x-public-layout
    :title="$package->title.' | TravelConnect'"
    :description="$package->summary"
    :image="$heroImage"
>
    <x-site-header />

    <main class="mx-auto w-full max-w-7xl flex-1 px-6 py-8 text-[#173042] lg:px-8 lg:py-12" data-package-detail>
        <nav class="text-sm text-[#607985]" aria-label="{{ __('messages.travel_packages') }}">
            <a href="{{ route('agency.show', ['slug' => $agencySlug, 'lang' => app()->getLocale()]) }}" class="font-semibold hover:text-[#e76f51]">{{ $package->agency->company_name }}</a>
            <span class="mx-2" aria-hidden="true">/</span>
            <span aria-current="page">{{ $package->title }}</span>
        </nav>

        <section class="mt-8 grid gap-8 lg:grid-cols-[minmax(0,1.35fr)_minmax(20rem,.65fr)]">
            <div class="min-w-0">
                <div class="relative aspect-[16/10] overflow-hidden border border-[#e7eceb] bg-[#173042]">
                    @if ($heroImage)
                        <img src="{{ $heroImage }}" alt="{{ $primaryImage?->caption ?: $package->title }}" class="h-full w-full object-cover">
                    @else
                        <div class="flex h-full items-center justify-center bg-gradient-to-br from-[#173042] to-[#386575] px-6 text-center">
                            <span class="font-serif text-3xl text-white">{{ $package->destination }}</span>
                        </div>
                    @endif
                    <span class="absolute bottom-4 left-4 border border-white/40 bg-[#102936]/85 px-3 py-2 text-xs font-bold uppercase tracking-[.14em] text-white">{{ $package->destination }}</span>
                </div>

                @if ($packageImages->count() > 1)
                    <div data-package-gallery class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($packageImages as $image)
                            @if ($image['url'] !== $heroImage)
                                <figure class="overflow-hidden border border-[#e7eceb] bg-white">
                                    <img src="{{ $image['url'] }}" alt="{{ $image['caption'] ?: $package->title }}" class="aspect-[4/3] w-full object-cover" loading="lazy" decoding="async">
                                    @if ($image['caption'])
                                        <figcaption class="border-t border-[#e7eceb] px-3 py-2 text-xs text-[#607985]">{{ $image['caption'] }}</figcaption>
                                    @endif
                                </figure>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            <aside class="border border-[#e7eceb] bg-white p-5 shadow-sm sm:p-7">
                <p class="text-xs font-bold uppercase tracking-[.18em] text-[#e76f51]">{{ __('messages.travel_packages') }}</p>
                <h1 class="mt-3 font-serif text-3xl leading-tight tracking-tight sm:text-4xl">{{ $package->title }}</h1>
                <p class="mt-4 text-sm leading-6 text-[#607985]">{{ $package->summary }}</p>

                <dl class="mt-6 grid grid-cols-2 gap-3 border-y border-[#e7eceb] py-4">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[.12em] text-[#607985]">{{ __('messages.destination') }}</dt>
                        <dd class="mt-1 font-semibold">{{ $package->destination }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[.12em] text-[#607985]">{{ __('messages.package_duration') }}</dt>
                        <dd class="mt-1 font-semibold">{{ $package->duration_days ? trans_choice('messages.duration_days_label', $package->duration_days, ['count' => $package->duration_days]) : __('messages.flexible_duration') }}</dd>
                    </div>
                </dl>

                <p class="mt-5 text-xs font-bold uppercase tracking-[.16em] text-[#607985]">{{ __('messages.price_from') }}</p>
                <p class="mt-1 text-3xl font-bold tabular-nums">{{ config('travelconnect.currency') }} {{ number_format((float) $package->price_from, 2) }}</p>

                <div class="mt-6 border-t border-[#e7eceb] pt-5">
                    <a href="{{ route('agency.show', ['slug' => $agencySlug, 'lang' => app()->getLocale()]) }}" class="flex items-center gap-3 text-sm font-semibold hover:text-[#e76f51]">
                        @if ($package->agency->logoUrl())
                            <img src="{{ $package->agency->logoUrl() }}" alt="{{ $package->agency->company_name }}" class="h-11 w-11 border border-[#e7eceb] object-cover">
                        @else
                            <span class="flex h-11 w-11 items-center justify-center border border-[#e7eceb] bg-[#f1f6f4] font-bold" aria-hidden="true">{{ str($package->agency->company_name)->substr(0, 1)->upper() }}</span>
                        @endif
                        <span>
                            <span class="block text-xs font-medium text-[#607985]">{{ __('messages.agency') }}</span>
                            <span class="mt-1 block">{{ $package->agency->company_name }}</span>
                        </span>
                    </a>
                </div>

                <div class="mt-6 border-t border-[#e7eceb] pt-5">
                    <h2 class="text-sm font-bold">{{ __('messages.upcoming_departures') }}</h2>
                    @if ($activeAvailabilities->isEmpty())
                        <p class="mt-3 border border-dashed border-[#cbd9d8] p-3 text-sm leading-6 text-[#607985]">{{ __('messages.no_upcoming_departures_for_package') }}</p>
                    @else
                        <ul class="mt-3 grid gap-2">
                            @foreach ($activeAvailabilities as $availability)
                                @php($capacitySnapshot = $capacitySnapshots->get($availability->id))
                                <li data-package-departure="{{ $availability->id }}" class="flex items-center justify-between gap-3 border border-[#e7eceb] p-3">
                                    <time datetime="{{ $availability->departure_date->toDateString() }}" class="text-sm font-semibold">{{ $availability->departure_date->translatedFormat('d M Y') }}</time>
                                    @if ($capacitySnapshot['remaining_capacity'] > 0)
                                        <span class="text-xs font-bold text-[#247b5d]">{{ __('messages.seats_left', ['count' => $capacitySnapshot['remaining_capacity']]) }}</span>
                                    @else
                                        <span class="text-xs font-bold text-[#b42318]">{{ __('messages.package_sold_out') }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                @if ($openDepartures->isNotEmpty() && auth()->user()?->isTraveler())
                    <a href="{{ route('bookings.create', ['package' => $package->id, 'lang' => app()->getLocale()]) }}" class="mt-6 inline-flex min-h-12 w-full items-center justify-center border border-[#e76f51] bg-[#e76f51] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#d95f42]">
                        {{ __('messages.book_this_package') }}
                    </a>
                @elseif ($openDepartures->isNotEmpty() && ! auth()->check())
                    <a href="{{ route('login', ['lang' => app()->getLocale()]) }}" class="mt-6 inline-flex min-h-12 w-full items-center justify-center border border-[#e76f51] bg-[#e76f51] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#d95f42]">
                        {{ __('messages.book_this_package') }}
                    </a>
                @endif
            </aside>
        </section>

        <section class="mt-10 max-w-4xl border-t border-[#e7eceb] pt-8" aria-labelledby="package-description-heading">
            <h2 id="package-description-heading" class="font-serif text-2xl tracking-tight sm:text-3xl">{{ __('messages.description') }}</h2>
            <p class="mt-4 whitespace-pre-line text-sm leading-7 text-[#607985]">{{ $package->description ?: $package->summary }}</p>
        </section>
    </main>

    <x-site-footer />
</x-public-layout>
