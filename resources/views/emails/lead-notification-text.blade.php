{!! strtoupper($d['label']) !!}{!! $d['leadId'] ? ' · ' . $d['leadId'] : '' !!}

{!! $d['name'] !!}{!! $d['company'] ? ', ' . $d['company'] : '' !!}
{!! $d['received'] !!} SAST

{!! match ($d['kind']) { 'audit' => 'WHAT THEY ASKED FOR', 'check' => 'THEIR ANSWERS', 'aivis' => 'THEIR RESULT', default => 'THE PROBLEM, IN THEIR WORDS' } !!}
{!! $d['message'] !!}

REPLY BY {!! $d['replyBy'] !!} SAST (the site promises one working day)
Reply to this email to answer {!! $d['first'] !!} directly.

Email:          {!! $d['email'] !!}
@if ($d['phone'])
Phone:          {!! $d['phone'] !!}
@endif
@if ($d['whatsapp'])
WhatsApp:       {!! $d['whatsapp'] !!}
@endif
@if ($d['company'])
Company:        {!! $d['company'] !!}
@endif
@if ($d['topic'])
Interested in:  {!! $d['topic'] !!}
@endif
@if ($d['budget'])
Budget:         {!! $d['budget'] !!}
@endif
Source:         {!! $d['source'] !!}
@if ($d['crmUrl'])
In the CRM:     {!! $d['crmUrl'] !!}
@endif
@unless ($d['saved'])

This enquiry could not be saved to the CRM. Add it by hand.
@endunless

ShiftTech · Built on Partnership. Driven by Results.
