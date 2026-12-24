@php($main = setting('color_main', '#e88327'))
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $title }}</title></head>
<body style="margin:0;padding:0;background:#f2f4f3">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f4f3;padding:28px 12px"><tr><td align="center">
<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;color:#1d2322">
<tr><td style="background:{{ setting('color_dark', '#06231e') }};color:#ffffff;padding:22px 30px;font-size:20px;font-weight:bold;border-bottom:4px solid {{ $main }}">{{ setting('site_name') }}</td></tr>
<tr><td style="padding:30px;font-size:15px;line-height:1.65">
<h1 style="font-size:21px;line-height:1.35;margin:0 0 14px">{{ $title }}</h1>
@foreach ($lines as $line)<p style="margin:0 0 14px">{!! nl2br(e($line)) !!}</p>
@endforeach
@if ($buttonUrl)<p style="margin:24px 0"><a href="{{ $buttonUrl }}" style="display:inline-block;background:{{ $main }};color:#ffffff;text-decoration:none;font-weight:bold;border-radius:7px;padding:13px 28px">{{ $buttonText }}</a></p>
<p style="margin:0 0 14px;font-size:13px;color:#5b6764">If the button does not work, open this link:<br><a href="{{ $buttonUrl }}" style="color:#5b6764;word-break:break-all">{{ $buttonUrl }}</a></p>@endif
@if ($code)<p style="margin:0 0 6px">{{ $buttonUrl ? 'Or write this code on the page where you asked for it:' : 'Write this code on the page where you asked for it:' }}</p><p style="margin:0 0 18px;font-size:30px;line-height:1.3;letter-spacing:8px;font-weight:bold;background:#f2f4f3;border-radius:8px;padding:12px 20px;text-align:center">{{ $code }}</p>@endif
@if ($foot)<p style="margin:18px 0 0;font-size:13px;color:#5b6764">{{ $foot }}</p>@endif
</td></tr>
<tr><td style="background:#fafbfb;border-top:1px solid #e6eae8;padding:16px 30px;font-size:12.5px;color:#5b6764">{{ implode(' · ', array_filter([setting('site_name'), setting('phone'), setting('address')])) }}</td></tr>
</table></td></tr></table></body></html>
