@php $n = $unscheduled->count(); @endphp
<x-crm.page title="Calendar" small="When work happens" data="{ see: null }">
    @push('head')<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css">@endpush
    <section class="dsh-card lds cal" aria-label="Calendar">
        <div id="crm-calendar"></div>
        <p class="rpt-key">@foreach (['Scheduled' => '#84b63a', 'Under way' => '#020e09', 'Finished' => '#4a7322', 'New' => '#b9d68c', 'Cancelled' => '#cdd4d0'] as $label => $c)<span style="--c: {{ $c }}">{{ $label }}</span>@endforeach</p>
    </section>
    <div class="led-col cal-side">
        <section class="dsh-card dsh-money"><div class="dsh-view"><h1 class="dsh-money__say"><span>{{ $todayJobs ? ($todayJobs === 1 ? 'One project today.' : "$todayJobs projects today.") : 'Nothing planned today.' }}</span> <span data-b>{{ $thisWeekJobs ? "$thisWeekJobs this week." : 'Nothing this week.' }} {{ $n ? "$n without a date." : '' }}</span></h1></div></section>
        <section class="dsh-card"><header><h2>Give a project a date</h2></header>
            @if (! $n)<p class="led-note">Every open project has a date.</p>
            @else
            <form method="POST" action="{{ route('crm.calendar.schedule') }}" class="lfm">@csrf
                @if ($errors->any())<p class="lfm-err" role="alert">Not saved yet. {{ $errors->first() }}</p>@endif
                <label>Project<select name="job_id" data-native required><option value="">Choose one</option>@foreach ($unscheduled as $j)<option value="{{ $j->job_id }}" @selected(old('job_id') === $j->job_id)>{{ $j->job_title }}{{ $j->client ? ', ' . ($j->client->company ?: rtrim($j->client->full_name, ' -')) : '' }}</option>@endforeach</select></label>
                <label>Starts<input type="datetime-local" name="scheduled_date" value="{{ old('scheduled_date') }}" required></label>
                <label>Ends<input type="datetime-local" name="scheduled_end" value="{{ old('scheduled_end') }}"></label>
                <label>Who does it<select name="team_member_id" data-native><option value="">Nobody yet</option>@foreach ($team as $m)<option value="{{ $m->id }}" @selected((string) old('team_member_id') === (string) $m->id)>{{ $m->name }}</option>@endforeach</select></label>
                <label>Repeats<select name="job_type" data-native><option value="Once-off">No, just once</option><option value="Recurring" @selected(old('job_type') === 'Recurring')>Yes</option></select></label>
                <label>Where<input name="location" value="{{ old('location') }}" maxlength="255"></label>
                <label>Notes<textarea name="notes" rows="2">{{ old('notes') }}</textarea></label>
                <div class="lfm-end"><button type="submit" class="dsh-btn">Add to calendar</button></div>
            </form>
            @endif
        </section>
    </div>
    <div x-show="see" x-cloak class="crm-modal-overlay" @cal-open.window="see = $event.detail" @click.self="see = null" @keydown.escape.window="see = null">
        <div class="crm-modal led-modal" role="dialog" aria-modal="true" aria-label="Project">
            <h2 x-text="see?.title"></h2>
            <dl class="led-dl"><template x-for="[k, v] in see?.rows ?? []" :key="k"><div><dt x-text="k"></dt><dd x-text="v"></dd></div></template></dl>
            <div class="led-acts"><a class="dsh-btn" x-show="see?.open" :href="see?.open">Open project</a><button type="button" class="dsh-btn is-plain" @click="see = null">Close</button></div>
        </div>
    </div>
    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const el = document.getElementById('crm-calendar');
        if (!window.FullCalendar) { el.textContent = 'The calendar couldn’t load. Check your connection and refresh.'; return; }
        const say = (d) => d ? d.toLocaleString('en-ZA', { dateStyle: 'medium', timeStyle: 'short' }) : 'Not set';
        const stage = { InProgress: 'Under way', Completed: 'Finished' }, small = matchMedia('(max-width: 760px)').matches;
        new FullCalendar.Calendar(el, {
            initialView: small ? 'listMonth' : 'dayGridMonth', firstDay: 1, height: small ? 'auto' : 640, nowIndicator: true, dayMaxEvents: 3,
            headerToolbar: small ? { left: 'title', right: 'prev,next' } : { left: 'title', right: 'today prev,next dayGridMonth,timeGridWeek,listMonth' },
            buttonText: { today: 'Today', month: 'Month', week: 'Week', list: 'List' }, noEventsContent: 'Nothing planned this month',
            events: @js(route('crm.calendar.events', [], false)),
            eventClick({ event }) {
                const p = event.extendedProps;
                dispatchEvent(new CustomEvent('cal-open', { detail: { title: event.title, open: p.open, rows: [['Client', p.client], ['Stage', stage[p.status] ?? p.status], ['Who', p.member], ['Starts', say(event.start)], ['Ends', say(event.end)], ['Where', p.location || 'Not set']] } }));
            },
        }).render();
    });
    </script>
    @endpush
</x-crm.page>
