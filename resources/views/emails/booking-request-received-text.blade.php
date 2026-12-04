{{ __('messages.booking_request_email_heading') }}

{{ __('messages.hello_name', ['name' => $booking->traveler->name]) }}
{{ __('messages.booking_request_email_body') }}

{{ __('messages.reference') }}: {{ $booking->booking_reference }}
{{ __('messages.package') }}: {{ $booking->package->title }}
{{ __('messages.departure') }}: {{ $booking->availability->departure_date->translatedFormat('d M Y') }}

{{ __('messages.booking_request_email_action') }}: {!! $bookingUrl !!}

{{ __('messages.booking_request_email_footer') }}
