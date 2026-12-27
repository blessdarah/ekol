<x-mail::message :preheader="$address">
<x-mail::heading>{{ __('Your :school workspace is live', ['school' => $school->name]) }}</x-mail::heading>

{{ __('You and your staff sign in at this address.') }}

<x-mail::panel>
{{ __('Address: :address', ['address' => $address]) }}<br>
{{ __('Administrator: :name (:email)', ['name' => $administrator->full_name, 'email' => $administrator->email]) }}
</x-mail::panel>

<x-mail::button :url="$address">{{ __('Open your workspace') }}</x-mail::button>
</x-mail::message>
