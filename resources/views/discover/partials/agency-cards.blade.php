@php($isCarousel = $isCarousel ?? false)
@foreach ($agencies as $agency)
    @if ($isCarousel)
        <div class="w-full shrink-0 px-2 md:w-auto md:px-0">
    @endif
    <x-agency-card
        :name="$agency->company_name"
        :saved="in_array((int) $agency->id, $savedAgencyIds, true)"
        :countries="$isCarousel ? [] : $agency->countries->pluck('name')->all()"
        :location="$agency->address"
        :image="$agency->logoUrl() ?? $agency->coverImageUrl()"
        :alt="$agency->company_name"
        :description="$agency->description"
        :services="$isCarousel ? [] : $agency->services->pluck('name')->sort()->values()->all()"
        :rating="$agency->published_reviews_count > 0 ? number_format((float) $agency->published_rating, 1) : '—'"
        :review-count="$agency->published_reviews_count"
        :trust-score="$isCarousel ? null : $agency->trust_score"
        :compact="$isCarousel"
        use-real-image="true"
    />
    @if ($isCarousel)
        </div>
    @endif
@endforeach
