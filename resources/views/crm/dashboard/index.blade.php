<x-crm::layout title="Dashboard">
@php
    // a smooth trend line + soft fill for the KPI cards (values oldest first)
    $spark = function (array $vals, string $id) {
        $w = 240; $h = 54; $n = max(count($vals) - 1, 1);
        $max = max(max($vals ?: [0]), 1);
        $pts = [];
        foreach (array_values($vals) as $k => $v) $pts[] = [round($k / $n * $w, 1), round($h - 6 - ($v / $max) * ($h - 14), 1)];
        $d = 'M' . $pts[0][0] . ',' . $pts[0][1];
        for ($k = 1; $k < count($pts); $k++) {
            $mx = round(($pts[$k - 1][0] + $pts[$k][0]) / 2, 1);
            $d .= " C{$mx},{$pts[$k-1][1]} {$mx},{$pts[$k][1]} {$pts[$k][0]},{$pts[$k][1]}";
        }
        return '<svg class="lxd-kpi__spark" viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="none" aria-hidden="true">'
            . '<defs><linearGradient id="' . $id . '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#84b63a" stop-opacity=".28"/><stop offset="1" stop-color="#84b63a" stop-opacity="0"/></linearGradient></defs>'
            . '<path d="' . $d . ' L' . $w . ',' . $h . ' L0,' . $h . ' Z" fill="url(#' . $id . ')"/>'
            . '<path d="' . $d . '" fill="none" stroke="#5e8c00" stroke-width="1.8" vector-effect="non-scaling-stroke"/></svg>';
    };
    $kpiIco = [
        'cash'  => 'M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z',
        'lead'  => 'M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75',
        'quote' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
        'alert' => 'M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z',
    ];
    $statusPill = fn ($s) => 'lx-pill lx-pill--' . \Illuminate\Support\Str::slug($s);
    $initials = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $money = fn ($v) => 'R ' . number_format((float) $v, 0, '.', ' ');
    $feedTone = ['Lead' => ['#eaf2fb', '#2f6fb3'], 'Invoice' => ['#e8f5ec', '#2f8a4f'], 'Quote' => ['#eef6e2', '#5e8c00'], 'Job' => ['#e7f0ec', '#00302e'], 'RecurringInvoice' => ['#e8f5ec', '#2f8a4f']];
@endphp

{{-- ── Greeting ── --}}
<div class="lxd-hello lxd-rise">
    <div>
        <p class="lxd-hello__date">{{ $now->format('l, j F') }}</p>
        <h1>{{ $greeting }}, <span>{{ explode(' ', auth()->user()->name)[0] }}</span></h1>
    </div>
    <div class="lxd-hello__acts">
        <a href="{{ route('crm.leads.index') }}" class="lx-btn lx-btn--ghost">View leads</a>
        <a href="{{ route('crm.quotes.create') }}" class="lx-btn lx-btn--deep">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
            New quote
        </a>
    </div>
</div>

<div class="lxd-grid">

    {{-- ── KPI cards ── --}}
    @foreach ($kpis as $i => $k)
        <a href="{{ $k['href'] }}" class="lx-card lxd-kpi lxd-span-3 lxd-rise {{ !empty($k['alert']) ? 'lxd-kpi--alert' : '' }}" style="--i: {{ $i + 1 }}">
            <div class="lxd-kpi__top">
                <span class="lxd-kpi__label">
                    <span class="lxd-kpi__ico"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $kpiIco[$k['icon']] }}"/></svg></span>
                    {{ $k['label'] }}
                </span>
                @if ($k['trend'] !== null)
                    <span class="lxd-kpi__trend"><b class="{{ $k['trend'] >= 0 ? 'up' : 'down' }}">{{ $k['trend'] >= 0 ? '↗' : '↘' }} {{ abs($k['trend']) }}%</b> vs last month</span>
                @endif
            </div>
            <span class="lxd-kpi__value">{{ $k['value'] }}</span>
            <span class="lxd-kpi__sub">{{ $k['sub'] }}</span>
            {!! $spark($k['spark'], 'sp' . $i) !!}
        </a>
    @endforeach

    {{-- ── Invoiced this year: bars ── --}}
    <section class="lx-card lxd-income lxd-span-5 lxd-rise" style="--i: 5" aria-labelledby="inc-h">
        <div>
            <h2 class="lx-card__title" id="inc-h">Invoiced in {{ $income['year'] }}</h2>
            <div class="lxd-income__big">
                <strong>{{ $money($income['total']) }}</strong>
                @if ($income['change'] !== null)
                    <span class="lxd-chip {{ $income['change'] < 0 ? 'down' : '' }}">{{ $income['change'] >= 0 ? '+' : '' }}{{ $income['change'] }}%</span>
                @endif
            </div>
            <p class="lxd-income__note">
                @if ($income['change'] !== null)
                    {{ $income['change'] >= 0 ? 'Ahead of' : 'Behind' }} the same point last year by {{ abs($income['change']) }}%.
                @else
                    Your first invoices of the year will show here.
                @endif
            </p>
            <div class="lxd-target">
                <div class="lxd-target__row"><span>Collected this month</span><span><b>{{ $income['progress'] }}%</b></span></div>
                <div class="lxd-target__bar"><i style="width: {{ $income['progress'] }}%"></i></div>
                <div class="lxd-target__row"><span><b>{{ $money($income['collected']) }}</b> collected</span><span>of {{ $money($income['invoiced']) }} invoiced</span></div>
            </div>
        </div>
        <div class="lxd-bars" role="img" aria-label="Invoiced per month, last five months">
            @foreach ($income['bars'] as $b)
                <div class="lxd-bar {{ $b['now'] ? 'is-now' : '' }}" title="{{ $b['m'] }}: {{ $money($b['v']) }}">
                    <span class="lxd-bar__pct">@if ($b['pct'] !== null){{ $b['pct'] >= 0 ? '↗' : '↘' }} {{ abs(round($b['pct'])) }}%@else&nbsp;@endif</span>
                    <span class="lxd-bar__col"><i data-h="{{ max($b['h'], $b['v'] > 0 ? 4 : 0) }}"></i></span>
                    <span class="lxd-bar__m">{{ $b['m'] }}</span>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ── Collected: area chart (week / month / year) ── --}}
    <section class="lx-card lxd-trend lxd-span-7 lxd-rise" style="--i: 6" aria-labelledby="tr-h"
             x-data="lxdTrend(@js($trend))">
        <div class="lxd-trend__head">
            <div>
                <h2 class="lx-card__title" id="tr-h">Collected</h2>
                <p class="lxd-trend__big"><strong x-text="fmt(total)"></strong><span class="lx-card__sub" x-text="caption"></span></p>
            </div>
            <div class="lxd-tabs" role="tablist" aria-label="Period">
                <template x-for="p in ['week','month','year']" :key="p">
                    <button type="button" role="tab" :aria-selected="period === p" :class="period === p ? 'is-on' : ''" @click="show(p)" x-text="p[0].toUpperCase() + p.slice(1)"></button>
                </template>
            </div>
        </div>
        <div class="lxd-trend__chart"><canvas x-ref="c" aria-label="Collected revenue chart"></canvas></div>
    </section>

    {{-- ── Calendar ── --}}
    <section class="lx-card lxd-cal lxd-span-5 lxd-rise" style="--i: 7" aria-labelledby="cal-h" x-data="lxdCal(@js($cal))">
        <div>
            <div class="lxd-cal__head">
                <h2 class="lxd-cal__month" id="cal-h" x-text="title"></h2>
                <div class="lxd-cal__nav">
                    <button type="button" @click="move(-1)" :disabled="ym <= min" aria-label="Previous month">‹</button>
                    <button type="button" @click="move(1)" :disabled="ym >= max" aria-label="Next month">›</button>
                </div>
            </div>
            <div class="lxd-cal__grid">
                <template x-for="d in ['Mon','Tue','Wed','Thu','Fri','Sat','Sun']"><span class="lxd-cal__dow" x-text="d"></span></template>
                <template x-for="c in cells" :key="c.key">
                    <button type="button" class="lxd-cal__day"
                            :class="{ 'is-out': !c.inMonth, 'is-today': c.date === today, 'has-items': c.items.length }"
                            @click="c.items.length && (pick = c.date)" :aria-label="c.date + (c.items.length ? ', ' + c.items.length + ' items' : '')">
                        <span x-text="c.day"></span>
                        <span class="lxd-cal__dots"><template x-for="t in c.types"><i :class="'lxd-dot--' + t"></i></template></span>
                    </button>
                </template>
            </div>
        </div>
        <div class="lxd-legend">
            <div class="lxd-legend__row"><i class="lxd-dot--job"></i> Jobs <b x-text="count('job')"></b></div>
            <div class="lxd-legend__row"><i class="lxd-dot--due"></i> Invoices due <b x-text="count('due')"></b></div>
            <div class="lxd-legend__row"><i class="lxd-dot--lead"></i> New leads <b x-text="count('lead')"></b></div>
            <div class="lxd-day-list" x-show="pick" x-cloak>
                <span class="lx-k" x-text="pickTitle"></span>
                <template x-for="it in (items[pick] || [])"><a :href="it.u"><i :class="'lxd-dot--' + it.t" style="width:7px;height:7px;border-radius:50%;flex:none"></i><span x-text="it.l"></span></a></template>
            </div>
        </div>
    </section>

    {{-- ── Leads to act on ── --}}
    <section class="lx-card lxd-span-4 lxd-rise" style="--i: 8; overflow: hidden" aria-labelledby="ld-h">
        <div class="lx-card__head">
            <div>
                <h2 class="lx-card__title" id="ld-h">Leads to act on</h2>
                <p class="lx-card__sub">{{ (int) ($leadStatus['New'] ?? 0) }} new · {{ (int) ($leadStatus['Contacted'] ?? 0) }} contacted · {{ (int) ($leadStatus['Qualified'] ?? 0) }} qualified</p>
            </div>
            <a href="{{ route('crm.leads.index') }}" class="lx-link">All leads →</a>
        </div>
        @if ($openLeads->isEmpty())
            <p class="lxd-empty">No open leads. New enquiries from the website land here.</p>
        @else
            <table class="lxd-table" style="margin-top:.6rem">
                <thead><tr><th>Lead</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($openLeads as $l)
                    <tr onclick="location.href='{{ route('crm.leads.show', $l) }}'">
                        <td>
                            <div class="who">
                                <span class="lx-initials">{{ $initials($l->name) }}</span>
                                <span><b>{{ \Illuminate\Support\Str::limit($l->name, 22) }}</b><small>{{ \Illuminate\Support\Str::limit($l->company ?: (collect($l->services_interested)->first() ?: $l->email), 26) }}</small></span>
                            </div>
                        </td>
                        <td><span class="{{ $statusPill($l->status) }}">{{ $l->status }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>

    {{-- ── Next up (dark) ── --}}
    <section class="lxd-next lxd-span-3 lxd-rise" style="--i: 9" aria-labelledby="nx-h">
        @if ($next)
            <span class="lxd-next__k">{{ $next['kicker'] }}</span>
            <h2 class="lxd-next__t" id="nx-h">{{ $next['title'] }}</h2>
            <div class="lxd-next__meta">
                <div><span>{{ $next['a'][0] }}</span><b>{{ $next['a'][1] }}</b></div>
                <div><span>{{ $next['b'][0] }}</span><b>{{ \Illuminate\Support\Str::limit($next['b'][1], 24) }}</b></div>
                <p class="lxd-next__p">{{ $next['p'] }}</p>
            </div>
            <div class="lxd-next__foot">
                <span class="lxd-next__due">{{ $next['dueL'] }}<b>{{ $next['due'] }}</b></span>
                <a href="{{ $next['url'] }}" class="lx-btn lx-btn--white lx-btn--sm">{{ $next['cta'] }} →</a>
            </div>
        @else
            <span class="lxd-next__k">Next up</span>
            <h2 class="lxd-next__t" id="nx-h">All caught up.</h2>
            <p class="lxd-next__p" style="margin-top:.75rem">No overdue invoices, open leads or upcoming jobs. A good moment to follow up an old client.</p>
            <div class="lxd-next__foot"><span></span><a href="{{ route('crm.clients.index') }}" class="lx-btn lx-btn--white lx-btn--sm">Clients →</a></div>
        @endif
    </section>

    {{-- ── Activity ── --}}
    <section class="lx-card lxd-span-4 lxd-rise" style="--i: 10" aria-labelledby="ac-h">
        <div class="lx-card__head"><h2 class="lx-card__title" id="ac-h">Recent activity</h2></div>
        @if ($activity->isEmpty())
            <p class="lxd-empty">Nothing yet.</p>
        @else
            <ul class="lxd-feed">
                @foreach ($activity as $a)
                    @php [$bg, $fg] = $feedTone[$a->entity_type] ?? ['#f6f8f7', 'rgb(16 32 27 / .6)']; @endphp
                    <li>
                        <span class="lxd-feed__ico" style="background: {{ $bg }}; color: {{ $fg }}">
                            @if ($a->user){{ $initials($a->user->name) }}@else<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>@endif
                        </span>
                        <p class="lxd-feed__txt">
                            <b>{{ $a->user->name ?? 'Website' }}</b> {{ \Illuminate\Support\Str::limit(preg_replace('/\s*<[^>]+>/', '', $a->description), 90) }}
                            <span class="lxd-feed__time">{{ $a->created_at->diffForHumans() }}</span>
                        </p>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- ── Open quotes ── --}}
    <section class="lx-card lxd-span-4 lxd-rise" style="--i: 11; overflow: hidden" aria-labelledby="qt-h">
        <div class="lx-card__head">
            <h2 class="lx-card__title" id="qt-h">Open quotes</h2>
            <a href="{{ route('crm.quotes.index') }}" class="lx-link">All quotes →</a>
        </div>
        @if ($quotes->isEmpty())
            <p class="lxd-empty">No quotes waiting.</p>
        @else
            <table class="lxd-table" style="margin-top:.6rem">
                <thead><tr><th>Client</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($quotes as $q)
                    <tr onclick="location.href='{{ route('crm.quotes.show', $q) }}'">
                        <td><div class="who"><span><b>{{ \Illuminate\Support\Str::limit($q->client->full_name ?? '—', 20) }}</b><small>{{ $q->quote_id }}</small></span></div></td>
                        <td style="font-weight:600;color:var(--lx-ink)">{{ $money($q->grand_total) }}</td>
                        <td><span class="lx-pill {{ $q->status === 'Sent' ? 'lx-pill--info' : 'lx-pill--gray' }}">{{ $q->status }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>

    {{-- ── Upcoming jobs ── --}}
    <section class="lx-card lxd-span-4 lxd-rise" style="--i: 12; overflow: hidden" aria-labelledby="jb-h">
        <div class="lx-card__head">
            <h2 class="lx-card__title" id="jb-h">Upcoming jobs</h2>
            <a href="{{ route('crm.jobs.index') }}" class="lx-link">All jobs →</a>
        </div>
        @if ($jobs->isEmpty())
            <p class="lxd-empty">No jobs booked. Turn an accepted quote into a job to see it here.</p>
        @else
            <table class="lxd-table" style="margin-top:.6rem">
                <thead><tr><th>Job</th><th>When</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($jobs as $j)
                    <tr onclick="location.href='{{ route('crm.jobs.show', $j) }}'">
                        <td><div class="who"><span><b>{{ \Illuminate\Support\Str::limit($j->job_title, 22) }}</b><small>{{ $j->client->full_name ?? '—' }}</small></span></div></td>
                        <td>{{ $j->job_date_time ? $j->job_date_time->tz('Africa/Johannesburg')->format('d M') : 'Not set' }}</td>
                        <td><span class="lx-pill {{ $j->job_status === 'InProgress' ? 'lx-pill--primary' : 'lx-pill--info' }}">{{ $j->job_status === 'InProgress' ? 'In progress' : $j->job_status }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>

</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script>
    const lxdFmt = (v) => 'R ' + (v >= 100000 ? (v / 1000).toLocaleString('en-ZA', { maximumFractionDigits: 1 }) + 'k' : Math.round(v).toLocaleString('en-ZA'));

    // the area chart: one dataset, switched between week / month / year
    function lxdTrend(data) {
        return {
            data, period: 'month', chart: null,
            get total() { return this.data[this.period].total; },
            get caption() { return { week: 'last 12 weeks', month: 'last 12 months', year: 'last 5 years' }[this.period]; },
            fmt: lxdFmt,
            init() { this.$nextTick(() => this.draw()); },
            show(p) { this.period = p; this.draw(); },
            draw() {
                const s = this.data[this.period], ctx = this.$refs.c.getContext('2d');
                const g = ctx.createLinearGradient(0, 0, 0, this.$refs.c.parentNode.clientHeight || 260);
                g.addColorStop(0, 'rgba(132,182,58,.32)'); g.addColorStop(1, 'rgba(132,182,58,0)');
                const cfg = {
                    type: 'line',
                    data: { labels: s.labels, datasets: [{ data: s.values, fill: true, backgroundColor: g, borderColor: '#00302e', borderWidth: 2.2, tension: .42,
                        pointRadius: 0, pointHoverRadius: 6, pointHoverBackgroundColor: '#84b63a', pointHoverBorderColor: '#fff', pointHoverBorderWidth: 3 }] },
                    options: {
                        responsive: true, maintainAspectRatio: false, animation: { duration: 700, easing: 'easeOutQuart' },
                        interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { display: false }, tooltip: {
                            backgroundColor: '#07181a', padding: 10, cornerRadius: 10, displayColors: false,
                            titleFont: { family: 'Inter', weight: '600', size: 12 }, bodyFont: { family: 'Inter', size: 12 },
                            callbacks: { title: (i) => i[0].label, label: (i) => lxdFmt(i.raw) } } },
                        scales: {
                            x: { grid: { display: false }, border: { display: false }, ticks: { color: 'rgba(16,32,27,.42)', font: { family: 'Inter', size: 11 } } },
                            y: { beginAtZero: true, border: { display: false }, grid: { color: 'rgba(16,32,27,.06)' },
                                 ticks: { color: 'rgba(16,32,27,.42)', font: { family: 'Inter', size: 11 }, maxTicksLimit: 5, callback: (v) => 'R' + (v >= 1000 ? (v / 1000) + 'k' : v) } },
                        },
                    },
                };
                if (this.chart) this.chart.destroy();
                this.chart = new Chart(ctx, cfg);
            },
        };
    }

    // the calendar: month grid (Monday first), dots per day, click a day to list its items
    function lxdCal(c) {
        return {
            items: c.items, today: c.today, ym: c.month, min: c.min, max: c.max, pick: null,
            get title() { const [y, m] = this.ym.split('-').map(Number); return new Date(y, m - 1, 1).toLocaleString('en-ZA', { month: 'long', year: 'numeric' }); },
            get pickTitle() { return this.pick ? new Date(this.pick + 'T00:00').toLocaleDateString('en-ZA', { weekday: 'long', day: 'numeric', month: 'long' }) : ''; },
            move(d) { const [y, m] = this.ym.split('-').map(Number); const t = new Date(y, m - 1 + d, 1); this.ym = t.getFullYear() + '-' + String(t.getMonth() + 1).padStart(2, '0'); this.pick = null; },
            iso(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); },
            get cells() {
                const [y, m] = this.ym.split('-').map(Number), first = new Date(y, m - 1, 1);
                const start = new Date(first); start.setDate(1 - ((first.getDay() + 6) % 7));
                const out = [];
                for (let k = 0; k < 42; k++) {
                    const d = new Date(start); d.setDate(start.getDate() + k);
                    const key = this.iso(d), its = this.items[key] || [];
                    out.push({ key, date: key, day: d.getDate(), inMonth: d.getMonth() === m - 1, items: its, types: [...new Set(its.map((i) => i.t))] });
                }
                // drop a sixth row that is all next month
                return out.slice(35).every((x) => !x.inMonth) ? out.slice(0, 35) : out;
            },
            count(t) { return Object.entries(this.items).filter(([d]) => d.startsWith(this.ym)).reduce((n, [, its]) => n + its.filter((i) => i.t === t).length, 0); },
        };
    }

    // bars grow in once the page has painted
    requestAnimationFrame(() => setTimeout(() => document.querySelectorAll('.lxd-bar__col i').forEach((i) => i.style.height = i.dataset.h + '%'), 120));
</script>
@endpush

</x-crm::layout>
