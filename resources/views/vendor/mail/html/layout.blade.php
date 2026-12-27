@props(['preheader' => null])
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<title>{{ __('Campus') }}</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
<style>
:root {
color-scheme: light dark;
supported-color-schemes: light dark;
}

@media only screen and (max-width: 600px) {
.content-cell {
padding: 24px 20px 12px !important;
}

.brand {
padding: 16px 20px !important;
}

.action {
width: 100% !important;
}

.button {
display: block !important;
}
}

@media (prefers-color-scheme: dark) {
body,
.wrapper {
background-color: #0b1712 !important;
}

.inner-body {
background-color: #12221b !important;
border-color: #22382e !important;
border-top-color: #7bd8a6 !important;
}

.brand {
border-color: #22382e !important;
}

.inner-body p {
color: #c9d9cf !important;
}

h1,
.brand-name,
.inner-body .panel-content p {
color: #eaf2ec !important;
}

.inner-body .muted,
.footer p {
color: #8fa89a !important;
}

.inner-body a {
color: #7bd8a6 !important;
}

.code-cell,
.panel-content {
background-color: #163a2c !important;
}

.inner-body .code-cell p {
color: #7bd8a6 !important;
}

.action-cell {
background-color: #7bd8a6 !important;
}

.inner-body .button {
background-color: #7bd8a6 !important;
border-color: #7bd8a6 !important;
color: #0b1712 !important;
}
}
</style>
{!! $head ?? '' !!}
</head>
<body>
@if ($preheader)
<div class="preheader">{!! e($preheader) !!}</div>
@endif
<table class="wrapper" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="gutter" align="center">
<!--[if mso]><table role="presentation" width="560" align="center" cellpadding="0" cellspacing="0"><tr><td><![endif]-->
<table class="content" align="center" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td>
<table class="inner-body" width="100%" cellpadding="0" cellspacing="0" role="presentation">
{!! $header ?? '' !!}
<tr>
<td class="content-cell">
{!! Illuminate\Mail\Markdown::parse($slot) !!}

{!! $subcopy ?? '' !!}
</td>
</tr>
</table>
</td>
</tr>
{!! $footer ?? '' !!}
</table>
<!--[if mso]></td></tr></table><![endif]-->
</td>
</tr>
</table>
</body>
</html>
