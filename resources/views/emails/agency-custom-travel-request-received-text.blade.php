{{ __('messages.custom_requests.agency_email_heading') }}

{{ __('messages.hello_name', ['name' => $agencyOwnerName]) }}
{{ __('messages.custom_requests.agency_email_body') }}

{{ __('messages.reference') }}: {{ $travelRequest->reference }}
{{ __('messages.request_title') }}: {{ $travelRequest->title }}

{{ __('messages.custom_requests.agency_email_action') }}: {{ $requestUrl }}

{{ __('messages.custom_requests.agency_email_footer') }}
