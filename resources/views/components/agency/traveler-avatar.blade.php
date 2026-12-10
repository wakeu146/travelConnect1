@props(['traveler' => null, 'fallback' => null, 'size' => 'h-10 w-10', 'showPhoto' => true])

@php
    $travelerName = $traveler?->name ?? $fallback ?? __('messages.traveler');
@endphp

<span class="{{ $size }} flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#173042] text-sm font-bold text-white">
    @if ($showPhoto && $traveler?->profile_photo_path)
        <img src="{{ $traveler->profilePhotoUrl() }}" alt="{{ $travelerName }}" class="h-full w-full object-cover">
    @else
        <span aria-hidden="true">{{ str($travelerName)->substr(0, 1)->upper() }}</span>
    @endif
</span>
