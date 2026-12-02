<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<body>
    <h1>{{ __('messages.login_confirmation_heading') }}</h1>
    <p>{{ __('messages.hello_name', ['name' => $name]) }}</p>
    <p>{{ __('messages.login_confirmation_body') }}</p>
    <ul>
        <li>{{ __('messages.security_alert_time') }}: {{ $time }}</li>
        <li>{{ __('messages.security_alert_ip') }}: {{ $ipAddress ?: __('messages.not_available') }}</li>
        <li>{{ __('messages.security_alert_device') }}: {{ $device ?: __('messages.not_available') }}</li>
    </ul>
    <p><a href="{{ $confirmationUrl }}">{{ __('messages.login_confirmation_action') }}</a></p>
    <p>{{ __('messages.login_confirmation_expiry') }}</p>
    <p>{{ __('messages.login_confirmation_ignore') }}</p>
</body>
</html>
