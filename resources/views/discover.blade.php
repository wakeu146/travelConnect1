<x-account-shell title="{{ __('messages.travel_agency_directory') }} | TravelConnect">

    <main data-discover-page>
        <section data-discover-hero class="border-b border-[#dbe3e5] bg-[#f1f6f4]">
            <div class="mx-auto max-w-7xl px-6 pb-12 pt-14 lg:px-8 lg:pb-16 lg:pt-20">
                <div class="max-w-3xl">
                    <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.all_agencies') }}</p>
                    <h1 class="mt-4 font-serif text-5xl leading-[1.05] tracking-tight text-[#173042] sm:text-6xl">{{ __('messages.find_agency_you_can_trust') }}</h1>
                    <p class="mt-5 max-w-2xl text-base leading-7 text-[#607985]">{{ __('messages.compare_verified_travel_experts') }}</p>
                </div>

            </div>
        </section>

        <section class="mx-auto max-w-7xl px-6 py-12 lg:px-8 lg:py-16">
            <div class="flex flex-col justify-between gap-4 border-b border-[#dbe3e5] pb-6 sm:flex-row sm:items-center">
                <div>
                    <p data-discover-heading class="text-sm font-semibold text-[#173042]">{{ $searchResults ? __('messages.agency_search_results', ['query' => $searchTerm, 'count' => $searchResultCount]) : __('messages.all_agencies') }}</p>
                    <p class="mt-1 text-sm text-[#607985]">{{ __('messages.compare_verified_travel_experts') }}</p>
                </div>
            </div>

            <div data-search-filter-bar="discover" role="group" aria-label="{{ __('messages.search_filter_label') }}" class="mt-6 {{ $searchResults ? '' : 'hidden' }} flex flex-wrap gap-2">
                <button type="button" data-search-filter="all" aria-pressed="{{ $searchType === 'all' ? 'true' : 'false' }}" class="border px-4 py-2 text-sm font-semibold {{ $searchType === 'all' ? 'border-[#173042] bg-[#173042] text-white' : 'border-[#dbe3e5] bg-white text-[#607985]' }}">{{ __('messages.search_filter_all') }}</button>
                <button type="button" data-search-filter="agencies" aria-pressed="{{ $searchType === 'agencies' ? 'true' : 'false' }}" class="border px-4 py-2 text-sm font-semibold {{ $searchType === 'agencies' ? 'border-[#173042] bg-[#173042] text-white' : 'border-[#dbe3e5] bg-white text-[#607985]' }}">{{ __('messages.search_filter_agencies') }}</button>
                <button type="button" data-search-filter="packages" aria-pressed="{{ $searchType === 'packages' ? 'true' : 'false' }}" class="border px-4 py-2 text-sm font-semibold {{ $searchType === 'packages' ? 'border-[#173042] bg-[#173042] text-white' : 'border-[#dbe3e5] bg-white text-[#607985]' }}">{{ __('messages.search_filter_packages') }}</button>
            </div>

            <div data-discover-grid class="mt-8 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                @if ($searchResults)
                    @if ($searchResultCount === 0)
                        <div class="dashboard-panel col-span-full border-dashed border-[#cbd9d8] bg-transparent p-12 text-center">
                            <p class="font-bold">{{ __('messages.agency_search_no_results', ['query' => $searchTerm]) }}</p>
                        </div>
                    @else
                        @include('discover.partials.search-results', ['agencies' => $agencies, 'packages' => $packages, 'savedAgencyIds' => $savedAgencyIds])
                    @endif
                @elseif ($agencies->isEmpty())
                    <div class="dashboard-panel col-span-full border-dashed border-[#cbd9d8] bg-transparent p-12 text-center">
                        <p class="font-bold">{{ __('messages.no_agencies_available') }}</p>
                    </div>
                @else
                    @include('discover.partials.agency-cards', ['agencies' => $agencies, 'savedAgencyIds' => $savedAgencyIds])
                @endif
            </div>

            @if (! $searchResults && $agencies->hasPages())
                <div data-discover-pagination class="mt-8">{{ $agencies->onEachSide(1)->links() }}</div>
            @endif

        </section>

        <nav class="mx-auto max-w-7xl border-t border-[#dbe3e5] px-6 py-6 lg:px-8" aria-label="{{ __('messages.help_faq') }}">
            <div class="flex flex-wrap gap-x-6 gap-y-3 text-sm text-[#607985]">
                <a href="{{ route('privacy') }}" class="hover:text-[#e76f51]">{{ __('messages.privacy_policy') }}</a>
                <a href="{{ route('terms') }}" class="hover:text-[#e76f51]">{{ __('messages.terms_of_use') }}</a>
                <a href="{{ route('accessibility') }}" class="hover:text-[#e76f51]">{{ __('messages.accessibility') }}</a>
                <a href="{{ route('how-it-works') }}" class="hover:text-[#e76f51]">{{ __('messages.how_it_works') }}</a>
                <a href="{{ route('for-agencies') }}" class="hover:text-[#e76f51]">{{ __('messages.for_agencies') }}</a>
            </div>
        </nav>

    </main>

</x-account-shell>
