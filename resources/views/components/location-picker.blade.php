@props([
    'name',
    'label',
    'value' => null,
    'latitude' => null,
    'longitude' => null,
    'explanation' => null,
])

<div data-location-picker class="grid gap-2">
    <label for="location-{{ $name }}" class="text-sm font-semibold text-[#173042]">{{ $label }}</label>
    <input
        id="location-{{ $name }}"
        type="text"
        name="{{ $name }}"
        value="{{ old($name, $value ?? '') }}"
        maxlength="255"
        autocomplete="address-level2"
        placeholder="{{ __('messages.location_placeholder') }}"
        class="w-full border border-[#d7e0e1] bg-white px-4 py-3 text-sm text-[#173042] outline-none transition placeholder:text-[#9aadb2] focus:border-[#e76f51] focus:ring-2 focus:ring-[#e76f51]/15"
    >
    <p class="text-xs leading-5 text-[#607985]">{{ $explanation ?? __('messages.location_sharing_explanation') }}</p>
    <div class="grid gap-2 sm:flex sm:items-center">
        <button
            type="button"
            data-location-button
            data-location-captured-message="{{ __('messages.location_captured') }}"
            data-location-denied-message="{{ __('messages.location_permission_denied') }}"
            data-location-unavailable-message="{{ __('messages.location_unavailable') }}"
            data-location-secure-context-message="{{ __('messages.location_secure_context_required') }}"
            class="inline-flex min-h-10 items-center justify-center border border-[#d7e0e1] px-4 py-2 text-sm font-semibold text-[#173042] transition hover:border-[#e76f51] hover:text-[#e76f51] disabled:cursor-wait disabled:opacity-60"
        >
            {{ __('messages.use_current_location') }}
        </button>
        <p data-location-status class="text-xs leading-5 text-[#607985]" role="status" aria-live="polite"></p>
    </div>
    <input type="hidden" name="latitude" value="{{ old('latitude', $latitude ?? '') }}" data-location-latitude>
    <input type="hidden" name="longitude" value="{{ old('longitude', $longitude ?? '') }}" data-location-longitude>
</div>