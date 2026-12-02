<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<body>
    <h1>{{ __('messages.email_verification_heading') }}</h1>
    <p>{{ __('messages.hello_name', ['name' => $name]) }}</p>
    <p>{{ __('messages.email_verification_body') }}</p>
    <p><a href="{{ $verificationUrl }}">{{ __('messages.email_verification_action') }}</a></p>
    <p>{{ __('messages.email_verification_expiry') }}</p>
    <p>{{ __('messages.email_verification_ignore') }}</p>
</body>
</html>
