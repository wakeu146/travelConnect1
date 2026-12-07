<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<body>
    <div style="margin:0;background:#f3f6f5;padding:32px 16px;color:#173042;font-family:Arial,Helvetica,sans-serif;">
        <div style="margin:0 auto;max-width:600px;border:1px solid #dfe7e4;background:#ffffff;">
            <div style="background:#173042;padding:22px 28px;color:#ffffff;">
                <p style="margin:0;color:#b9d8cf;font-size:12px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;">TravelConnect</p>
                <h1 style="margin:10px 0 0;font-size:22px;line-height:1.4;">{{ __('messages.agency_booking_request_email_heading') }}</h1>
            </div>
            <div style="padding:28px;">
                <p style="margin:0 0 16px;font-size:15px;line-height:1.7;">{{ __('messages.hello_name', ['name' => $booking->agency->owner->name]) }}</p>
                <p style="margin:0;color:#405b67;font-size:15px;line-height:1.8;">{{ __('messages.agency_booking_request_email_body', ['traveler' => $booking->traveler->name, 'package' => $booking->package->title]) }}</p>
                <div style="margin-top:20px;border:1px solid #dfe7e4;padding:16px;">
                    <p style="margin:0 0 8px;font-size:13px;"><strong>{{ __('messages.reference') }}:</strong> {{ $booking->booking_reference }}</p>
                    <p style="margin:0 0 8px;font-size:13px;"><strong>{{ __('messages.package') }}:</strong> {{ $booking->package->title }}</p>
                    <p style="margin:0 0 8px;font-size:13px;"><strong>{{ __('messages.departure') }}:</strong> {{ $booking->availability->departure_date->translatedFormat('d M Y') }}</p>
                    <p style="margin:0;font-size:13px;"><strong>{{ __('messages.traveler_count_label') }}:</strong> {{ $booking->traveler_count }}</p>
                </div>
                <p style="margin:24px 0;">
                    <a href="{{ $bookingUrl }}" style="display:inline-block;background:#e76f51;padding:12px 18px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;">{{ __('messages.agency_booking_request_email_action') }}</a>
                </p>
                <p style="margin:0;color:#607985;font-size:13px;line-height:1.7;">{{ __('messages.agency_booking_request_email_footer') }}</p>
            </div>
        </div>
    </div>
</body>
</html>
