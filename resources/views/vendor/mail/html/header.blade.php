@props(['school' => null])
@php($logo = $school ? $school->emailLogoUrl() : rtrim((string) config('app.url'), '/').'/images/mail/campus-mark.png')
<tr>
<td class="brand">
<table cellpadding="0" cellspacing="0" role="presentation">
<tr>
@if ($logo)
<td class="brand-logo" width="40"><img src="{!! e($logo) !!}" class="logo{{ $school ? ' school-logo' : '' }}" width="40" height="40" alt=""></td>
@else
<td class="brand-initials" width="40" height="40" align="center" valign="middle" aria-hidden="true">{!! e($school->initials()) !!}</td>
@endif
<td class="brand-name">{!! e($school->name ?? __('Campus')) !!}</td>
</tr>
</table>
</td>
</tr>
