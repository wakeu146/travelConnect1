{{ __('messages.login_confirmation_heading') }}

{{ __('messages.hello_name', ['name' => $name]) }}
{{ __('messages.login_confirmation_body') }}
{{ __('messages.security_alert_time') }}: {{ $time }}
{{ __('messages.security_alert_ip') }}: {{ $ipAddress ?: __('messages.not_available') }}
{{ __('messages.security_alert_device') }}: {{ $device ?: __('messages.not_available') }}
{{ __('messages.login_confirmation_action') }}: {{ $confirmationUrl }}
{{ __('messages.login_confirmation_expiry') }}
{{ __('messages.login_confirmation_ignore') }}
