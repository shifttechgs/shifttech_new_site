{{--
    Lead notification to sales (App\Mail\ContactFormNotification). ShiftTech brand system: dark forest
    green #143C31, lime #73BA16 used sparingly, Arial, the logo on white only, restrained colour.
    Email-safe: tables and inline styles (Gmail, Outlook, Apple Mail), a hidden preheader for the
    inbox preview, a stacked layout on phones, and light colours locked so dark mode cannot invert
    them into mud. $d comes from ContactFormNotification::details().
--}}
@php
    $font  = "Helvetica, Arial, sans-serif";
    $green = '#143C31'; $lime = '#73BA16'; $limeL = '#F0F9E0';
    $ink = '#2D2D2D'; $mid = '#4A5568'; $muted = '#888888'; $rule = '#D9E8D5'; $paper = '#F5F9F4';
    $cap = "margin:0;font-family:{$font};font-size:11px;line-height:16px;font-weight:bold;letter-spacing:1.4px;text-transform:uppercase;color:{$muted};";
    // company, topic, budget and the time already lead the email, so the details hold only the rest
    $rows = array_filter([
        'Email'      => ['text' => $d['email'], 'href' => $d['mailto']],
        'Phone'      => $d['phone'] ? ['text' => $d['phone'], 'href' => $d['tel']] : null,
        'Source'     => ['text' => $d['source']],
        'In the CRM' => $d['leadId'] ? ['text' => $d['leadId'], 'href' => $d['crmUrl'], 'mono' => true] : null,
    ]);
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="x-apple-disable-message-reformatting">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>{{ $d['label'] }}: {{ $d['name'] }}</title>
<style>
    body { margin: 0; padding: 0; -webkit-text-size-adjust: 100%; }
    a { text-decoration: none; }
    @media (max-width: 620px) {
        .wrap { padding: 20px 10px !important; }
        .px { padding-left: 24px !important; padding-right: 24px !important; }
        .hero-name { font-size: 26px !important; line-height: 32px !important; }
        .stack, .stack tbody, .stack tr, .stack td { display: block !important; width: 100% !important; box-sizing: border-box !important; }
        .btn-gap { display: none !important; }
        .btn { margin-bottom: 10px !important; }
        .btn a { display: block !important; text-align: center !important; }
        .dt-k, .dt-v { display: block !important; width: 100% !important; }
        .dt-k { padding-bottom: 2px !important; border-bottom: 0 !important; }
        .dt-v { padding-top: 0 !important; }
        .hide-m { display: none !important; }
    }
</style>
</head>
<body style="margin:0;padding:0;background:{{ $paper }};">

{{-- inbox preview text, then filler so the client does not pull body text after it --}}
<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:{{ $paper }};opacity:0;">
    {{ $d['preheader'] }}
    &#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;
</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:{{ $paper }};">
<tr><td class="wrap" align="center" style="padding:40px 16px;">

<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:#FFFFFF;border:1px solid {{ $rule }};border-top:3px solid {{ $green }};">

    {{-- header: logo on white | what this is --}}
    <tr>
        <td class="px" style="padding:26px 40px 22px;border-bottom:1px solid {{ $rule }};">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                    <td valign="middle">
                        <a href="{{ $d['site'] }}" style="text-decoration:none;"><img src="{{ $d['logo'] }}" width="130" height="32" alt="ShiftTech" style="display:block;border:0;width:130px;height:32px;font-family:{{ $font }};font-size:18px;font-weight:bold;color:{{ $green }};"></a>
                    </td>
                    <td valign="middle" align="right">
                        <p style="{{ $cap }}">{{ $d['label'] }}</p>
                        @if ($d['leadId'])
                        <p style="margin:2px 0 0;font-family:Menlo, Consolas, monospace;font-size:12px;line-height:16px;color:{{ $green }};">{{ $d['leadId'] }}</p>
                        @endif
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    {{-- who: the name large, then what they are after --}}
    <tr>
        <td class="px" style="padding:36px 40px 0;">
            <p style="{{ $cap }}">{{ $d['received'] }} SAST</p>
            <h1 class="hero-name" style="margin:10px 0 0;font-family:{{ $font }};font-size:30px;line-height:36px;font-weight:bold;letter-spacing:-0.6px;color:{{ $ink }};">{{ $d['name'] }}</h1>
            @if ($d['company'])
            <p style="margin:6px 0 0;font-family:{{ $font }};font-size:16px;line-height:22px;color:{{ $mid }};">{{ $d['company'] }}</p>
            @endif
            @if ($d['topic'] || $d['budget'])
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:16px;">
                <tr>
                    @if ($d['topic'])
                    <td style="background:{{ $limeL }};padding:6px 12px;font-family:{{ $font }};font-size:12px;line-height:16px;font-weight:bold;color:{{ $green }};">{{ $d['topic'] }}</td>
                    <td width="8" style="font-size:0;line-height:0;">&nbsp;</td>
                    @endif
                    @if ($d['budget'])
                    <td style="background:#FFFFFF;border:1px solid {{ $rule }};padding:5px 11px;font-family:{{ $font }};font-size:12px;line-height:16px;font-weight:bold;color:{{ $ink }};">{{ $d['budget'] }}</td>
                    @endif
                </tr>
            </table>
            @endif
        </td>
    </tr>

    {{-- their words: the centrepiece --}}
    <tr>
        <td class="px" style="padding:32px 40px 0;">
            <p style="{{ $cap }}">{{ match ($d['kind']) { 'audit' => 'What they asked for', 'check' => 'Their answers', 'aivis' => 'Their result', default => 'The problem, in their words' } }}</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:12px;">
                <tr>
                    <td style="background:{{ $limeL }};border-left:3px solid {{ $lime }};padding:20px 24px;font-family:{{ $font }};font-size:16px;line-height:26px;color:{{ $ink }};">{!! nl2br(e($d['message'])) !!}</td>
                </tr>
            </table>
        </td>
    </tr>

    {{-- act on it: reply is the main move --}}
    <tr>
        <td class="px" style="padding:28px 40px 0;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" class="stack">
                <tr>
                    <td class="btn" style="background:{{ $green }};">
                        <a href="{{ $d['mailto'] }}" style="display:inline-block;padding:14px 26px;font-family:{{ $font }};font-size:15px;line-height:18px;font-weight:bold;color:#FFFFFF;text-decoration:none;">Reply to {{ $d['first'] }}&nbsp;&rarr;</a>
                    </td>
                    @if ($d['crmUrl'])
                    <td class="btn-gap" width="10" style="font-size:0;line-height:0;">&nbsp;</td>
                    <td class="btn" style="background:#FFFFFF;border:1px solid {{ $green }};">
                        <a href="{{ $d['crmUrl'] }}" style="display:inline-block;padding:13px 24px;font-family:{{ $font }};font-size:15px;line-height:18px;font-weight:bold;color:{{ $green }};text-decoration:none;">Open in CRM</a>
                    </td>
                    @endif
                </tr>
            </table>
            @if ($d['tel'] || $d['whatsapp'])
            <p style="margin:14px 0 0;font-family:{{ $font }};font-size:13px;line-height:20px;color:{{ $muted }};">
                Rather talk?
                @if ($d['tel'])<a href="{{ $d['tel'] }}" style="color:{{ $green }};font-weight:bold;text-decoration:none;">Call {{ $d['phone'] }}</a>@endif
                @if ($d['tel'] && $d['whatsapp'])<span style="color:{{ $rule }};">&nbsp;|&nbsp;</span>@endif
                @if ($d['whatsapp'])<a href="{{ $d['whatsapp'] }}" style="color:{{ $green }};font-weight:bold;text-decoration:none;">WhatsApp</a>@endif
            </p>
            @endif
        </td>
    </tr>

    {{-- the promise the site makes --}}
    <tr>
        <td class="px" style="padding:28px 40px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-top:1px solid {{ $rule }};border-bottom:1px solid {{ $rule }};">
                <tr>
                    <td style="padding:16px 0;">
                        <p style="{{ $cap }}">Reply by</p>
                        <p style="margin:4px 0 0;font-family:{{ $font }};font-size:18px;line-height:24px;font-weight:bold;color:{{ $green }};">{{ $d['replyBy'] }} SAST</p>
                    </td>
                    <td class="hide-m" align="right" valign="middle" style="padding:16px 0;font-family:{{ $font }};font-size:13px;line-height:19px;color:{{ $mid }};">The site promises a reply<br>within one working day.</td>
                </tr>
            </table>
        </td>
    </tr>

    {{-- the details --}}
    <tr>
        <td class="px" style="padding:28px 40px 8px;">
            <p style="{{ $cap }}">Details</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:8px;">
                @foreach ($rows as $k => $v)
                <tr>
                    <td class="dt-k" width="34%" valign="top" style="padding:11px 0;border-bottom:1px solid {{ $rule }};font-family:{{ $font }};font-size:13px;line-height:20px;color:{{ $muted }};">{{ $k }}</td>
                    <td class="dt-v" valign="top" style="padding:11px 0;border-bottom:1px solid {{ $rule }};font-family:{{ !empty($v['mono']) ? 'Menlo, Consolas, monospace' : $font }};font-size:14px;line-height:20px;color:{{ $ink }};">
                        @if (!empty($v['href']))<a href="{{ $v['href'] }}" style="color:{{ $green }};text-decoration:none;font-weight:bold;">{{ $v['text'] }}</a>@else{{ $v['text'] }}@endif
                    </td>
                </tr>
                @endforeach
            </table>
            @unless ($d['saved'])
            <p style="margin:16px 0 0;padding:12px 16px;background:#FDF2F2;border-left:3px solid #C4314B;font-family:{{ $font }};font-size:13px;line-height:20px;color:#7F1D1D;">This enquiry could not be saved to the CRM. Add it by hand.</p>
            @endunless
        </td>
    </tr>

    {{-- footer: logo on white | tagline --}}
    <tr>
        <td class="px" style="padding:16px 40px 30px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                    <td valign="middle" style="padding-top:20px;">
                        <img src="{{ $d['logo'] }}" width="100" height="25" alt="ShiftTech" style="display:block;border:0;width:100px;height:25px;font-family:{{ $font }};font-size:13px;font-weight:bold;color:{{ $green }};">
                    </td>
                    <td class="hide-m" valign="middle" align="right" style="padding-top:20px;font-family:{{ $font }};font-size:12px;line-height:18px;font-style:italic;color:{{ $muted }};">Built on Partnership. Driven by Results.</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

{{-- why this email exists --}}
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;">
    <tr>
        <td class="px" align="center" style="padding:20px 40px 0;font-family:{{ $font }};font-size:12px;line-height:18px;color:{{ $muted }};">
            Sent by <a href="{{ $d['site'] }}" style="color:{{ $muted }};text-decoration:underline;">shifttechgs.com</a> when someone submits a form.
            Replying to this email goes straight to {{ $d['first'] }} at {{ $d['email'] }}.
        </td>
    </tr>
</table>

</td></tr>
</table>
</body>
</html>
