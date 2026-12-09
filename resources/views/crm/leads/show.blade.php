<x-crm::layout title="Lead: {{ $lead->name }}">
@php
    [$action, $tone] = \App\Http\Controllers\Crm\LeadsController::nextAction($lead);
    $initials = collect(preg_split('/\s+/', trim((string) $lead->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $services = collect($lead->services_interested)->filter();
    $at = array_search($lead->status, $funnel, true);
    $phoneDigits = preg_replace('/\D+/', '', (string) $lead->phone);
    $wa = $phoneDigits ? (str_starts_with($phoneDigits, '0') ? '27' . substr($phoneDigits, 1) : $phoneDigits) : null;
    $tz = 'Africa/Johannesburg';
    $prio = strtolower($lead->priority ?? 'normal');
@endphp

<a href="{{ route('crm.leads.index') }}" class="lxl-crumb">← Leads</a>

<div class="lxl-hero">
    <span class="lx-initials">{{ $initials }}</span>
    <div>
        <h1>{{ $lead->name }}</h1>
        <div class="lxl-hero__meta">
            <span class="lx-pill lx-pill--{{ \Illuminate\Support\Str::slug($lead->status) }}">{{ $lead->status }}</span>
            <span class="lx-pill lx-pill--{{ $tone }}">{{ $action }}</span>
            <span>{{ $lead->company ? $lead->company . ' · ' : '' }}{{ $sources[$lead->source] ?? ucfirst((string) $lead->source) }} · {{ $lead->created_at->diffForHumans() }}</span>
            <span class="lxl-id">{{ $lead->lead_id }}</span>
        </div>
    </div>
    <div class="lxl-hero__acts" x-data="{ del: false }">
        @if ($lead->status === 'Converted' && $lead->convertedClient)
            <a href="{{ route('crm.clients.show', $lead->convertedClient) }}" class="lx-btn lx-btn--ghost">Open client →</a>
        @elseif ($lead->status !== 'Closed')
            <form method="POST" action="{{ route('crm.leads.convert', $lead) }}">@csrf
                <button type="submit" class="lx-btn lx-btn--deep">Convert to client</button>
            </form>
        @endif
        <button type="button" class="lx-btn lx-btn--danger" @click="del = true">Delete</button>

        <div x-show="del" x-cloak class="crm-modal-overlay" @click.self="del = false" @keydown.escape.window="del = false">
            <div class="crm-modal" style="max-width:420px">
                <div class="crm-modal-header"><h3 class="crm-modal-title">Delete this lead?</h3></div>
                <div class="crm-modal-body"><p style="font-size:.9rem;color:var(--lx-ink-2)"><strong>{{ $lead->name }}</strong> will be removed from your leads. It can be restored from the database if needed.</p></div>
                <div class="crm-modal-footer">
                    <button type="button" class="lx-btn lx-btn--ghost lx-btn--sm" @click="del = false">Cancel</button>
                    <form method="POST" action="{{ route('crm.leads.destroy', $lead) }}">@csrf @method('DELETE')
                        <button type="submit" class="lx-btn lx-btn--danger lx-btn--sm">Delete lead</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- where it is in the funnel --}}
<div class="lxl-funnel" aria-label="Funnel">
    @foreach ($funnel as $k => $step)
        <div class="lxl-funnel__step {{ $at !== false && $k < $at ? 'is-done' : '' }} {{ $k === $at ? 'is-now' : '' }}" @if ($k === $at) aria-current="step" @endif><i></i>{{ $step }}</div>
    @endforeach
</div>

<div class="lxl-cols">
    <div style="display:grid;gap:1.25rem">
        <section class="lx-card">
            <div class="lx-card__head"><h2 class="lx-card__title">What they said</h2></div>
            <div class="lxl-body" style="display:grid;gap:1.1rem">
                <p class="lxl-msg">{{ $lead->message ?: 'No message left.' }}</p>
                @if ($services->isNotEmpty())
                    <div><span class="lx-k">Interested in</span><div class="lxl-chips" style="margin-top:.5rem">@foreach ($services as $s)<span class="lxl-chip">{{ $s }}</span>@endforeach</div></div>
                @endif
            </div>
        </section>

        <section class="lx-card">
            <div class="lx-card__head"><h2 class="lx-card__title">Update</h2></div>
            <form method="POST" action="{{ route('crm.leads.update', $lead) }}" class="lxl-body lxl-form">
                @csrf @method('PATCH')
                <div class="lxl-form__row">
                    <label>Status
                        <select name="status">@foreach ($funnel as $s)<option @selected(old('status', $lead->status) === $s)>{{ $s }}</option>@endforeach</select>
                    </label>
                    <label>Priority
                        <select name="priority">@foreach (['Urgent', 'High', 'Normal', 'Low'] as $p)<option @selected(old('priority', $lead->priority ?? 'Normal') === $p)>{{ $p }}</option>@endforeach</select>
                    </label>
                </div>
                <label>Notes (only your team sees these)
                    <textarea name="admin_notes" placeholder="Called, left a message. Wants a quote by Friday.">{{ old('admin_notes', $lead->admin_notes) }}</textarea>
                </label>
                @if ($errors->any())<p class="lxl-err">{{ $errors->first() }}</p>@endif
                <div><button type="submit" class="lx-btn lx-btn--deep lx-btn--sm">Save</button></div>
            </form>
        </section>

        <section class="lx-card">
            <div class="lx-card__head"><h2 class="lx-card__title">History</h2></div>
            @if ($history->isEmpty())
                <p class="lxd-empty">No changes recorded yet.</p>
            @else
                <ul class="lxd-feed">
                    @foreach ($history as $h)
                        <li>
                            <span class="lxd-feed__ico" style="background:var(--lx-mint);color:var(--lx-deep)">{{ $h->user ? mb_strtoupper(mb_substr($h->user->name, 0, 1)) : 'W' }}</span>
                            <p class="lxd-feed__txt"><b>{{ $h->user->name ?? 'Website' }}</b> {{ preg_replace('/\s*<[^>]+>/', '', $h->description) }}<span class="lxd-feed__time">{{ $h->created_at->tz($tz)->format('d M Y, H:i') }}</span></p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <aside style="display:grid;gap:1.25rem">
        <section class="lx-card">
            <div class="lx-card__head"><h2 class="lx-card__title">Reach them</h2></div>
            <div class="lxl-body" style="padding-top:.9rem">
                <div class="lxl-quick">
                    @if ($lead->email)
                        <a href="mailto:{{ $lead->email }}?subject={{ rawurlencode('Your enquiry with ShiftTech') }}">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/></svg>Email</a>
                    @endif
                    @if ($lead->phone)
                        <a href="tel:{{ $lead->phone }}">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/></svg>Call</a>
                        <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/></svg>WhatsApp</a>
                    @endif
                </div>
            </div>
        </section>

        <section class="lx-card">
            <div class="lx-card__head"><h2 class="lx-card__title">Details</h2></div>
            <div class="lxl-body" style="padding-top:.6rem">
                <dl class="lxl-dl">
                    <div><dt>Email</dt><dd>@if ($lead->email)<a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a>@else—@endif</dd></div>
                    <div><dt>Phone</dt><dd>{{ $lead->phone ?: '—' }}</dd></div>
                    <div><dt>Company</dt><dd>{{ $lead->company ?: '—' }}</dd></div>
                    <div><dt>Budget</dt><dd>{{ $lead->budget ? 'R ' . number_format($lead->budget, 0, '.', ' ') : '—' }}</dd></div>
                    <div><dt>Source</dt><dd>{{ $sources[$lead->source] ?? ucfirst((string) $lead->source) }}</dd></div>
                    <div><dt>Priority</dt><dd><span class="lx-prio lx-prio--{{ $prio }}">{{ $lead->priority ?? 'Normal' }}</span></dd></div>
                    <div><dt>Received</dt><dd>{{ $lead->created_at->tz($tz)->format('d M Y, H:i') }}</dd></div>
                    @if ($lead->contacted_at)<div><dt>First contacted</dt><dd>{{ $lead->contacted_at->tz($tz)->format('d M Y, H:i') }}</dd></div>@endif
                    @if ($lead->assignedTo)<div><dt>Assigned to</dt><dd>{{ $lead->assignedTo->name }}</dd></div>@endif
                    <div><dt>Lead ID</dt><dd class="lxl-id">{{ $lead->lead_id }}</dd></div>
                </dl>
            </div>
        </section>
    </aside>
</div>
</x-crm::layout>
