{{ $heading }}

{{ __('messages.hello_name', ['name' => $booking->traveler->name]) }}
{{ $body }}

{{ __('messages.reference') }}: {{ $booking->booking_reference }}
{{ __('messages.package') }}: {{ $packageTitle }}
@if ($departureDate)
{{ __('messages.departure') }}: {{ $departureDate }}
@endif

{{ $action }}: {{ $bookingUrl }}
