<x-mail::message :preheader="__('It expires in :minutes minutes.', ['minutes' => $ttlMinutes])">
<x-mail::heading>{{ __('Your verification code') }}</x-mail::heading>

{{ __('Enter this code to continue registering your school on Campus.') }}

<x-mail::code :code="$code" />

<x-mail::muted>{{ __('It expires in :minutes minutes.', ['minutes' => $ttlMinutes]) }} {{ __('If you did not ask for it, ignore this email.') }}</x-mail::muted>
</x-mail::message>
