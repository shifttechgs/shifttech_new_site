@php
    use App\Support\Money;
    $who = fn ($q) => $q->client ? ($q->client->company ?: rtrim($q->client->full_name, ' -')) : 'Deleted client';
    $n = fn ($k, $one, $many) => $k === 1 ? $one : sprintf($many, $k);
    [$a, $b] = match (true) {
        $counts[''] === 0   => ['No quotes yet.', 'Write one and it shows here.'],
        $counts['start'] > 0 => [$n($counts['start'], 'One accepted quote hasn’t started.', '%d accepted quotes haven’t started.'), $counts['Draft'] ? $n($counts['Draft'], 'One draft hasn’t been sent.', '%d drafts haven’t been sent.') : 'Turn it into a project.'],
        $counts['Sent'] > 0 => [$sums['sent'] . ' is waiting for an answer.', $counts['Draft'] ? $sums['draft'] . ' hasn’t been sent.' : 'Every quote has been sent.'],
        $counts['Draft'] > 0 => [$sums['draft'] . ' hasn’t been sent.', 'Nobody can say yes until it is.'],
        default             => ['Every quote has an answer.', 'Time to write the next one.'],
    };
    $link = fn ($s) => route('crm.quotes.index', ['status' => $s]);
    $said = $counts['Accepted'] + $counts['lost'];
@endphp
<x-crm.page title="Quotes" small="What needs you first">
    <section class="dsh-card dsh-money" aria-label="Where your quotes stand">
        <div class="dsh-view">
            <h1 class="dsh-money__say"><span>{{ $a }}</span> <span data-b>{{ $b }}</span></h1>
            <ul class="dsh-facts is-sums">
                @foreach ([['Waiting for an answer', $sums['sent'], 'Sent'], ['Not sent yet', $sums['draft'], 'Draft'], ['Accepted this year', $sums['won'], 'Accepted']] as [$label, $value, $s])
                    <li><a href="{{ $link($s) }}"><span>{{ $label }}</span><b>{{ $value ?: 'Nothing' }}</b></a></li>
                @endforeach
            </ul>
            <div class="dsh-decide">
                @if ($first)
                    <p>Start with {{ \Illuminate\Support\Str::limit($who($first), 40) }}: {{ lcfirst($first->step['say']) }}.</p>
                    <a class="dsh-btn" href="{{ route('crm.quotes.show', $first) }}">Open this quote</a>
                @else
                    <p>Nothing to chase today.</p><a class="dsh-btn" href="{{ route('crm.quotes.create') }}">New quote</a>
                @endif
            </div>
        </div>
    </section>
    <section class="dsh-card dsh-leads">
        <header><h2>How quotes end up</h2>@if ($said)<span>{{ round($counts['Accepted'] / $said * 100) }}% say yes</span>@endif</header>
        @if ($counts[''])
            @include('crm.dashboard.donut', ['big' => $counts[''], 'small' => $counts[''] === 1 ? 'quote' : 'quotes', 'parts' => array_map(fn ($p) => ['label' => $p[0], 'value' => $counts[$p[1]], 'text' => $counts[$p[1]], 'color' => $p[2], 'url' => $link($p[1])], [
                ['Accepted', 'Accepted', '#84b63a'], ['Waiting', 'Sent', '#020e09'], ['Draft', 'Draft', '#cdd4d0'], ['Lost', 'lost', '#7d8f84'],
            ])])
        @else<p class="led-note">Your first quote shows up here.</p>@endif
    </section>
    <section class="dsh-card lds" aria-label="Quote list">
        @include('crm.partials.list-bar', ['route' => 'crm.quotes.index', 'tabs' => ['' => 'All'] + ($counts['start'] ? ['start' => 'Ready to start'] : []) + ['Sent' => 'Waiting', 'Draft' => 'Drafts', 'Accepted' => 'Accepted', 'lost' => 'Lost'], 'add' => ['New quote', route('crm.quotes.create')], 'find' => 'Search client, work or quote number'])
        @if ($quotes->isEmpty())
            <p class="lds-empty">@if ($counts[''])No quotes match. <a href="{{ route('crm.quotes.index') }}">Show all quotes</a>@else No quotes yet. <a href="{{ route('crm.quotes.create') }}">Write your first quote</a>@endif</p>
        @else
            <table class="lds-table">
                <thead><tr><th>Client</th><th>Next step</th><th class="is-extra">For</th><th class="is-wide">Written</th><th class="lds-num">Total</th><th class="is-extra"><span class="lds-sr">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($quotes as $q)
                    <tr>
                        <td class="lds-who"><span><a href="{{ route('crm.quotes.show', $q) }}">{{ $who($q) }}</a><small>{{ $q->quote_id }}</small></span></td>
                        <td class="{{ $q->step['late'] ? 'is-late' : '' }} {{ $q->step['key'] === 'done' ? 'is-done' : '' }}"><b>{{ $q->step['say'] }}</b>@if ($q->step['note'])<small>{{ $q->step['note'] }}</small>@endif</td>
                        <td class="is-extra lds-wrap">{{ $q->job_title }}</td>
                        <td class="is-wide">{{ $q->quote_date?->format('j M Y') ?? 'No date' }}</td>
                        <td class="lds-num"><b>{{ Money::show($q->grand_total, $q->currency) }}</b></td>
                        <td class="is-extra lds-acts"><a class="lds-edit" href="{{ route('quote.pdf', $q->quote_id) }}" target="_blank" rel="noopener" aria-label="PDF of {{ $q->quote_id }}">PDF</a><a class="lds-edit" href="{{ route('crm.quotes.edit', $q) }}" aria-label="Edit {{ $q->quote_id }}">Edit</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @include('crm.partials.list-foot', ['paginator' => $quotes])
        @endif
    </section>
</x-crm.page>
