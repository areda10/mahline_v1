<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="UTF-8"><title>{{ __('storefront.contact_email_title') }}</title></head>
<body>
    <h1>{{ __('storefront.contact_email_heading') }}</h1>
    <p><strong>{{ __('storefront.contact_name') }} :</strong> {{ $senderName }}</p>
    <p><strong>{{ __('storefront.contact_phone') }} :</strong> {{ $senderPhone }}</p>
    <p><strong>{{ __('storefront.contact_email') }} :</strong> {{ $senderEmail }}</p>
    <p><strong>{{ __('storefront.contact_subject') }} :</strong> {{ $messageSubject }}</p>
    <h2>{{ __('storefront.contact_message') }}</h2>
    <p style="white-space:pre-line">{{ $messageBody }}</p>
</body>
</html>
