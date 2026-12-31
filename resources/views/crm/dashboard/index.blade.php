<x-crm::layout title="Dashboard">
{{-- Styles: public/css/crm-dashboard.css. Figures and wording: DashboardController. Circles: donut.blade.php. --}}
@push('head')
<link rel="stylesheet" href="{{ asset('css/crm-dashboard.css') }}?v={{ filemtime(public_path('css/crm-dashboard.css')) }}">
@endpush
@php
    $money = fn ($v) => "R\u{00A0}" . number_format((float) $v, 0, '.', "\u{00A0}");

    // a smooth line through the points that never rises above or dips below them (monotone cubic)
    $curve = function (array $p) {
        $n = count($p); $d = 'M' . $p[0][0] . ',' . $p[0][1];
        $s = []; for ($i = 0; $i < $n - 1; $i++) $s[$i] = ($p[$i + 1][1] - $p[$i][1]) / ($p[$i + 1][0] - $p[$i][0]);
        $t = [$s[0]]; for ($i = 1; $i < $n - 1; $i++) $t[$i] = $s[$i - 1] * $s[$i] <= 0 ? 0 : 2 * $s[$i - 1] * $s[$i] / ($s[$i - 1] + $s[$i]);
        $t[$n - 1] = $s[$n - 2];
        for ($i = 0; $i < $n - 1; $i++) {
            $h = ($p[$i + 1][0] - $p[$i][0]) / 3;
            $d .= ' C' . round($p[$i][0] + $h, 1) . ',' . round($p[$i][1] + $t[$i] * $h, 1) . ' ' . round($p[$i + 1][0] - $h, 1) . ',' . round($p[$i + 1][1] - $t[$i + 1] * $h, 1) . ' ' . $p[$i + 1][0] . ',' . $p[$i + 1][1];
        }
        return $d;
    };
    $area = fn ($p) => $curve($p) . ' L' . end($p)[0] . ',200 L' . $p[0][0] . ',200 Z';
    $scale = fn ($v) => $v >= 1000 ? 'R' . rtrim(rtrim(number_format($v / 1000, 1, '.', ''), '0'), '.') . 'k' : 'R' . round($v);
    $hues = ['#020e09', '#84b63a', '#4a7322', '#b9d68c', '#7d8f84']; // the home page green-black, the lime and shades of it, dark and light by turns
    $steps = ['#b9d68c', '#84b63a', '#4a7322', '#020e09'];
@endphp

<x-slot:heading>
    <span class="lx-hello"><small>{{ $now->format('l, j F') }}</small><b>{{ $greeting }}, {{ explode(' ', auth()->user()->name)[0] }}</b></span>
</x-slot:heading>

<div class="dsh">
    <p class="dsh-hello"><small>{{ $now->format('l, j F') }}</small>{{ $greeting }}, {{ explode(' ', auth()->user()->name)[0] }}</p>

    {{-- ── The brief: how the month, quarter or year is going, and the decision to take ── --}}
    <section class="dsh-card dsh-money" aria-label="How the business is doing">
        <div class="dsh-switch" role="group" aria-label="Show figures by">
            @foreach (['month' => 'Month', 'quarter' => 'Quarter', 'year' => 'Year'] as $unit => $label)
                <button type="button" data-view="{{ $unit }}" aria-pressed="{{ $unit === 'month' ? 'true' : 'false' }}">{{ $label }}</button>
            @endforeach
        </div>
        @foreach ($views as $unit => $v)
            @php
                $n = count($v['points']); $in = []; $due = [];
                foreach ($v['points'] as $x => $m) {
                    $at = fn ($val) => [round(($x + .5) * 1000 / $n, 1), round(200 - $val / $v['top'] * 200, 1)];
                    if ($m['k'] <= 0) $in[] = $at($m['in']);
                    if ($m['k'] >= 0) $due[] = $at($m['ahead']);
                }
                [$says, $do, $url, $warn] = $v['decision'];
            @endphp
            <div class="dsh-view" data-panel="{{ $unit }}" @if ($unit !== 'month') hidden @endif>
                <h1 class="dsh-money__say" aria-live="polite"><span data-a>{{ $v['now']['a'] }}</span> <span data-b>{{ $v['now']['b'] }}</span></h1>
                <ul class="dsh-facts">
                    @foreach ($v['facts'] as [$label, $value, $note, $link, $late])
                        <li><a href="{{ $link }}"><span>{{ $label }}</span><b class="{{ $late && ! $note ? 'is-late' : '' }}">{{ $value }}</b>@if ($note)<em class="{{ $late ? 'is-late' : '' }}">{{ $note }}</em>@endif</a></li>
                    @endforeach
                </ul>
                <div class="dsh-chart">
                    <div class="dsh-plot">
                        @foreach ([1, .5, 0] as $g)<span class="dsh-grid" style="--v: {{ $g }}">{{ $g ? $scale($v['top'] * $g) : 'R0' }}</span>@endforeach
                        <svg viewBox="0 0 1000 200" preserveAspectRatio="none" aria-hidden="true">
                            <path class="is-due-fill" d="{{ $area($due) }}"/><path class="is-in-fill" d="{{ $area($in) }}"/>
                            <path class="is-due" d="{{ $curve($due) }}"/><path class="is-in" d="{{ $curve($in) }}"/>
                        </svg>
                        <div class="dsh-months" style="--n: {{ $n }}">
                            @foreach ($v['points'] as $m)
                                <button type="button" class="dsh-m {{ $m['k'] === 0 ? 'is-now is-on' : '' }}" data-a="{{ $m['a'] }}" data-b="{{ $m['b'] }}" aria-label="{{ $m['a'] }} {{ $m['b'] }}">
                                    @if ($m['k'] >= 0)<i class="is-due" style="--v: {{ round($m['ahead'] / $v['top'], 4) }}"></i>@endif
                                    @if ($m['k'] <= 0)<i class="is-in" style="--v: {{ round($m['in'] / $v['top'], 4) }}"></i>@endif
                                    <span aria-hidden="true">{{ $m['short'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="dsh-decide">
                    <p>{{ $says }}</p>
                    <span class="dsh-key"><span><i></i>Collected</span><span><i class="is-due"></i>Still to come</span></span>
                    <a href="{{ $url }}" class="dsh-btn">{{ $do }}</a>
                </div>
            </div>
        @endforeach
    </section>

    {{-- ── What needs you: the first one large, the rest listed ── --}}
    <section class="dsh-card dsh-todo" aria-labelledby="todo-h">
        <header><h2 id="todo-h">Needs you</h2>@if ($todo['more'])<span>{{ $todo['more'] }} more after these</span>@endif</header>
        @if ($todo['items'])
            <ol>
                @foreach ($todo['items'] as $t)
                    <li class="{{ $loop->first ? 'is-first' : '' }}">
                        <a href="{{ $t['url'] }}">
                            <span class="dsh-todo__what">{{ $t['what'] }}<small>{{ $t['detail'] }}</small></span>
                            <span class="dsh-todo__fig {{ $t['late'] ? 'is-late' : '' }}">{{ $t['figure'] }}</span>
                            @if ($loop->first)<span class="dsh-btn">Open this one</span>@endif
                        </a>
                    </li>
                @endforeach
            </ol>
        @else
            <p class="dsh-fix">Nothing is waiting on you. A good day to call an old client. <a href="{{ route('crm.clients.index') }}">Open clients</a></p>
        @endif
    </section>

    {{-- ── Invoices raised in the same period ── --}}
    <section class="dsh-card dsh-inv" aria-label="Invoices">
        @foreach ($views as $unit => $v)
            <div class="dsh-view" data-panel="{{ $unit }}" @if ($unit !== 'month') hidden @endif>
                <header><h2>Invoices this {{ $unit }}</h2><a href="{{ route('crm.invoices.index') }}">Open</a></header>
                @include('crm.dashboard.donut', ['big' => $money(array_sum($v['invoices'])), 'small' => 'in total', 'parts' => [
                    ['label' => 'Paid', 'value' => $v['invoices']['paid'], 'text' => $money($v['invoices']['paid']), 'color' => '#84b63a'],
                    ['label' => 'Waiting', 'value' => $v['invoices']['waiting'], 'text' => $money($v['invoices']['waiting']), 'color' => '#020e09'],
                    ['label' => 'Late', 'value' => $v['invoices']['late'], 'text' => $money($v['invoices']['late']), 'color' => '#c8483f'],
                    ['label' => 'Draft', 'value' => $v['invoices']['draft'], 'text' => $money($v['invoices']['draft']), 'color' => '#a9b5af'],
                ]])
            </div>
        @endforeach
    </section>

    {{-- ── Recurring clients ── --}}
    <section class="dsh-card dsh-rec" aria-labelledby="rec-h">
        <header><h2 id="rec-h">Recurring clients</h2><a href="{{ $recurring['count'] || $recurring['empty'] ? route('crm.recurring.index') : route('crm.recurring.create') }}">{{ $recurring['count'] || $recurring['empty'] ? 'Open' : 'Add one' }}</a></header>
        @php
            $parts = [];
            foreach ($recurring['clients'] as $n => $c) $parts[] = ['label' => $c['name'], 'value' => $c['value'], 'text' => $money($c['value']), 'color' => $hues[$n], 'note' => $c['next'] ? ($c['late'] ? 'Missed ' : 'Next ') . $c['next']->format('j M') : null];
            if ($recurring['more']) { $rest = $recurring['month'] - collect($recurring['clients'])->sum('value'); $parts[] = ['label' => $recurring['more'] . ' more', 'value' => $rest, 'text' => $money($rest), 'color' => '#cdd4d0']; }
        @endphp
        @include('crm.dashboard.donut', ['parts' => $parts, 'big' => $money($recurring['month']), 'small' => 'a month'])
        @foreach (array_slice($recurring['empty'], 0, 2) as $e)
            <p class="dsh-fix">{{ $e['name'] }} has a recurring invoice with no amount, so it counts as nothing. <a href="{{ $e['url'] }}">Set the amount</a></p>
        @endforeach
        @if ($recurring['count'])
            <p class="dsh-foot">Worth {{ $money($recurring['year']) }} a year{{ $recurring['paused'] > 0 ? ', with ' . $money($recurring['paused']) . ' a month paused' : '' }}</p>
        @elseif (! $recurring['empty'])
            <p class="dsh-fix">No active recurring invoices. Add hosting, a care plan or a retainer and its value shows here.</p>
        @endif
    </section>

    {{-- ── Leads by stage ── --}}
    <section class="dsh-card dsh-leads" aria-labelledby="leads-h">
        <header><h2 id="leads-h">Open leads</h2><a href="{{ route('crm.pipeline') }}">Pipeline</a></header>
        @php $open = array_sum(array_column($stages['rows'], 'n')); @endphp
        @include('crm.dashboard.donut', ['big' => $open, 'small' => $open === 1 ? 'open lead' : 'open leads',
            'parts' => array_map(fn ($r, $c) => ['label' => $r['label'], 'value' => $r['n'], 'text' => (string) $r['n'], 'color' => $c, 'url' => $r['url']], $stages['rows'], $steps)])
        <p class="dsh-foot">{{ $quotesOut ? $quotesOut . ' in quotes awaiting approval' : 'No quotes awaiting approval' }}</p>
    </section>

    {{-- ── The next 14 days ── --}}
    @php $busy = collect($days)->filter(fn ($d) => $d['items']); $shown = 0; @endphp
    <section class="dsh-card dsh-days" aria-labelledby="days-h">
        <header><h2 id="days-h">Next 14 days</h2><a href="{{ route('crm.calendar') }}">{{ $busy->sum(fn ($d) => count($d['items'])) > 4 ? $busy->sum(fn ($d) => count($d['items'])) - 4 . ' more in the calendar' : 'Calendar' }}</a></header>
        <ol class="dsh-strip" aria-hidden="true">
            @foreach ($days as $n => $d)
                <li class="{{ $n === 0 ? 'is-today' : '' }} {{ $d['items'] ? 'has' : '' }} {{ $d['date']->isWeekend() ? 'is-off' : '' }}"><span>{{ $d['date']->format('D') }}</span><b>{{ $d['date']->format('j') }}</b></li>
            @endforeach
        </ol>
        @if ($busy->isEmpty())
            <p class="dsh-fix">No invoices, payments or milestones in the next two weeks.</p>
        @else
            <ul class="dsh-agenda">
                @foreach ($busy as $n => $d)
                    @foreach ($d['items'] as $it)
                        @continue(++$shown > 4)
                        <li><a href="{{ $it['url'] }}" title="{{ $it['what'] }}. {{ $it['detail'] }}"><time datetime="{{ $d['date']->toDateString() }}">{{ $n === 0 ? 'Today' : $d['date']->format('D j M') }}</time><b>{{ $it['what'] }}</b><span>{{ $it['detail'] }}</span></a></li>
                    @endforeach
                @endforeach
            </ul>
            @if ($shown < 4)<p class="dsh-quiet">Nothing else until {{ $days[13]['date']->format('j F') }}.</p>@endif
        @endif
    </section>

</div>

@push('scripts')
<script>
    // month, quarter or year: the three cards that depend on it change together, and the choice is remembered
    (() => {
        const buttons = [...document.querySelectorAll('[data-view]')], units = buttons.map((b) => b.dataset.view);
        const open = (unit) => {
            if (!units.includes(unit)) return;
            buttons.forEach((b) => b.setAttribute('aria-pressed', b.dataset.view === unit));
            document.querySelectorAll('[data-panel]').forEach((p) => { p.hidden = p.dataset.panel !== unit; });
        };
        try { open(localStorage.getItem('dsh-view')); } catch (e) {}
        buttons.forEach((b) => b.addEventListener('click', () => {
            open(b.dataset.view);
            try { localStorage.setItem('dsh-view', b.dataset.view); } catch (e) {}
        }));
    })();

    // moving across the chart rewrites the headline; leaving puts the current period back
    document.querySelectorAll('.dsh-money .dsh-view').forEach((view) => {
        const chart = view.querySelector('.dsh-chart'), say = view.querySelector('.dsh-money__say');
        const all = [...chart.querySelectorAll('.dsh-m')], now = chart.querySelector('.is-now');
        const show = (m) => {
            if (m.classList.contains('is-on')) return;
            all.forEach((x) => x.classList.toggle('is-on', x === m));
            say.querySelector('[data-a]').textContent = m.dataset.a;
            say.querySelector('[data-b]').textContent = m.dataset.b;
        };
        all.forEach((m, n) => {
            ['pointerenter', 'focus', 'click'].forEach((e) => m.addEventListener(e, () => show(m)));
            m.addEventListener('keydown', (e) => {
                const to = { ArrowLeft: n - 1, ArrowRight: n + 1 }[e.key];
                if (all[to]) { e.preventDefault(); all[to].focus(); }
            });
        });
        chart.addEventListener('pointerleave', (e) => { if (e.pointerType === 'mouse' && !chart.contains(document.activeElement)) show(now); });
        chart.addEventListener('focusout', (e) => { if (!chart.contains(e.relatedTarget)) show(now); });
    });
</script>
@include('crm.dashboard.donut-script')
@endpush

</x-crm::layout>
