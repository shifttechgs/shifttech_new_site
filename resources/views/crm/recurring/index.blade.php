@php
    use App\Support\Money;
    $who = fn ($r) => $r?->client ? ($r->client->company ?: rtrim($r->client->full_name, ' -')) : 'Deleted client';
    $often = ['Weekly' => 'Every week', 'Monthly' => 'Every month', 'Quarterly' => 'Every 3 months', 'Annually' => 'Every year'];
    $bad = $problems->count(); $p = $problems->first();
    $a = $monthly > 0 ? Money::show(round($monthly)) . ' comes in every month.' : ($counts[''] ? 'Nothing comes in every month yet.' : 'No recurring invoices yet.');
    $b = $bad ? ($bad === 1 ? 'One schedule needs fixing.' : "$bad schedules need fixing.") : ($live ? 'Everything is going out on time.' : 'Add one and it invoices for you.');
    $hues = ['#020e09', '#84b63a', '#4a7322', '#b9d68c', '#7d8f84'];
    $top = $byClient->take(4); $rest = $byClient->slice(4)->sum('value');
    $parts = $top->map(fn ($x, $k) => ['label' => $x['client'] ? ($x['client']->company ?: rtrim($x['client']->full_name, ' -')) : 'Deleted client', 'value' => $x['value'], 'text' => Money::show(round($x['value'])), 'color' => $hues[$k]])->all();
    if ($rest > 0) { $parts[] = ['label' => 'Everyone else', 'value' => $rest, 'text' => Money::show(round($rest)), 'color' => $hues[4]]; }
@endphp
<x-crm.page title="Recurring invoices" small="Problems first">
    <section class="dsh-card dsh-money" aria-label="Where recurring invoices stand">
        <div class="dsh-view">
            <h1 class="dsh-money__say"><span>{{ $a }}</span> <span data-b>{{ $b }}</span></h1>
            <dl class="led-facts">
                <div><dt>In a year</dt><dd>{{ Money::show(round($monthly * 12)) }}</dd></div>
                <div><dt>Running</dt><dd>{{ $live }}</dd></div>
                <div><dt>Next one goes out</dt><dd>{{ $next?->next_invoice_date?->format('j M Y') ?? 'None planned' }}</dd></div>
            </dl>
            <div class="dsh-decide">
                @if ($p)<p>Start with {{ \Illuminate\Support\Str::limit($who($p), 36) }}: {{ lcfirst($p->step['say']) }}.</p><a class="dsh-btn" href="{{ route('crm.recurring.show', $p) }}">Open it</a>
                @else<p>Have a client who pays every month?</p><a class="dsh-btn" href="{{ route('crm.recurring.create') }}">New recurring invoice</a>@endif
            </div>
        </div>
    </section>
    <section class="dsh-card dsh-leads is-money">
        <header><h2>Who pays every month</h2></header>
        @if ($parts)@include('crm.dashboard.donut', ['big' => Money::show(round($monthly)), 'small' => 'a month', 'parts' => $parts])
        @else<p class="led-note">Clients with a recurring invoice show here.</p>@endif
    </section>
    <section class="dsh-card lds" aria-label="Recurring invoice list">
        @include('crm.partials.list-bar', ['route' => 'crm.recurring.index', 'tabs' => ['' => 'All', 'Active' => 'Running', 'Paused' => 'Paused', 'Cancelled' => 'Cancelled'] + (($counts['Completed'] ?? 0) ? ['Completed' => 'Finished'] : []), 'add' => ['New recurring invoice', route('crm.recurring.create')], 'find' => 'Search client'])
        @if ($recurring->isEmpty())
            <p class="lds-empty">@if ($counts[''])Nothing matches. <a href="{{ route('crm.recurring.index') }}">Show all</a>@else No recurring invoices yet. <a href="{{ route('crm.recurring.create') }}">Set up the first one</a>@endif</p>
        @else
            <table class="lds-table">
                <thead><tr><th>Client</th><th>Next step</th><th class="is-extra">How often</th><th class="lds-num">Amount</th><th class="lds-num is-wide">A month</th><th class="is-extra"><span class="lds-sr">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($recurring as $r)
                    <tr>
                        <td class="lds-who"><span><a href="{{ route('crm.recurring.show', $r) }}">{{ $who($r) }}</a><small>{{ $r->recurring_invoice_id }}</small></span></td>
                        <td class="{{ $r->step['late'] ? 'is-late' : '' }} {{ $r->step['live'] ? '' : 'is-done' }}"><b>{{ $r->step['say'] }}</b>@if ($r->step['note'])<small>{{ $r->step['note'] }}</small>@endif</td>
                        <td class="is-extra">{{ $often[$r->frequency] ?? $r->frequency }}</td>
                        <td class="lds-num"><b>{{ Money::show($r->total_amount) }}</b></td>
                        <td class="lds-num is-wide">{{ $r->step['live'] ? Money::show(round($r->monthlyValue())) : '' }}</td>
                        <td class="is-extra lds-acts"><a class="lds-edit" href="{{ route('crm.recurring.edit', $r) }}">Edit</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @include('crm.partials.list-foot', ['paginator' => $recurring])
        @endif
    </section>
</x-crm.page>
