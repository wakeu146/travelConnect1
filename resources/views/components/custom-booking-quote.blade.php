@props(['booking'])

@php
    $quote = $booking->quote_snapshot;
@endphp

@if ($booking->booking_type === 'custom' && is_array($quote) && $quote !== [])
    <section data-custom-booking-quote class="grid gap-4 border-t border-[#e7eceb] pt-6">
        <h2 class="font-bold">{{ __('messages.custom_requests.proposal') }}</h2>
        <dl class="grid gap-4 sm:grid-cols-2">
            @if (! empty($quote['price_breakdown']))
                <div>
                    <dt class="text-xs font-semibold text-[#607985]">{{ __('messages.custom_requests.price_breakdown') }}</dt>
                    <dd class="mt-1">
                        <ul class="grid gap-1 text-sm">
                            @foreach ($quote['price_breakdown'] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </dd>
                </div>
            @endif
            @if (! empty($quote['services_included']))
                <div>
                    <dt class="text-xs font-semibold text-[#607985]">{{ __('messages.custom_requests.services_included') }}</dt>
                    <dd class="mt-1 text-sm">{{ collect($quote['services_included'])->join(', ') }}</dd>
                </div>
            @endif
            @if (array_key_exists('services_excluded', $quote))
                <div>
                    <dt class="text-xs font-semibold text-[#607985]">{{ __('messages.custom_requests.services_excluded') }}</dt>
                    <dd class="mt-1 text-sm">{{ collect($quote['services_excluded'])->join(', ') ?: __('messages.custom_requests.none_listed') }}</dd>
                </div>
            @endif
            @if (! empty($quote['estimated_timeline']))
                <div>
                    <dt class="text-xs font-semibold text-[#607985]">{{ __('messages.custom_requests.estimated_timeline') }}</dt>
                    <dd class="mt-1 text-sm">{{ $quote['estimated_timeline'] }}</dd>
                </div>
            @endif
            @if (! empty($quote['valid_until']))
                <div>
                    <dt class="text-xs font-semibold text-[#607985]">{{ __('messages.custom_requests.quote_valid_until') }}</dt>
                    <dd class="mt-1 text-sm">{{ \Illuminate\Support\Carbon::parse($quote['valid_until'])->translatedFormat('d M Y') }}</dd>
                </div>
            @endif
            @if (! empty($quote['itinerary']))
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold text-[#607985]">{{ __('messages.custom_requests.itinerary') }}</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm">{{ $quote['itinerary'] }}</dd>
                </div>
            @endif
            @if (! empty($quote['message']))
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold text-[#607985]">{{ __('messages.custom_requests.agency_message') }}</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm">{{ $quote['message'] }}</dd>
                </div>
            @endif
            @if (! empty($quote['terms']))
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold text-[#607985]">{{ __('messages.custom_requests.terms') }}</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm">{{ $quote['terms'] }}</dd>
                </div>
            @endif
        </dl>
    </section>
@endif
