<x-crm::layout title="Pipeline">
@php
    $initials = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $money = fn ($v) => 'R ' . number_format((float) $v, 0, '.', ' ');
    $hint = [
        'New'           => 'Reply within a day',
        'Contacted'     => 'Talked, not yet qualified',
        'Qualified'     => 'Real need and budget',
        'Proposal Sent' => 'Waiting on their decision',
        'Converted'     => 'Now a client',
        'Closed'        => 'Not going ahead',
    ];
@endphp

<div class="lxl-head">
    <div>
        <h1>Pipeline</h1>
        <p>Every lead by stage. Drag a card to move it; dropping on Converted makes it a client.</p>
    </div>
    <a href="{{ route('crm.leads.create') }}" class="lx-btn lx-btn--deep">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
        Add lead
    </a>
</div>

<div class="lxl-stats">
    <div class="lx-card lxl-stat"><span class="lx-k">Open leads</span><span class="lxl-stat__v" data-stat="open">{{ $stats['open'] }}</span><span class="lxl-stat__s">in the funnel</span></div>
    <div class="lx-card lxl-stat"><span class="lx-k">Open budget</span><span class="lxl-stat__v">{{ $money($stats['value']) }}</span><span class="lxl-stat__s">where a budget was given</span></div>
    <div class="lx-card lxl-stat {{ $stats['stale'] ? 'lxl-stat--alert' : '' }}"><span class="lx-k">Stale</span><span class="lxl-stat__v">{{ $stats['stale'] }}</span><span class="lxl-stat__s">over 3 days in New or Contacted</span></div>
    <div class="lx-card lxl-stat"><span class="lx-k">Urgent or high</span><span class="lxl-stat__v">{{ $stats['urgent'] }}</span><span class="lxl-stat__s">priority, still open</span></div>
</div>

<form method="GET" class="lxp-tools" role="search">
    <div class="lx-search">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Find a lead" aria-label="Find a lead">
    </div>
    <select name="source" onchange="this.form.submit()" aria-label="Source">
        <option value="">All sources</option>
        @foreach ($sources as $k => $label)<option value="{{ $k }}" @selected(request('source') === $k)>{{ $label }}</option>@endforeach
    </select>
    @if (request('q') || request('source'))<a href="{{ route('crm.pipeline') }}" class="lx-link" style="font-weight:500">Clear</a>@endif
    <span class="lxp-tools__note">Converted and closed show the last 90 days.</span>
</form>

<div class="lxp-board" id="lxp-board" data-move="{{ url('luminii/pipeline/__ID__/move') }}">
    @foreach ($columns as $status => $leads)
        @php $slug = \Illuminate\Support\Str::slug($status); @endphp
        <section class="lxp-col lxp-col--{{ $slug }}" data-status="{{ $status }}" aria-label="{{ $status }}">
            <header class="lxp-col__head">
                <div>
                    <h2><i></i>{{ $status }} <em data-count>{{ $leads->count() }}</em></h2>
                    <p>{{ $hint[$status] ?? '' }}</p>
                </div>
                <span class="lxp-col__sum" data-sum>{{ $leads->sum('budget') > 0 ? $money($leads->sum('budget')) : '' }}</span>
            </header>
            <div class="lxp-col__body" data-drop>
                @foreach ($leads as $lead)
                    @php
                        [$action, $tone] = \App\Http\Controllers\Crm\LeadsController::nextAction($lead);
                        $stale = \App\Http\Controllers\Crm\PipelineController::isStale($lead);
                        $svcs = collect($lead->services_interested)->filter();
                        $prio = strtolower($lead->priority ?? 'normal');
                    @endphp
                    <article class="lxp-card lxp-card--{{ $prio }}" draggable="true" tabindex="0"
                             data-id="{{ $lead->lead_id }}" data-budget="{{ (float) $lead->budget }}" data-url="{{ route('crm.leads.show', $lead) }}"
                             aria-label="{{ $lead->name }}, {{ $status }}">
                        <div class="lxp-card__top">
                            <span class="lx-initials">{{ $initials($lead->name) }}</span>
                            <div class="lxp-card__who">
                                <a href="{{ route('crm.leads.show', $lead) }}" draggable="false">{{ \Illuminate\Support\Str::limit($lead->name, 26) }}</a>
                                <small>{{ \Illuminate\Support\Str::limit($lead->company ?: ($lead->email ?: $lead->phone), 28) }}</small>
                            </div>
                            <span class="lxp-stale" @if (! $stale) hidden @endif>Stale</span>
                        </div>
                        <div class="lxp-card__pills">
                            <span class="lxp-pill">{{ $sources[$lead->source] ?? ucfirst((string) $lead->source) }}</span>
                            <span class="lx-prio lx-prio--{{ $prio }}">{{ $lead->priority ?? 'Normal' }}</span>
                            @if ($lead->budget)<span class="lxp-pill lxp-pill--money">{{ $money($lead->budget) }}</span>@endif
                        </div>
                        @if ($svcs->isNotEmpty())
                            <div class="lxp-card__svcs">@foreach ($svcs->take(3) as $s)<span>{{ $s }}</span>@endforeach</div>
                        @endif
                        <div class="lxp-card__foot">
                            <span class="lx-pill lx-pill--{{ $tone }}" data-action>{{ $action }}</span>
                            <span class="lxp-card__age" title="{{ $lead->created_at->tz('Africa/Johannesburg')->format('d M Y H:i') }}">{{ $lead->created_at->diffForHumans(null, true, true) }}</span>
                        </div>
                        <label class="lxp-card__move">
                            <span class="sr-only">Move {{ $lead->name }} to</span>
                            <select data-move-select aria-label="Move {{ $lead->name }} to">
                                @foreach ($funnel as $s)<option value="{{ $s }}" @selected($s === $status)>{{ $s === $status ? 'Move to…' : $s }}</option>@endforeach
                            </select>
                        </label>
                    </article>
                @endforeach
                <p class="lxp-empty" @if ($leads->isNotEmpty()) hidden @endif>Drop a lead here</p>
            </div>
        </section>
    @endforeach
</div>

<div class="lxp-toast" id="lxp-toast" role="status" aria-live="polite" hidden></div>

@push('scripts')
<script>
(() => {
    const board = document.getElementById('lxp-board');
    const toast = document.getElementById('lxp-toast');
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const fmt = (v) => v > 0 ? 'R ' + Math.round(v).toLocaleString('en-ZA').replace(/,/g, ' ') : '';
    let dragged = null, toastTimer;

    const say = (html, bad) => {
        toast.innerHTML = html; toast.hidden = false; toast.classList.toggle('is-bad', !!bad);
        clearTimeout(toastTimer); toastTimer = setTimeout(() => toast.hidden = true, 4500);
    };

    // column counts, budget sums and the empty hint
    const tally = () => board.querySelectorAll('.lxp-col').forEach((col) => {
        const cards = col.querySelectorAll('.lxp-card');
        col.querySelector('[data-count]').textContent = cards.length;
        col.querySelector('[data-sum]').textContent = fmt([...cards].reduce((n, c) => n + Number(c.dataset.budget || 0), 0));
        col.querySelector('.lxp-empty').hidden = cards.length > 0;
    });

    // put the card in its new column, save it; put it back if the save fails
    const move = async (card, col) => {
        const from = card.closest('.lxp-col'), next = card.nextElementSibling, status = col.dataset.status;
        if (from === col) return;
        col.querySelector('[data-drop]').prepend(card);
        card.classList.add('is-saving');
        tally();
        try {
            const res = await fetch(board.dataset.move.replace('__ID__', card.dataset.id), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ status }),
            });
            if (!res.ok) throw new Error(res.status);
            const d = await res.json();
            const pill = card.querySelector('[data-action]');
            pill.textContent = d.action; pill.className = 'lx-pill lx-pill--' + d.tone;
            card.querySelector('.lxp-stale').hidden = !d.stale;
            card.querySelector('[data-move-select]').querySelectorAll('option').forEach((o) => {
                o.selected = o.value === d.status; o.textContent = o.value === d.status ? 'Move to…' : o.value;
            });
            say(d.client ? d.message + ' <a href="' + d.client + '">Open client →</a>' : d.message);
        } catch (e) {
            from.querySelector('[data-drop]').insertBefore(card, next && next.parentNode ? next : null);
            tally();
            say('That move didn’t save. Please try again.', true);
        } finally {
            card.classList.remove('is-saving');
        }
    };

    // drag and drop (mouse and trackpad)
    board.addEventListener('dragstart', (e) => {
        const card = e.target.closest('.lxp-card'); if (!card) return;
        dragged = card; card.classList.add('is-dragging');
        e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', card.dataset.id);
    });
    board.addEventListener('dragend', () => {
        dragged && dragged.classList.remove('is-dragging'); dragged = null;
        board.querySelectorAll('.is-over').forEach((c) => c.classList.remove('is-over'));
    });
    board.addEventListener('dragover', (e) => {
        const col = e.target.closest('.lxp-col'); if (!col || !dragged) return;
        e.preventDefault(); e.dataTransfer.dropEffect = 'move';
        board.querySelectorAll('.is-over').forEach((c) => c !== col && c.classList.remove('is-over'));
        col.classList.add('is-over');
    });
    board.addEventListener('dragleave', (e) => {
        const col = e.target.closest('.lxp-col');
        if (col && !col.contains(e.relatedTarget)) col.classList.remove('is-over');
    });
    board.addEventListener('drop', (e) => {
        const col = e.target.closest('.lxp-col'); if (!col || !dragged) return;
        e.preventDefault(); col.classList.remove('is-over'); move(dragged, col);
    });

    // the card's "Move to…" menu (touch screens and keyboards)
    board.addEventListener('change', (e) => {
        if (!e.target.matches('[data-move-select]')) return;
        const card = e.target.closest('.lxp-card');
        move(card, board.querySelector('.lxp-col[data-status="' + CSS.escape(e.target.value) + '"]'));
    });

    // click or Enter on a card opens the lead
    board.addEventListener('click', (e) => {
        if (e.target.closest('a, select, label')) return;
        const card = e.target.closest('.lxp-card'); if (card) location.href = card.dataset.url;
    });
    board.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.matches('.lxp-card')) location.href = e.target.dataset.url;
    });
})();
</script>
@endpush
</x-crm::layout>
