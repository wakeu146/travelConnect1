<x-agency-shell>
    <div class="mx-auto max-w-6xl">
        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.travel_packages') }}</p>
                <h1 class="mt-3 font-serif text-4xl tracking-tight">{{ __('messages.manage_travel_packages') }}</h1>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('agency.dashboard', ['lang' => app()->getLocale()]) }}" class="inline-flex items-center justify-center border border-[#dbe3e5] px-4 py-2.5 text-sm font-semibold text-[#173042] hover:border-[#e76f51] hover:text-[#e76f51]">{{ __('messages.back_to_dashboard') }}</a>
                <a href="{{ route('agency.packages.create', ['lang' => app()->getLocale()]) }}" class="inline-flex items-center justify-center bg-[#e76f51] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#d95f42]">{{ __('messages.create_package') }}</a>
            </div>
        </div>

            @if (session('status'))
                <div class="agency-panel mb-6 border px-4 py-3 text-sm font-medium shadow-sm">
                    {{ session('status') }}
                </div>
            @endif

            <div class="agency-panel mb-6 border p-4 shadow-sm">
                <form method="GET" action="{{ route('agency.packages.index', ['lang' => app()->getLocale()]) }}" class="flex flex-col gap-3 lg:flex-row lg:items-end">
                    <div class="flex-1">
                        <label for="package-search" class="block text-xs font-bold uppercase tracking-[.18em] text-[#607985]">{{ __('messages.search_packages') }}</label>
                        <input id="package-search" name="search" type="search" value="{{ $search ?? '' }}" placeholder="{{ __('messages.search_packages') }}" class="mt-2 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm outline-none focus:border-[#e76f51]">
                    </div>
                    <div class="lg:w-56">
                        <label for="package-status" class="block text-xs font-bold uppercase tracking-[.18em] text-[#607985]">{{ __('messages.status') }}</label>
                        <select id="package-status" name="status" class="mt-2 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm outline-none focus:border-[#e76f51]">
                            <option value="">{{ __('messages.all_statuses') }}</option>
                            <option value="draft" {{ ($status ?? '') === 'draft' ? 'selected' : '' }}>{{ __('messages.draft') }}</option>
                            <option value="published" {{ ($status ?? '') === 'published' ? 'selected' : '' }}>{{ __('messages.published') }}</option>
                            <option value="archived" {{ ($status ?? '') === 'archived' ? 'selected' : '' }}>{{ __('messages.archived') }}</option>
                        </select>
                    </div>
                    <div class="flex gap-3">
                        <button type="submit" class="inline-flex items-center justify-center bg-[#e76f51] px-4 py-3 text-sm font-bold text-white hover:bg-[#d95f42]">{{ __('messages.search') }}</button>
                        @if (($search ?? '') !== '' || ($status ?? '') !== '')
                            <a href="{{ route('agency.packages.index', ['lang' => app()->getLocale()]) }}" class="inline-flex items-center justify-center border border-[#dbe3e5] px-4 py-3 text-sm font-semibold text-[#173042] hover:border-[#e76f51] hover:text-[#e76f51]">{{ __('messages.clear_filters') }}</a>
                        @endif
                    </div>
                </form>
            </div>

            @php
                $packageStatusFilters = [
                    '' => ['label' => __('messages.all_statuses'), 'count' => $totalPackageCount],
                    'published' => ['label' => __('messages.published'), 'count' => $statusCounts->get('published', 0)],
                    'draft' => ['label' => __('messages.draft'), 'count' => $statusCounts->get('draft', 0)],
                    'archived' => ['label' => __('messages.archived'), 'count' => $statusCounts->get('archived', 0)],
                ];
            @endphp
            <nav class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-4" aria-label="{{ __('messages.package_status_filters') }}" data-package-status-filters>
                @foreach ($packageStatusFilters as $filterStatus => $filter)
                    @php
                        $filterUrl = route('agency.packages.index', array_filter([
                            'lang' => app()->getLocale(),
                            'search' => $search !== '' ? $search : null,
                            'status' => $filterStatus !== '' ? $filterStatus : null,
                        ], fn ($value): bool => $value !== null && $value !== ''));
                        $isStatusSelected = $status === $filterStatus;
                    @endphp
                    <a href="{{ $filterUrl }}" data-package-status-filter="{{ $filterStatus === '' ? 'all' : $filterStatus }}" @if ($isStatusSelected) aria-current="page" @endif class="agency-panel flex items-center justify-between gap-3 border p-4 text-sm font-semibold transition hover:border-[#e76f51] {{ $isStatusSelected ? 'border-[#e76f51] text-[#e76f51]' : 'agency-text-primary' }}">
                        <span>{{ $filter['label'] }}</span>
                        <span class="tabular-nums" data-package-status-count="{{ $filterStatus === '' ? 'all' : $filterStatus }}">{{ $filter['count'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="space-y-4">
                @forelse ($packages as $package)
                    @php
                        $formattedPrice = config('travelconnect.currency').' '.number_format((float) $package->price_from, 2);
                        $packageStatus = $package->status->value ?? $package->status;
                        $readinessPercent = $package->images_count > 0 ? 100 : 0;
                        $packageCapacity = $packageCapacities->get($package->id);
                        $coverImage = $package->images->firstWhere('is_primary', true)?->publicUrl()
                            ?? $package->images->first()?->publicUrl();
                    @endphp
                    <article data-package-card="{{ $package->id }}" class="agency-panel overflow-hidden border shadow-sm">
                        <div class="grid lg:grid-cols-[18rem_minmax(0,1fr)]">
                            <div data-package-cover class="aspect-[16/10] bg-[#e7eceb] lg:aspect-auto">
                                @if ($coverImage)
                                    <img src="{{ $coverImage }}" alt="{{ $package->title }}" class="h-full w-full object-cover" loading="lazy">
                                @else
                                    <div class="flex h-full min-h-48 items-center justify-center px-6 text-center text-sm font-semibold text-[#607985]">{{ __('messages.no_cover_uploaded') }}</div>
                                @endif
                            </div>
                            <div class="min-w-0 p-5 sm:p-6">
                                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold uppercase tracking-[.18em] text-[#e76f51]">{{ $package->destination }}</p>
                                        <h2 class="mt-2 text-2xl font-bold">{{ $package->title }}</h2>
                                        <p class="mt-2 text-sm leading-6 text-[#607985]">{{ $package->summary }}</p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-2">
                                        <x-agency.status-badge :label="__('messages.'.$packageStatus)" :tone="$packageStatus === 'published' ? 'success' : ($packageStatus === 'archived' ? 'neutral' : 'warning')" />
                                        <a href="{{ route('agency.packages.edit', ['package' => $package->id, 'lang' => app()->getLocale()]) }}" class="inline-flex items-center justify-center border border-[#dbe3e5] px-3 py-2 text-sm font-semibold text-[#173042] hover:border-[#e76f51] hover:text-[#e76f51]">{{ __('messages.edit') }}</a>
                                        <form method="POST" action="{{ route('agency.packages.destroy', ['package' => $package->id, 'lang' => app()->getLocale()]) }}" onsubmit='return confirm(@json(__('messages.delete_package_confirm')))' class="m-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" data-package-delete-icon class="delete-icon-button" aria-label="{{ __('messages.delete_package_action') }}" title="{{ __('messages.delete_package_action') }}">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M5 7l1 14h12l1-14M9 7V4h6v3"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <div class="mt-5 flex flex-wrap gap-3 border-y agency-divider py-3 text-sm">
                                    <span class="font-semibold">{{ $package->duration_days ? __('messages.duration_days_label', ['count' => $package->duration_days]) : __('messages.flexible_duration') }}</span>
                                    <span class="agency-text-subtle">{{ __('messages.from_price_amount', ['amount' => $formattedPrice]) }}</span>
                                </div>
                                <div class="mt-5 grid gap-4 sm:grid-cols-3">
                                    <div class="agency-panel-muted border border-[#e7eceb] p-3"><p class="agency-text-subtle text-xs">{{ __('messages.upcoming_departures') }}</p><p class="agency-text-primary mt-1 text-lg font-bold tabular-nums">{{ $package->upcoming_departures_count }}</p></div>
                                    <div class="agency-panel-muted border border-[#e7eceb] p-3"><p class="agency-text-subtle text-xs">{{ __('messages.bookings') }}</p><p class="agency-text-primary mt-1 text-lg font-bold tabular-nums">{{ $package->bookings_count }}</p></div>
                                    <div class="agency-panel-muted border border-[#e7eceb] p-3"><p class="agency-text-subtle text-xs">{{ __('messages.images') }}</p><p class="agency-text-primary mt-1 text-lg font-bold tabular-nums">{{ $package->images_count }}</p></div>
                                </div>
                                <section data-package-capacity="{{ $package->id }}" class="agency-panel-muted mt-4 grid gap-3 border border-[#e7eceb] p-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center" aria-label="{{ __('messages.capacity') }}">
                                    @if ($package->upcoming_departures_count > 0)
                                        <div>
                                            <x-agency.progress :value="$packageCapacity['occupancy_percent']" :label="__('messages.occupancy')" />
                                            <p class="agency-text-subtle mt-2 text-xs" data-package-capacity-reserved>{{ __('messages.reserved_seats_of_capacity', ['reserved' => $packageCapacity['reserved_travelers'], 'capacity' => $packageCapacity['capacity']]) }}</p>
                                        </div>
                                        <p class="agency-text-primary text-sm font-semibold tabular-nums" data-package-capacity-remaining>{{ __('messages.seats_left', ['count' => $packageCapacity['remaining_capacity']]) }}</p>
                                    @else
                                        <p class="agency-text-subtle text-sm">{{ __('messages.no_upcoming_departures') }}</p>
                                    @endif
                                </section>
                                <div class="mt-5">
                                    <x-agency.progress :value="$readinessPercent" :label="__('messages.package_readiness')" />
                                    <p class="agency-text-subtle mt-2 text-xs">{{ $readinessPercent === 100 ? __('messages.package_ready') : __('messages.package_needs_work') }}</p>
                                </div>
                                <div class="mt-5 flex flex-wrap items-center gap-3 border-t agency-divider pt-4">
                                    <a href="{{ route('agency.availability.index', ['package_id' => $package->id, 'lang' => app()->getLocale()]) }}" class="agency-button-secondary border px-3 py-2 text-sm font-semibold">{{ __('messages.manage_departures') }}</a>
                                    <span class="agency-text-subtle text-xs">{{ __('messages.package_traveler_count', ['count' => (int) $package->travelers_booked]) }}</span>
                                </div>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="agency-empty-state border border-dashed p-8 text-center agency-text-subtle">
                        {{ $search !== '' || $status !== '' ? __('messages.no_matching_packages') : __('messages.no_packages_yet') }}
                    </div>
                @endforelse
            </div>

        @if ($packages->hasPages())
            <div class="mt-6 flex justify-center">
                {{ $packages->links() }}
            </div>
        @endif
    </div>
</x-agency-shell>
