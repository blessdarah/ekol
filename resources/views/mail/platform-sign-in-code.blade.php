<x-mail::message :preheader="__('It expires in 10 minutes. Never share this code.')">
<x-mail::heading>{{ __('Your sign-in code') }}</x-mail::heading>

{{ __('Enter this code to finish signing in to the Campus platform.') }}

<x-mail::code :code="$code" />

<x-mail::muted>{{ __('It expires in 10 minutes. Never share this code.') }}</x-mail::muted>
</x-mail::message>
