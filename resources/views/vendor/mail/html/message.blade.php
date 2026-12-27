@props(['school' => null, 'preheader' => null])
<x-mail::layout :preheader="$preheader">
<x-slot:header>
<x-mail::header :school="$school" />
</x-slot:header>

{!! $slot !!}

@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

<x-slot:footer>
<x-mail::footer>
@if ($school)
{{ __('Sent by :school through ekøl', ['school' => $school->name]) }}
@else
{{ __('© ekøl · school management for Cameroon') }}
@endif
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
