<x-account-shell :title="__('messages.travel_packages').' | TravelConnect'">
    <main class="mx-auto grid max-w-7xl gap-8 px-5 py-8 text-[#173042] sm:px-8 lg:px-10">
        <header class="grid gap-3 sm:flex sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.18em] text-[#e76f51]">{{ __('messages.travel_packages') }}</p>
                <h1 class="mt-2 font-serif text-4xl">{{ __('messages.travel_packages') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-[#607985]">{{ __('messages.package_catalog_intro') }}</p>
            </div>
            <p class="text-sm font-semibold text-[#607985]">{{ $packages->total() }} {{ __('messages.travel_packages') }}</p>
        </header>

        @if ($packages->isEmpty())
            <section class="grid justify-items-center gap-3 border border-[#e7eceb] bg-white px-6 py-16 text-center">
                <h2 class="font-serif text-2xl">{{ __('messages.no_packages_available') }}</h2>
                <p class="max-w-lg text-sm leading-6 text-[#607985]">{{ __('messages.package_catalog_intro') }}</p>
            </section>
        @else
            <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3" aria-label="{{ __('messages.travel_packages') }}">
                @foreach ($packages as $package)
                    @php($coverImage = $package->images->firstWhere('is_primary', true)?->publicUrl() ?? $package->images->first()?->publicUrl())
                    <article class="flex min-w-0 flex-col overflow-hidden border border-[#e7eceb] bg-white shadow-[0_12px_40px_rgba(23,48,66,.06)] transition hover:-translate-y-0.5 hover:shadow-[0_16px_45px_rgba(23,48,66,.12)]">
                        <a href="{{ route('account.packages.show', ['package' => $package->id, 'lang' => app()->getLocale()]) }}" class="group relative block aspect-[16/10] overflow-hidden bg-[#173042]">
                            @if ($coverImage)
                                <img src="{{ $coverImage }}" alt="{{ $package->title }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105" loading="lazy">
                            @else
                                <div class="flex h-full items-center justify-center bg-gradient-to-br from-[#173042] to-[#426779] px-6 text-center font-serif text-2xl text-white">{{ $package->destination }}</div>
                            @endif
                            <span class="absolute bottom-3 left-3 bg-white px-3 py-1.5 text-xs font-bold text-[#173042]">{{ $package->destination }}</span>
                        </a>
                        <div class="flex flex-1 flex-col p-5">
                            <p class="text-xs font-bold uppercase tracking-[.14em] text-[#e76f51]">{{ $package->agency->company_name }}</p>
                            <h2 class="mt-2 text-xl font-bold leading-snug">
                                <a href="{{ route('account.packages.show', ['package' => $package->id, 'lang' => app()->getLocale()]) }}" class="hover:text-[#e76f51] hover:underline">{{ $package->title }}</a>
                            </h2>
                            <p class="mt-2 text-sm leading-6 text-[#607985]">{{ $package->summary ?: $package->description }}</p>
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm">
                                <span class="font-semibold text-[#607985]">{{ $package->duration_days ? trans_choice('messages.duration_days_label', $package->duration_days, ['count' => $package->duration_days]) : __('messages.flexible_duration') }}</span>
                                <span class="font-bold text-[#173042]">{{ __('messages.from_price_per_traveler', ['price' => number_format((float) $package->price_from, 2)]) }}</span>
                            </div>
                            @if ($package->availabilities->isNotEmpty())
                                <p class="mt-3 text-xs text-[#607985]">{{ __('messages.departure') }}: {{ $package->availabilities->first()->departure_date->translatedFormat('d M Y') }}</p>
                            @else
                                <p class="mt-3 text-xs font-semibold text-[#607985]">{{ __('messages.no_upcoming_departures_for_package') }}</p>
                            @endif
                            <div class="mt-auto flex flex-wrap gap-3 pt-5">
                                <a href="{{ route('account.packages.show', ['package' => $package->id, 'lang' => app()->getLocale()]) }}" class="inline-flex min-h-11 flex-1 items-center justify-center border border-[#dbe3e5] px-4 py-2.5 text-sm font-bold text-[#173042] transition hover:border-[#173042]">{{ __('messages.view_package_details') }}</a>
                                @if ($package->availabilities->isNotEmpty())
                                    <button type="button" data-booking-modal-open aria-haspopup="dialog" aria-controls="package-booking-{{ $package->id }}-catalog" class="inline-flex min-h-11 flex-1 items-center justify-center bg-[#e76f51] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#d95f42]">{{ __('messages.book_this_package') }}</button>
                                @endif
                            </div>
                        </div>
                    </article>
                    <x-package-booking-dialog :package="$package" return-to="catalog" />
                @endforeach
            </section>

            @if ($packages->hasPages())
                <nav aria-label="{{ __('messages.travel_packages') }}">{{ $packages->links() }}</nav>
            @endif
        @endif
    </main>
</x-account-shell>
