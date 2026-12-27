<x-mail::message :school="$school" :preheader="__('The link works for seven days. If it has expired, ask the school to send it again.')">
<x-mail::heading>{{ __('Set your portal password') }}</x-mail::heading>

{{ __('Dear :name,', ['name' => $salutation]) }}

{{ __('You have been registered at :school. Set your portal password to open your account.', ['school' => $school->name]) }}

<x-mail::button :url="$url">{{ __('Set my password') }}</x-mail::button>

<x-mail::muted>{{ __('The link works for seven days. If it has expired, ask the school to send it again.') }}</x-mail::muted>

@if ($sender !== '')
{{ $sender }}<br>
@endif
{{ $school->name }}
</x-mail::message>
