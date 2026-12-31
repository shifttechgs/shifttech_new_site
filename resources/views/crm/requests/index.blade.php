@php
    $who = fn ($r) => $r->client ? ($r->client->company ?: rtrim($r->client->full_name, ' -')) : 'Deleted client';
    $names = ['New' => 'New', 'InReview' => 'Being priced', 'Quoted' => 'Quoted', 'Approved' => 'Approved', 'Closed' => 'Closed'];
    $c = fn ($k) => $counts[$k] ?? 0;
    [$a, $b] = match (true) {
        $c('') === 0      => ['No requests yet.', 'When a client asks for something, note it here.'],
        $waiting === 1    => ['One request is waiting for a quote.', $first ? $who($first) . ' asked first.' : ''],
        $waiting > 1      => ["$waiting requests are waiting for a quote.", $c('Quoted') ? $c('Quoted') . ' more ' . ($c('Quoted') === 1 ? 'has' : 'have') . ' one already.' : 'The most urgent is first.'],
        $c('Quoted') > 0  => ['Every request has a quote.', $c('Quoted') . ' waiting for an answer.'],
        default           => ['Every request is dealt with.', 'Nothing is waiting on you.'],
    };
@endphp
<x-crm.page title="Client requests" small="Most urgent first">
    <section class="dsh-card dsh-money" aria-label="Where requests stand">
        <div class="dsh-view">
            <h1 class="dsh-money__say"><span>{{ $a }}</span> <span data-b>{{ $b }}</span></h1>
            <ul class="dsh-facts">
                @foreach (['New' => 'Not read yet', 'InReview' => 'Being priced', 'Quoted' => 'Waiting for an answer', 'Approved' => 'Ready to start'] as $k => $label)
                    <li><a href="{{ route('crm.requests.index', ['status' => $k]) }}"><span>{{ $label }}</span><b>{{ $c($k) }}</b></a></li>
                @endforeach
            </ul>
            <div class="dsh-decide">
                @if ($first)<p>Start with {{ \Illuminate\Support\Str::limit($who($first), 30) }}: {{ \Illuminate\Support\Str::limit($first->title, 40) }}.</p><a class="dsh-btn" href="{{ route('crm.requests.show', $first) }}">Open this request</a>
                @else<p>A client asked for something new?</p><a class="dsh-btn" href="{{ route('crm.requests.create') }}">Add a request</a>@endif
            </div>
        </div>
    </section>
    <section class="dsh-card dsh-leads">
        <header><h2>Requests by stage</h2></header>
        @if ($c(''))
            @include('crm.dashboard.donut', ['big' => $c(''), 'small' => $c('') === 1 ? 'request' : 'requests', 'parts' => array_map(fn ($k, $hue) => ['label' => $names[$k], 'value' => $c($k), 'text' => $c($k), 'color' => $hue, 'url' => route('crm.requests.index', ['status' => $k])], array_keys($names), ['#020e09', '#84b63a', '#4a7322', '#b9d68c', '#cdd4d0'])])
        @else<p class="led-note">Your first request shows up here.</p>@endif
    </section>
    <section class="dsh-card lds" aria-label="Request list">
        @include('crm.partials.list-bar', ['route' => 'crm.requests.index', 'tabs' => ['' => 'All'] + $names, 'add' => ['Add a request', route('crm.requests.create')], 'find' => 'Search client or request', 'picks' => [['priority', 'Priority', 'Any priority', array_combine($p = ['Urgent', 'High', 'Medium', 'Low'], $p)]]])
        @if ($requests->isEmpty())
            <p class="lds-empty">@if ($c(''))No requests match. <a href="{{ route('crm.requests.index') }}">Show all requests</a>@else No requests yet. <a href="{{ route('crm.requests.create') }}">Add the first one</a>@endif</p>
        @else
            <table class="lds-table">
                <thead><tr><th>Request</th><th>Next step</th><th class="is-extra">Stage</th><th class="is-extra">Came in</th><th class="is-extra"><span class="lds-sr">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($requests as $r)
                    <tr>
                        <td class="lds-who"><span><a href="{{ route('crm.requests.show', $r) }}">{{ $r->title }}</a><small>{{ $who($r) }}</small></span></td>
                        <td class="{{ $r->step['late'] ? 'is-late' : '' }} {{ $r->status === 'Closed' ? 'is-done' : '' }}"><b>{{ $r->step['say'] }}</b>@if (in_array($r->priority, ['Urgent', 'High', 'Low'], true))<small>{{ $r->priority }} priority</small>@endif</td>
                        <td class="is-extra">{{ $names[$r->status] ?? $r->status }}</td>
                        <td class="is-extra">{{ $r->created_at->format('j M Y') }}</td>
                        <td class="is-extra lds-acts">@if (in_array($r->status, ['New', 'InReview']) && $r->client)<a class="lds-edit" href="{{ route('crm.quotes.create', ['client_id' => $r->client_id, 'request' => $r->id]) }}">Write quote</a>@endif<a class="lds-edit" href="{{ route('crm.requests.edit', $r) }}">Edit</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @include('crm.partials.list-foot', ['paginator' => $requests])
        @endif
    </section>
</x-crm.page>
