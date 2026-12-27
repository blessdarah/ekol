@props(['url'])
<table class="action" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="action-cell" align="center"><a href="{!! e($url) !!}" class="button" target="_blank" rel="noopener">{!! $slot !!}</a></td>
</tr>
</table>
<p class="muted">{{ __('If the button does not work, copy this address into your browser:') }}<br><a href="{!! e($url) !!}" class="break-all">{!! e($url) !!}</a></p>
