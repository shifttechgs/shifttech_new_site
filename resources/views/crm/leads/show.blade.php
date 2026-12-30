<x-crm::layout title="Lead: {{ $lead->name }}">
{{-- Styles: public/css/crm-dashboard.css (cards) and crm-list.css (lead page and forms). --}}
@push('head')
@foreach (['crm-dashboard', 'crm-list'] as $css)
<link rel="stylesheet" href="{{ asset("css/$css.css") }}?v={{ filemtime(public_path("css/$css.css")) }}">
@endforeach
@endpush
@php
    $services = collect($lead->services_interested)->filter();
    $at = array_search($lead->status, $funnel, true);
    $closed = $lead->status === 'Closed';
    $done = in_array($lead->status, ['Converted', 'Closed'], true);
    $phoneDigits = preg_replace('/\D+/', '', (string) $lead->phone);
    $wa = $phoneDigits ? (str_starts_with($phoneDigits, '0') ? '27' . substr($phoneDigits, 1) : $phoneDigits) : null;
    $tz = 'Africa/Johannesburg';
    $when = fn ($d) => $d->tz($tz)->format('j M Y, H:i');
    $say = fn ($s) => ucfirst(strtolower($s));
    $reach = array_filter([
        $lead->phone ? ['Call', 'tel:' . $lead->phone, false] : null,
        $wa ? ['WhatsApp', 'https://wa.me/' . $wa, true] : null,
        $lead->email ? ['Email', 'mailto:' . $lead->email . '?subject=' . rawurlencode('Your enquiry with ShiftTech'), false] : null,
    ]);
    $facts = array_filter([
        'Company'  => $lead->company,
        'Came in'  => $lead->created_at->diffForHumans(),
        'From'     => $sources[$lead->source] ?? ucfirst((string) $lead->source),
        'Priority' => $lead->priority ?? 'Normal',
    ]);
    $details = array_filter([
        'Email'           => $lead->email,
        'Phone'           => $lead->phone,
        'Budget'          => $lead->budget ? 'R ' . number_format($lead->budget, 0, '.', ' ') : null,
        'Received'        => $when($lead->created_at),
        'First contacted' => $lead->contacted_at ? $when($lead->contacted_at) : null,
        'Assigned to'     => $lead->assignedTo?->name,
        'Lead ID'         => $lead->lead_id,
    ]);
@endphp

<x-slot:heading>
    <span class="lx-hello"><small><a href="{{ route('crm.leads.index') }}">Back to leads</a></small><b>Lead</b></span>
</x-slot:heading>

<div class="dsh is-page" x-data="{ del: false }">
    <p class="dsh-hello"><small><a href="{{ route('crm.leads.index') }}">Back to leads</a></small>Lead</p>

    <section class="dsh-card dsh-money led-brief" aria-label="Where this lead stands">
        <div class="dsh-view">
            <h1 class="dsh-money__say"><span>{{ $lead->name }}</span> <span data-b>{{ ucfirst(\App\Http\Controllers\Crm\LeadsController::nextInWords($lead)) }}.</span></h1>
            <dl class="led-facts">
                @foreach ($facts as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
            </dl>
            <ol class="led-steps" aria-label="Stage">
                @foreach ($funnel as $k => $step)
                    <li class="{{ ! $closed && $k < $at ? 'is-done' : '' }} {{ $k === $at ? 'is-now' : '' }}" @if ($k === $at) aria-current="step" @endif>{{ $say($step) }}</li>
                @endforeach
            </ol>
            <div class="dsh-decide led-reach">
                @forelse ($reach as [$label, $url, $new])
                    <a class="dsh-btn {{ $loop->first ? '' : 'is-plain' }}" href="{{ $url }}" @if ($new) target="_blank" rel="noopener" @endif>{{ $label }}</a>
                @empty
                    <p>They left no phone number or email.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="dsh-card led-details">
        <header><h2>Details</h2></header>
        <dl class="led-dl">
            @foreach ($details as $label => $value)
                <div><dt>{{ $label }}</dt><dd>@if ($label === 'Email')<a href="mailto:{{ $value }}">{{ $value }}</a>@elseif ($label === 'Phone')<a href="tel:{{ $value }}">{{ $value }}</a>@else{{ $value }}@endif</dd></div>
            @endforeach
        </dl>
    </section>

    <div class="led-col">
        <section class="dsh-card">
            <header><h2>What they said</h2></header>
            <p class="led-msg">{{ $lead->message ?: 'No message left.' }}</p>
            @if ($services->isNotEmpty())<p class="led-want">Interested in <b>{{ $services->join(', ', ' and ') }}</b></p>@endif
        </section>

        <section class="dsh-card">
            <header><h2>Update</h2></header>
            <form method="POST" action="{{ route('crm.leads.update', $lead) }}" class="lfm">
                @csrf @method('PATCH')
                <div class="lfm-row">
                    <label>Stage
                        <select name="status">@foreach ($funnel as $s)<option value="{{ $s }}" @selected(old('status', $lead->status) === $s)>{{ $say($s) }}</option>@endforeach</select>
                    </label>
                    <label>Priority
                        <select name="priority">@foreach (['Urgent', 'High', 'Normal', 'Low'] as $p)<option @selected(old('priority', $lead->priority ?? 'Normal') === $p)>{{ $p }}</option>@endforeach</select>
                    </label>
                </div>
                <label>Notes, only your team sees these
                    <textarea name="admin_notes" rows="3" placeholder="Called, left a message. Wants a quote by Friday.">{{ old('admin_notes', $lead->admin_notes) }}</textarea>
                </label>
                @if ($errors->any())<p class="lfm-err" role="alert">{{ $errors->first() }}</p>@endif
                <div class="lfm-end"><button type="submit" class="dsh-btn">Save changes</button></div>
            </form>
        </section>
    </div>

    <div class="led-col">
        @can('discovery') @include('crm.discovery.lead-card') @endcan

        <section class="dsh-card">
            @if ($lead->status === 'Converted' && $lead->convertedClient)
                <header><h2>Now a client</h2></header>
                <p class="led-note">Their quotes, projects and invoices are on their client page.</p>
                <div class="led-acts"><a href="{{ route('crm.clients.show', $lead->convertedClient) }}" class="dsh-btn">Open client</a><button type="button" class="led-del" @click="del = true">Delete lead</button></div>
            @elseif (! $closed)
                <header><h2>Ready to work together?</h2></header>
                <p class="led-note">This makes them a client, so you can quote and invoice them.</p>
                <div class="led-acts">
                    <form method="POST" action="{{ route('crm.leads.convert', $lead) }}">@csrf<button type="submit" class="dsh-btn">Convert to client</button></form>
                    <button type="button" class="led-del" @click="del = true">Delete lead</button>
                </div>
            @else
                <header><h2>Closed</h2></header>
                <p class="led-note">Heard from them again? Change the stage to reopen this lead.</p>
                <div class="led-acts"><button type="button" class="led-del" @click="del = true">Delete lead</button></div>
            @endif
        </section>

        <section class="dsh-card">
            <header><h2>History</h2></header>
            @if ($history->isEmpty())
                <p class="led-note">Nothing has changed since it came in.</p>
            @else
                <ul class="led-log">
                    @foreach ($history as $h)
                        <li>{{ str_replace(' → ', ' to ', preg_replace('/\s*<[^>]+>/', '', $h->description)) }}<small>{{ $h->user->name ?? 'Website' }}, {{ $when($h->created_at) }}</small></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    {{-- outside the frosted cards: a fixed box inside one would be trapped in it --}}
    <div x-show="del" x-cloak class="crm-modal-overlay" @click.self="del = false" @keydown.escape.window="del = false">
        <div class="crm-modal led-modal" role="dialog" aria-modal="true" aria-labelledby="del-title">
            <h2 id="del-title">Delete this lead?</h2>
            <p>{{ $lead->name }} will be removed from your leads. A developer can restore it if you need it back.</p>
            <div class="led-acts">
                <form method="POST" action="{{ route('crm.leads.destroy', $lead) }}">@csrf @method('DELETE')<button type="submit" class="dsh-btn is-late">Delete lead</button></form>
                <button type="button" class="dsh-btn is-plain" @click="del = false">Keep it</button>
            </div>
        </div>
    </div>
</div>
</x-crm::layout>
