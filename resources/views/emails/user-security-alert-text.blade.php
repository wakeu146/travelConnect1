{{ __('messages.security_alert_heading') }}

{{ __('messages.hello_name', ['name' => $name]) }}
{{ $eventMessage }}
{{ __('messages.security_alert_time') }}: {{ $time }}
{{ __('messages.security_alert_ip') }}: {{ $ipAddress ?: __('messages.not_available') }}
{{ __('messages.security_alert_device') }}: {{ $device ?: __('messages.not_available') }}

{{ __('messages.security_alert_help') }}
@if ($actionUrl)
{{ __('messages.security_alert_unrecognized_action') }}: {{ $actionUrl }}
@endif
