<x-mail::message :preheader="__('The link signs you in without a password and works until :date.', ['date' => $expires])">
<x-mail::heading>{{ __('Your Campus demo school is ready') }}</x-mail::heading>

@if ($demo->contact_name)
{{ __('Dear :name,', ['name' => $demo->contact_name]) }}

@endif
{{ __('We prepared a sample school for :school, so you can try Campus for yourself.', ['school' => $demo->school_name]) }}

<x-mail::button :url="$url">{{ __('Open the demo school') }}</x-mail::button>

<x-mail::muted>{{ __('The link signs you in without a password and works until :date.', ['date' => $expires]) }}</x-mail::muted>
</x-mail::message>
