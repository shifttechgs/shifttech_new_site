<x-crm::layout title="Discovery: {{ $d->name }}">
@php
    $D = \App\Models\Discovery::class; $tz = 'Africa/Johannesburg';
    [$na, $nt] = $d->nextAction();
    $offers = config('discovery-offers.offers');
    $price = function ($k) use ($offers) {
        $o = $offers[$k] ?? []; $out = [];
        foreach (['zar' => 'R', 'eur' => '€'] as $c => $s) if (isset($o[$c])) { [$a, $b] = $o[$c]; $f = fn ($x) => $s . number_format($x, 0, '.', ' '); $out[] = $f($a) . ($b ? ' to ' . $f($b) : '') . (! empty($o['plus']) ? '+' : ''); }
        return $out ? implode(' / ', $out) . (! empty($o['monthly']) ? ' a month' : '') : (! empty($o['custom']) ? 'Quoted separately' : null);
    };
    $b = $report?->body; $ai = $report?->ai_status === 'done' ? $report->ai : null;
    $act = fn ($a) => route('crm.discovery.act', [$d, $a]);
    $kinds = ['invitation' => 'Invitation', 'reminder_1' => 'Reminder', 'reminder_2' => 'Final reminder', 'confirmation' => 'Confirmation to client', 'internal' => 'Notice to us'];
    $block = fn ($rows) => collect($rows)->map(fn ($v, $k) => '<div><dt>' . e($k) . '</dt><dd>' . nl2br(e($v)) . '</dd></div>')->implode('');
    $open = $d->linkState() === 'open';
@endphp
<x-slot:heading><span class="lx-hello"><small><a href="{{ route('crm.discovery.index') }}">Back to discovery</a></small><b>Discovery</b></span></x-slot:heading>
<div class="lxl-hero">
    <div>
        <h1>{{ $d->company ?: $d->name }}</h1>
        <div class="lxl-hero__meta"><span class="lx-pill lx-pill--{{ $nt }}">{{ $na }}</span><span>{{ $D::STATUSES[$d->status] }}, {{ $d->progress }}%{{ $d->company ? ', ' . $d->name : '' }}, {{ $D::CHANNELS[$d->channel] }}</span><span class="lxl-id">{{ $d->reference }}</span></div>
    </div>
    <div class="lxl-hero__acts">
        @if ($d->lead)<a class="lx-btn lx-btn--ghost" href="{{ route('crm.leads.show', $d->lead) }}">Open lead</a>@elseif ($d->client)<a class="lx-btn lx-btn--ghost" href="{{ route('crm.clients.show', $d->client) }}">Open client</a>@endif
        @if ($d->outcome === 'qualified')<form method="POST" action="{{ $act('proposal') }}">@csrf<button class="lx-btn lx-btn--deep">Start proposal</button></form>@endif
    </div>
</div>

@if ($d->crm_state === 'failed')<div class="lx-flash lx-flash--err" role="alert">The lead could not be updated: {{ $d->crm_error }} <form method="POST" action="{{ $act('sync') }}" style="display:inline">@csrf<button class="lx-link" style="border:0;background:none;cursor:pointer">Try again</button></form></div>@endif
@foreach ($d->messages->where('status', 'failed') as $m)<div class="lx-flash lx-flash--err" role="alert">{{ $kinds[$m->kind] }} to {{ $m->to }} was not sent. {{ $m->error }} <form method="POST" action="{{ $act('emails') }}" style="display:inline">@csrf<button class="lx-link" style="border:0;background:none;cursor:pointer">Try again</button></form></div>@endforeach

<div class="lxl-cols">
<div style="display:grid;gap:1.25rem;min-width:0">
@if ($b)
    @php $r = $b['recommendation']; @endphp
    <section class="lx-card">
        <div class="lx-card__head"><h2 class="lx-card__title">Report</h2>
            <span style="display:flex;gap:.75rem;align-items:center;font-size:.9375rem">@foreach ($versions as $v)<a class="lx-link" href="?v={{ $v }}" @if ($v === $report->version) aria-current="true" style="font-weight:700" @endif>v{{ $v }}</a>@endforeach
            <form method="POST" action="{{ $act('report') }}">@csrf<button class="lx-btn lx-btn--ghost lx-btn--sm">Make again</button></form></span></div>
        <div class="lxl-body dsc">
            <p class="dsc-note">Internal. Nothing here is sent to the client.</p>
            <h3>Suggested offer</h3>
            <p class="dsc-offer">{{ $offers[$r['offer']]['name'] }}@if ($p = $price($r['offer'])) <small>{{ $p }}</small>@endif</p>
            <p>{{ $offers[$r['offer']]['fits'] }}</p>
            <ul>@foreach ($r['reasons'] as $x)<li>{{ $x }}</li>@endforeach</ul>
            @if ($r['alternative'])<p><b>Cheaper option:</b> {{ $offers[$r['alternative']]['name'] }}{{ ($p = $price($r['alternative'])) ? " ($p)" : '' }}. {{ $offers[$r['alternative']]['fits'] }}</p>@endif
            <p><b>Next:</b> {{ $b['next'] }}</p>
            <p class="dsc-dim">Pillar: {{ config("discovery-offers.pillars.{$r['pillar']}", 'Not clear yet') }}{{ $r['secondary'] ? ', then ' . config("discovery-offers.pillars.{$r['secondary']}") : '' }}. Confidence: {{ $b['confidence'] }}. Chosen by fixed rules; you decide.</p>

            @if ($b['metrics'])
            <h3>Figures</h3>
            <table class="dsc-fig">@foreach ($b['metrics'] as $m)<tr><th scope="row">{{ $m['label'] }}<small>{{ $m['how'] }}</small></th><td>{{ $m['display'] }}<small>{{ $m['basis'] === 'exact' ? 'Calculated from exact figures' : 'Calculated from estimates' }}</small></td></tr>@endforeach</table>
            @endif

            @foreach (['problem' => 'The problem, in their words', 'workflow' => 'How it works today', 'attempts' => 'What they tried', 'goal' => 'What better looks like', 'readiness' => 'Budget, decision and timing', 'overview' => 'The business'] as $k => $t)
                @if ($b[$k])<h3>{{ $t }}</h3><dl class="dsc-dl">{!! $block($b[$k]) !!}</dl>@endif
            @endforeach
            @if ($b['request'])<h3>What they first asked for</h3><p>{{ $b['request'] }}</p>@endif
            @if ($b['inferences'])<h3>Our reading (not stated by them)</h3><ul>@foreach ($b['inferences'] as $x)<li>{{ $x }}</li>@endforeach</ul>@endif
            @if ($b['risks'])<h3>Watch out for</h3><ul>@foreach ($b['risks'] as $x)<li>{{ $x }}</li>@endforeach</ul>@endif
            @if ($b['unknown'])<h3>Still unknown</h3><ul>@foreach ($b['unknown'] as $x)<li>{{ $x }}</li>@endforeach</ul>@endif
            <h3>Ask on the call</h3><ol>@foreach ($b['questions'] as $x)<li>{{ $x }}</li>@endforeach</ol>
        </div>
    </section>

    @if ($report->ai_status !== 'off')
    <section class="lx-card">
        <div class="lx-card__head"><h2 class="lx-card__title">AI analysis</h2></div>
        <div class="lxl-body dsc">
        @if ($report->ai_status === 'pending')<p>Being written. Reload in a minute.</p>
        @elseif ($report->ai_status === 'failed')<p>It could not be written ({{ $report->ai_error }}). The report above does not need it. Choose “Make again” to retry.</p>
        @else
            <p class="dsc-note">Written by AI from the answers. Check it against them.</p>
            @if ($ai['unverified'])<p class="lxl-err">These figures are not in the answers: {{ implode(', ', $ai['unverified']) }}. Don’t use them.</p>@endif
            <p>{{ $ai['summary'] }}</p>
            @foreach (['problem' => 'The problem', 'causes' => 'Likely causes', 'risks' => 'Risks'] as $k => $t)
                @if ($ai[$k])<h3>{{ $t }}</h3><ul>@foreach ($ai[$k] as $x)<li>{{ $x['text'] }} <small>{{ ['fact' => 'Stated', 'estimate' => 'Their estimate', 'inference' => 'Inferred'][$x['kind']] }}{{ $x['evidence'] ? ': ' . implode('; ', array_map(fn ($e) => collect($answers)->firstWhere('key', $e)['question'] ?? $e, $x['evidence'])) : '' }}</small></li>@endforeach</ul>@endif
            @endforeach
            <h3>Its suggestion</h3><p><b>{{ $offers[$ai['offer']]['name'] }}</b>. {{ $ai['offer_reason'] }} Cheaper option: {{ $offers[$ai['alternative']]['name'] }}. Confidence: {{ $ai['confidence'] }}.</p>
            @if ($ai['questions'])<h3>Questions</h3><ol>@foreach ($ai['questions'] as $x)<li>{{ $x }}</li>@endforeach</ol>@endif
        @endif
        </div>
    </section>
    @endif
@elseif ($d->completed_at)
    <section class="lx-card"><div class="lxl-body dsc"><p>The report is being made. If it is still missing in a few minutes, make it here.</p><form method="POST" action="{{ $act('report') }}">@csrf<button class="lx-btn lx-btn--deep lx-btn--sm">Make report</button></form></div></section>
@endif

    <section class="lx-card">
        <div class="lx-card__head"><h2 class="lx-card__title">{{ $d->completed_at ? 'Answers' : 'Answers so far' }}</h2></div>
        <div class="lxl-body dsc">
            @forelse (collect($answers)->groupBy('section') as $sec => $rows)<h3>{{ $sec }}</h3><dl class="dsc-dl">@foreach ($rows as $x)<div><dt>{{ $x['question'] }}</dt><dd>{!! nl2br(e($x['answer'])) !!}</dd></div>@endforeach</dl>@empty<p>Nothing yet.</p>@endforelse
        </div>
    </section>
</div>

<aside style="display:grid;gap:1.25rem">
    <section class="lx-card">
        <div class="lx-card__head"><h2 class="lx-card__title">{{ $d->completed_at ? 'Your decision' : 'Manage' }}</h2></div>
        <form method="POST" action="{{ route('crm.discovery.update', $d) }}" class="lxl-body lxl-form">@csrf @method('PATCH')
            @if ($d->completed_at)
            <label>Outcome <select name="outcome"><option value="">Still reviewing</option>@foreach ($D::OUTCOMES as $k => $l)<option value="{{ $k }}" @selected($d->outcome === $k)>{{ $l }}</option>@endforeach</select></label>
            <label>Offer you approve <select name="approved_offer"><option value="">Not decided</option>@foreach ($offers as $k => $o)<option value="{{ $k }}" @selected($d->approved_offer === $k)>{{ $o['name'] }}</option>@endforeach</select></label>
            <label>Their staff cost per hour, in rand <input name="hourly_cost" type="number" step="0.01" min="0" value="{{ $d->hourly_cost }}" placeholder="Only if they told you"></label>
            @endif
            <label>Assigned to <select name="assigned_to"><option value="">Nobody</option>@foreach ($staff as $id => $n)<option value="{{ $id }}" @selected($d->assigned_to === $id)>{{ $n }}</option>@endforeach</select></label>
            <label>Follow up on <input type="date" name="follow_up_at" value="{{ $d->follow_up_at?->format('Y-m-d') }}"></label>
            <label>Notes (only your team sees these) <textarea name="notes">{{ $d->notes }}</textarea></label>
            @if ($errors->any())<p class="lxl-err">{{ $errors->first() }}</p>@endif
            <div><button class="lx-btn lx-btn--deep lx-btn--sm">Save</button></div>
            @if ($d->reviewer)<p class="dsc-dim">Reviewed by {{ $d->reviewer->name }}, {{ $d->reviewed_at->tz($tz)->format('d M Y') }}.</p>@endif
        </form>
        @if ($d->completed_at && ! $d->call_booked_at)<form method="POST" action="{{ $act('booked') }}" class="lxl-body" style="padding-top:0">@csrf<button class="lx-btn lx-btn--ghost lx-btn--sm">Mark call as booked</button></form>@endif
    </section>

    @unless ($d->completed_at)
    <section class="lx-card" x-data="{ msg: '', async copy() { try { const r = await fetch(@js($act('link')), { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' } }); if (!r.ok) throw 0; await navigator.clipboard.writeText((await r.json()).link); this.msg = 'Copied. Send it only to this client.'; } catch (e) { this.msg = 'Could not copy the link. Reload and try again.'; } } }">
        <div class="lx-card__head"><h2 class="lx-card__title">Link</h2></div>
        <div class="lxl-body" style="padding-top:.6rem;display:grid;gap:.75rem">
            <p style="margin:0;font-size:.9375rem;color:var(--lx-ink-2)">{{ ['open' => 'Works until ' . $d->expires_at->tz($tz)->format('d M Y') . '.', 'expired' => 'Expired on ' . $d->expires_at->tz($tz)->format('d M Y') . '.', 'revoked' => 'Switched off.'][$d->linkState()] ?? '' }}</p>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                @if ($open)
                    <button type="button" class="lx-btn lx-btn--deep lx-btn--sm" @click="copy()">Copy link</button>
                    @if ($d->email)<form method="POST" action="{{ $act('resend') }}">@csrf<button class="lx-btn lx-btn--ghost lx-btn--sm">{{ $d->invited_at ? 'Email again' : 'Email it' }}</button></form>@endif
                    <form method="POST" action="{{ $act('revoke') }}">@csrf<button class="lx-btn lx-btn--danger lx-btn--sm">Switch off</button></form>
                @endif
                <form method="POST" action="{{ $act('regenerate') }}">@csrf<button class="lx-btn lx-btn--ghost lx-btn--sm">New link</button></form>
            </div>
            <p role="status" style="margin:0;font-size:.9375rem" x-text="msg"></p>
        </div>
    </section>
    @endunless

    <section class="lx-card">
        <div class="lx-card__head"><h2 class="lx-card__title">Emails</h2></div>
        <div class="lxl-body" style="padding-top:.6rem">@forelse ($d->messages as $m)<dl class="lxl-dl"><div><dt>{{ $kinds[$m->kind] }}</dt><dd>{{ ucfirst($m->status) }}{{ $m->sent_at ? ' ' . $m->sent_at->tz($tz)->format('d M, H:i') : '' }}</dd></div></dl>@empty<p class="dsc-none">None yet.</p>@endforelse</div>
    </section>
    <section class="lx-card">
        <div class="lx-card__head"><h2 class="lx-card__title">History</h2></div>
        <div class="lxl-body dsc-log" style="padding-top:.6rem">@foreach ($d->events as $e)<p><b>{{ ucfirst(str_replace(['discovery_', '_'], ['', ' '], $e->name)) }}</b>{{ $e->screen ? ': ' . ($d->questionnaire()->screens[$e->screen]['title'] ?? $e->screen) : '' }}{{ $e->note ? ' (' . $e->note . ')' : '' }}<small>{{ $e->user?->name ?? 'Client or system' }}, {{ $e->created_at->tz($tz)->format('d M, H:i') }}</small></p>@endforeach</div>
    </section>
</aside>
</div>
</x-crm::layout>
