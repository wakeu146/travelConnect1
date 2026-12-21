@props(['textClass' => 'text-xs font-semibold text-[#173042]'])

<span data-verified-badge {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap']) }}>
    <img src="{{ asset('images/verified-badge.png') }}" alt="" aria-hidden="true" class="h-5 w-5 shrink-0 object-contain">
    <span class="{{ $textClass }}">{{ __('messages.verified_agency_badge') }}</span>
</span>
