<x-mail::message :school="$school" :preheader="__('The link works for :minutes minutes and only once.', ['minutes' => $minutes])">
<x-mail::heading>{{ __('Choose a new password') }}</x-mail::heading>

{{ __('Dear :name,', ['name' => $salutation]) }}

{{ __('Someone asked to reset your password for :school. If it was you, choose a new one here.', ['school' => $school->name]) }}

<x-mail::button :url="$url">{{ __('Choose a new password') }}</x-mail::button>

<x-mail::muted>{{ __('The link works for :minutes minutes and only once. If you did not ask for this, ignore this email: your password stays the same.', ['minutes' => $minutes]) }}</x-mail::muted>

{{ $school->name }}
</x-mail::message>
