<x-account-shell :title="$package->title.' | TravelConnect'">
    @php($coverImage = $package->images->firstWhere('is_primary', true)?->publicUrl() ?? $package->images->first()?->publicUrl())
    <main class="mx-auto grid max-w-7xl gap-7 px-5 py-8 text-[#173042] sm:px-8 lg:px-10">
        <a href="{{ route('account.packages.index', ['lang' => app()->getLocale()]) }}" class="w-fit text-sm font-bold text-[#e76f51] hover:underline">← {{ __('messages.back_to_packages') }}</a>

        <section class="grid gap-7 lg:grid-cols-[minmax(0,1.6fr)_minmax(19rem,.8fr)]">
            <div class="grid content-start gap-6">
                <div class="overflow-hidden border border-[#e7eceb] bg-white">
                    @if ($coverImage)
                        <img src="{{ $coverImage }}" alt="{{ $package->title }}" class="aspect-[16/9] w-full object-cover">
                    @else
                        <div class="flex aspect-[16/9] items-center justify-center bg-gradient-to-br from-[#173042] to-[#426779] px-6 text-center font-serif text-3xl text-white">{{ $package->destination }}</div>
                    @endif
                </div>

                <article class="grid gap-5 border border-[#e7eceb] bg-white p-6 sm:p-8">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[.16em] text-[#e76f51]">{{ $package->destination }}</p>
                        <h1 class="mt-2 font-serif text-3xl sm:text-4xl">{{ $package->title }}</h1>
                        <p class="mt-3 text-sm text-[#607985]">{{ $package->duration_days ? trans_choice('messages.duration_days_label', $package->duration_days, ['count' => $package->duration_days]) : __('messages.flexible_duration') }}</p>
                    </div>
                    <div class="border-t border-[#e7eceb] pt-5">
                        <h2 class="text-lg font-bold">{{ __('messages.description') }}</h2>
                        <p class="mt-3 whitespace-pre-line text-sm leading-7 text-[#607985]">{{ $package->description }}</p>
                    </div>
                    <div class="border-t border-[#e7eceb] pt-5">
                        <h2 class="text-lg font-bold">{{ __('messages.published_by') }}</h2>
                        <p class="mt-2 font-semibold">{{ $package->agency->company_name }}</p>
                        <a href="{{ route('agency.show', ['slug' => \Illuminate\Support\Str::slug($package->agency->company_name), 'lang' => app()->getLocale()]) }}" class="mt-2 inline-flex text-sm font-bold text-[#e76f51] hover:underline">{{ __('messages.view_agency_profile') }}</a>
                    </div>
                </article>
            </div>

            <aside class="grid content-start gap-5">
                <section class="grid gap-5 border border-[#e7eceb] bg-white p-6">
                    <div>
                        <p class="text-2xl font-bold">{{ __('messages.from_price_per_traveler', ['price' => number_format((float) $package->price_from, 2)]) }}</p>
                    </div>
                    <div class="border-t border-[#e7eceb] pt-4">
                        <h2 class="font-bold">{{ __('messages.upcoming_departures') }}</h2>
                        @if ($package->availabilities->isNotEmpty())
                            <ul class="mt-3 grid gap-3">
                                @foreach ($package->availabilities as $availability)
                                    <li class="flex items-center justify-between gap-3 border border-[#e7eceb] px-4 py-3 text-sm">
                                        <span class="font-semibold">{{ $availability->departure_date->translatedFormat('d M Y') }}</span>
                                        <span class="text-[#607985]">{{ __('messages.capacity') }}: {{ $availability->capacity }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <button type="button" data-booking-modal-open aria-haspopup="dialog" aria-controls="package-booking-{{ $package->id }}-detail" class="mt-5 inline-flex min-h-12 w-full items-center justify-center bg-[#e76f51] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#d95f42]">{{ __('messages.book_this_package') }}</button>
                        @else
                            <p class="mt-3 text-sm leading-6 text-[#607985]">{{ __('messages.no_upcoming_departures_for_package') }}</p>
                        @endif
                    </div>
                </section>
            </aside>
        </section>
        <x-package-booking-dialog :package="$package" return-to="detail" />
    </main>
</x-account-shell>
