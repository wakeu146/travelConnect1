<section class="mt-14 border-t border-[#e7eceb] pt-12" aria-labelledby="agency-packages-heading">
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.18em] text-[#e76f51]">{{ __('messages.travel_packages') }}</p>
            <h2 id="agency-packages-heading" class="mt-3 font-serif text-3xl tracking-tight sm:text-4xl">{{ __('messages.packages_from_agency') }}</h2>
        </div>
        @if ($packages->isNotEmpty())
            <span class="text-xs font-semibold uppercase tracking-[.14em] text-[#607985]">{{ $packages->count() }} {{ __('messages.travel_packages') }}</span>
        @endif
    </div>

    @if ($packages->isNotEmpty())
        <div class="mt-7 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($packages as $package)
                @php($coverImage = $package->images->firstWhere('is_primary', true)?->publicUrl() ?? $package->images->first()?->publicUrl())
                <article id="package-{{ $package->id }}" class="dashboard-panel group flex min-w-0 flex-col overflow-hidden border-[#e7eceb] bg-white transition hover:-translate-y-0.5 hover:shadow-lg">
                    <div class="relative aspect-[16/10] overflow-hidden bg-[#173042]">
                        @if ($coverImage)
                            <img src="{{ $coverImage }}" alt="{{ $package->title }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        @else
                            <div class="flex h-full items-center justify-center text-white/75"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" class="h-10 w-10" aria-hidden="true"><path d="M4 7.5 12 3l8 4.5-8 4.5-8-4.5Zm0 9 8 4.5 8-4.5M4 7.5V16l8 4.5V12"/></svg></div>
                        @endif
                    </div>
                    <div class="flex flex-1 flex-col p-5">
                        <p class="text-xs font-bold uppercase tracking-[.14em] text-[#e76f51]">{{ $package->destination }}</p>
                        <h3 class="mt-2 text-lg font-bold">{{ $package->title }}</h3>
                        <p class="mt-2 line-clamp-3 text-sm leading-6 text-[#607985]">{{ $package->summary }}</p>
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-[#e7eceb] pt-4 text-sm">
                            <span class="font-semibold text-[#607985]">{{ $package->duration_days ? trans_choice('messages.duration_days_label', $package->duration_days, ['count' => $package->duration_days]) : __('messages.flexible_duration') }}</span>
                            <span class="font-bold text-[#173042]">{{ __('messages.from_price_per_traveler', ['price' => number_format((float) $package->price_from, 2)]) }}</span>
                        </div>

                        <a href="{{ auth()->user()?->isTraveler()
                            ? route('account.packages.show', ['package' => $package->id, 'lang' => app()->getLocale()])
                            : route('packages.show', ['package' => $package->id, 'lang' => app()->getLocale()]) }}" class="mt-4 inline-flex w-fit text-sm font-bold text-[#173042] underline underline-offset-4 hover:text-[#e76f51]">
                            {{ __('messages.view_package_details') }}
                        </a>

                        @if (auth()->user()?->isTraveler() && $package->availabilities->isNotEmpty())
                            <button type="button" data-booking-modal-open aria-haspopup="dialog" aria-controls="package-booking-{{ $package->id }}-agency" class="mt-5 inline-flex w-full items-center justify-center bg-[#e76f51] px-4 py-3 text-sm font-bold text-white transition hover:bg-[#d95f42]">{{ __('messages.book_this_package') }}</button>
                        @elseif (auth()->user()?->isTraveler())
                            <p class="mt-5 rounded-lg bg-[#f1f6f4] px-3 py-2.5 text-center text-xs font-semibold text-[#607985]">{{ __('messages.no_upcoming_departures_for_package') }}</p>
                        @endif
                    </div>
                </article>

                @if (auth()->user()?->isTraveler())
                    <x-package-booking-dialog :package="$package" return-to="agency" />
                @endif
            @endforeach
        </div>
    @else
        <p class="mt-6 border border-dashed border-[#cbd9d8] p-8 text-sm leading-7 text-[#607985]">{{ __('messages.no_published_packages') }}</p>
    @endif

</section>
