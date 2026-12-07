{{ __('messages.email_verification_heading') }}

{{ __('messages.hello_name', ['name' => $name]) }}
{{ __('messages.email_verification_body') }}
{{ __('messages.email_verification_action') }}: {!! $verificationUrl !!}
{{ __('messages.email_verification_expiry') }}
{{ __('messages.email_verification_ignore') }}
