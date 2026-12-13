@if ($packages->isNotEmpty())
    <section class="col-span-full grid gap-4" data-search-group="packages">
        <h2 class="text-lg font-bold text-[#173042]">{{ __('messages.packages') }}</h2>
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($packages as $package)
                @php($packageImage = $package->images->firstWhere('is_primary', true)?->publicUrl() ?? $package->images->first()?->publicUrl())
                <a href="{{ route('agency.show', ['slug' => \Illuminate\Support\Str::slug($package->agency->company_name), 'lang' => app()->getLocale()]) }}#package-{{ $package->id }}" class="group overflow-hidden border border-[#dbe3e5] bg-white shadow-[0_12px_40px_rgba(23,48,66,.06)] transition hover:shadow-[0_16px_45px_rgba(23,48,66,.12)]">
                    @if ($packageImage)
                        <img src="{{ $packageImage }}" alt="{{ $package->title }}" class="h-48 w-full object-cover" loading="lazy">
                    @else
                        <div class="flex h-48 items-center justify-center bg-[#edf4f3] font-serif text-3xl text-[#55707c]">{{ $package->destination }}</div>
                    @endif
                    <div class="grid gap-2 p-5">
                        <h3 class="text-lg font-semibold text-[#173042] group-hover:text-[#e76f51]">{{ $package->title }}</h3>
                        <p class="text-sm text-[#607985]">{{ $package->destination }} · {{ $package->agency->company_name }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endif

@if ($agencies->isNotEmpty())
    <section class="col-span-full grid gap-4" data-search-group="agencies">
        <h2 class="text-lg font-bold text-[#173042]">{{ __('messages.discover_agencies') }}</h2>
        <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
            @include('discover.partials.agency-cards', ['agencies' => $agencies, 'savedAgencyIds' => $savedAgencyIds])
        </div>
    </section>
@endif
