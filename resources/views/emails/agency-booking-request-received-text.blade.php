{{ __('messages.agency_booking_request_email_heading') }}

{{ __('messages.hello_name', ['name' => $booking->agency->owner->name]) }}
{{ __('messages.agency_booking_request_email_body', ['traveler' => $booking->traveler->name, 'package' => $booking->package->title]) }}

{{ __('messages.reference') }}: {{ $booking->booking_reference }}
{{ __('messages.package') }}: {{ $booking->package->title }}
{{ __('messages.departure') }}: {{ $booking->availability->departure_date->translatedFormat('d M Y') }}
{{ __('messages.traveler_count_label') }}: {{ $booking->traveler_count }}

{{ __('messages.agency_booking_request_email_action') }}: {{ $bookingUrl }}

{{ __('messages.agency_booking_request_email_footer') }}
