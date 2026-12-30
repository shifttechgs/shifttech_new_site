@php
    use App\Support\Money;
    $cash = fn ($v) => Money::show(round($v)); $kept = $in - $out; $top = max(1, ...array_map(fn ($m) => max($m['in'], $m['out']), $months));
    $a = $in > 0 ? $cash($in) . " came in over $count months." : "Nothing came in over $count months.";
    $b = match (true) { $out <= 0 && $in > 0 => 'No costs are logged, so profit can’t be worked out.', $kept > 0 => 'You kept ' . $cash($kept) . ' after costs.', $kept < 0 => 'You spent ' . $cash(-$kept) . ' more than that.', default => 'Nothing went out either.' };
    $hues = ['#020e09', '#84b63a', '#4a7322', '#b9d68c', '#7d8f84']; $rest = $costs->slice(4)->sum('value');
    $parts = $costs->take(4)->map(fn ($c, $k) => ['label' => $c['name'], 'value' => $c['value'], 'text' => $cash($c['value']), 'color' => $hues[$k]])->all();
    if ($rest > 0) { $parts[] = ['label' => 'Everything else', 'value' => $rest, 'text' => $cash($rest), 'color' => $hues[4]]; }
@endphp
<x-crm.page title="Reports" small="Money in and out">
    <section class="dsh-card dsh-money" aria-label="How you did"><div class="dsh-view">
        <h1 class="dsh-money__say"><span>{{ $a }}</span> <span data-b>{{ $b }}</span></h1>
        <dl class="led-facts"><div><dt>Invoiced</dt><dd>{{ $cash($billed) }}</dd></div><div><dt>Spent</dt><dd>{{ $cash($out) }}</dd></div><div><dt>Owed to you now</dt><dd>{{ $owed ?: 'Nothing' }}</dd></div><div><dt>Late</dt><dd class="{{ $late ? 'is-late' : '' }}">{{ $late ?: 'Nothing' }}</dd></div></dl>
        <div class="dsh-decide"><p>@if ($foreign)Also paid, not counted above: {{ $foreign }}.@elseif ($undated){{ $undated === 1 ? 'One paid invoice has' : "$undated paid invoices have" }} no payment date, so {{ $undated === 1 ? 'it isn’t' : 'they aren’t' }} counted.@else All totals are in rand.@endif</p>
            @if ($late)<a class="dsh-btn" href="{{ route('crm.invoices.index', ['status' => 'late']) }}">Chase late invoices</a>@endif</div>
    </div></section>
    <section class="dsh-card dsh-leads is-money"><header><h2>Where it goes</h2></header>@if ($parts)@include('crm.dashboard.donut', ['big' => $cash($out), 'small' => 'spent', 'parts' => $parts])@else<p class="led-note">No costs logged in this time. <a href="{{ route('crm.expenses.create') }}">Add an expense</a></p>@endif</section>
    <section class="dsh-card lds rpt" aria-label="Month by month">
        <div class="lds-bar"><h2>Month by month</h2><nav class="lds-tabs" aria-label="How far back">@foreach ([3, 6, 12] as $n)<a href="{{ route('crm.reports', ['period' => $n . 'months']) }}" @if ($count === $n) aria-current="page" @endif>{{ $n }} months</a>@endforeach</nav></div>
        <p class="rpt-key"><span style="--c: #84b63a">Came in</span><span style="--c: #020e09">Went out</span></p>
        <ol class="rpt-bars">
            @foreach ($months as $m)
                <li tabindex="0" aria-label="{{ $m['full'] }}: {{ $cash($m['in']) }} in, {{ $cash($m['out']) }} out"><div><i style="--h: {{ round($m['in'] / $top * 100, 2) }}%; --c: #84b63a"></i><i style="--h: {{ round($m['out'] / $top * 100, 2) }}%; --c: #020e09"></i></div><span>{{ $m['label'] }}</span><p><b>{{ $m['full'] }}</b>{{ $cash($m['in']) }} in<br>{{ $cash($m['out']) }} out</p></li>
            @endforeach
        </ol>
    </section>
    <div class="led-col"><section class="dsh-card"><header><h2>Who paid you most</h2></header>
        @if ($clients->isEmpty())<p class="led-note">Nobody paid an invoice in rand in this time.</p>
        @else<dl class="led-dl">@foreach ($clients as $c)<div><dt>@if ($c['client'])<a href="{{ route('crm.clients.show', $c['client']) }}">{{ $c['client']->company ?: rtrim($c['client']->full_name, ' -') }}</a>@else Deleted client @endif<small>{{ $c['n'] === 1 ? '1 invoice' : $c['n'] . ' invoices' }}</small></dt><dd>{{ $cash($c['value']) }}</dd></div>@endforeach</dl>@endif
    </section></div>
    <div class="led-col"><section class="dsh-card"><header><h2>Work</h2></header><dl class="led-dl">@foreach ($work as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl></section></div>
</x-crm.page>
