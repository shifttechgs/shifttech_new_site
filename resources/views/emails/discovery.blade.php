{{-- The discovery emails (App\Mail\DiscoveryMail). Same look as emails/lead-notification: tables and inline styles, logo on white. --}}
@php
    $font = 'Helvetica, Arial, sans-serif'; $green = '#143C31'; $ink = '#2D2D2D'; $muted = '#6B7280'; $rule = '#D9E8D5'; $paper = '#F5F9F4';
    $p = "margin:0 0 16px;font-family:{$font};font-size:16px;line-height:25px;color:{$ink};";
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="x-apple-disable-message-reformatting"><meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light">
<title>ShiftTech</title>
<style>@media (max-width: 620px) { .wrap { padding: 16px 8px !important; } .px { padding-left: 24px !important; padding-right: 24px !important; } }</style>
</head>
<body style="margin:0;padding:0;background:{{ $paper }};">
<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:{{ $paper }};opacity:0;">{{ $m['pre'] }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:{{ $paper }};"><tr><td class="wrap" align="center" style="padding:40px 16px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:#FFFFFF;border:1px solid {{ $rule }};border-top:3px solid {{ $green }};">
    <tr><td class="px" style="padding:26px 40px 22px;border-bottom:1px solid {{ $rule }};"><img src="{{ asset('assets/images/logo/shifttech.png') }}" width="130" height="32" alt="ShiftTech" style="display:block;border:0;width:130px;height:32px;font-family:{{ $font }};font-size:18px;font-weight:bold;color:{{ $green }};"></td></tr>
    <tr><td class="px" style="padding:34px 40px 30px;">
        @foreach ($m['paras'] as $t)<p style="{{ $p }}">{{ $t }}</p>@endforeach
        @if ($m['rows'])
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 12px;">
            @foreach ($m['rows'] as $k => $v)
            <tr><td width="34%" valign="top" style="padding:10px 0;border-bottom:1px solid {{ $rule }};font-family:{{ $font }};font-size:14px;line-height:20px;color:{{ $muted }};">{{ $k }}</td><td valign="top" style="padding:10px 0;border-bottom:1px solid {{ $rule }};font-family:{{ $font }};font-size:14px;line-height:20px;color:{{ $ink }};">{{ $v }}</td></tr>
            @endforeach
        </table>
        @endif
        @if ($m['button'])
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:14px 0 24px;"><tr><td style="background:{{ $green }};"><a href="{{ $m['button'][1] }}" style="display:inline-block;padding:15px 28px;font-family:{{ $font }};font-size:16px;line-height:18px;font-weight:bold;color:#FFFFFF;text-decoration:none;">{{ $m['button'][0] }}&nbsp;&rarr;</a></td></tr></table>
        @endif
        @foreach ($m['after'] as $t)<p style="{{ $p }}">{{ $t }}</p>@endforeach
        @if ($m['sign'])<p style="{{ $p }}margin-bottom:0;">Kind regards,<br>Prosper<br><span style="color:{{ $muted }};">ShiftTech Global Solutions</span></p>@endif
    </td></tr>
</table>
</td></tr></table>
</body>
</html>
