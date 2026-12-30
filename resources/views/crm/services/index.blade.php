@php
    use App\Support\Money;
    $per = ['hour' => 'an hour', 'day' => 'a day', 'item' => 'each', 'job' => 'fixed price', 'month' => 'a month'];
    $cat = fn ($c) => $c === 'AI' ? 'AI and automation' : ($c ?: 'Other');
    $hues = ['#020e09', '#84b63a', '#4a7322', '#b9d68c', '#7d8f84']; $rest = $groups->slice(4)->sum();
    $parts = $groups->take(4)->map(fn ($n, $c) => ['label' => $cat($c), 'value' => $n, 'text' => $n])->values()->map(fn ($p, $k) => $p + ['color' => $hues[$k]])->all();
    if ($rest) { $parts[] = ['label' => 'Everything else', 'value' => $rest, 'text' => $rest, 'color' => $hues[4]]; }
@endphp
<x-crm.page title="Services" small="Used in quotes and invoices" data="{ del: null }">
    <section class="dsh-card dsh-money" aria-label="Your services"><div class="dsh-view">
        <h1 class="dsh-money__say"><span>{{ $counts['on'] === 1 ? 'You offer one service.' : "You offer {$counts['on']} services." }}</span> <span data-b>{{ $counts['price'] ? ($counts['price'] === 1 ? 'One has no price.' : "{$counts['price']} have no price.") : ($counts['on'] ? 'Every one has a price.' : 'Add what you sell.') }}</span></h1>
        <div class="dsh-decide">
            @if ($counts['price'])<p>Set a price and it fills in on every quote.</p><a class="dsh-btn" href="{{ route('crm.services.index', ['status' => 'price']) }}">Show them</a>
            @else<p>Selling something new?</p><a class="dsh-btn" href="{{ route('crm.services.create') }}">Add a service</a>@endif
        </div>
    </div></section>
    <section class="dsh-card dsh-leads"><header><h2>What you offer</h2></header>@if ($parts)@include('crm.dashboard.donut', ['big' => $counts['on'], 'small' => $counts['on'] === 1 ? 'service' : 'services', 'parts' => $parts])@else<p class="led-note">Your services show here.</p>@endif</section>
    <section class="dsh-card lds" aria-label="Service list">
        @include('crm.partials.list-bar', ['route' => 'crm.services.index', 'tabs' => ['' => 'All', 'on' => 'On offer', 'price' => 'No price', 'off' => 'Switched off'], 'add' => ['Add a service', route('crm.services.create')], 'find' => 'Search services'])
        @if ($services->isEmpty())
            <p class="lds-empty">@if ($counts[''])No services match. <a href="{{ route('crm.services.index') }}">Show all services</a>@else No services yet. <a href="{{ route('crm.services.create') }}">Add the first one</a>@endif</p>
        @else
            <table class="lds-table">
                <thead><tr><th>Service</th><th class="is-extra">Category</th><th>Status</th><th class="lds-num">Price</th><th class="is-extra"><span class="lds-sr">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($services as $s)
                    <tr>
                        <td class="lds-who"><span><a href="{{ route('crm.services.edit', $s) }}">{{ $s->name }}</a>@if ($s->description)<small>{{ \Illuminate\Support\Str::limit($s->description, 90) }}</small>@endif</span></td>
                        <td class="is-extra">{{ $cat($s->category) }}</td>
                        <td class="{{ $s->is_active ? '' : 'is-done' }}">{{ $s->is_active ? 'On offer' : 'Switched off' }}</td>
                        <td class="lds-num">@if ((float) $s->unit_price > 0)<b>{{ Money::show($s->unit_price) }}</b><small>{{ $per[$s->unit_type] ?? $s->unit_type }}</small>@else No price @endif</td>
                        <td class="is-extra lds-acts"><a class="lds-edit" href="{{ route('crm.services.edit', $s) }}">Edit</a><button type="button" class="lds-edit" aria-label="Delete {{ $s->name }}" @click="del = {{ \Illuminate\Support\Js::from(['what' => $s->name, 'url' => route('crm.services.destroy', $s)]) }}">Delete</button></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @include('crm.partials.list-foot', ['paginator' => $services])
        @endif
    </section>
    <x-crm.modal show="del" title="Delete this service?" yes="Delete service" no="Keep it" method="DELETE" late bind="del?.url"><p><span x-text="del?.what"></span> will be gone from new quotes and invoices. Old quotes and invoices don’t change. Switching it off under Edit does the same and can be undone.</p></x-crm.modal>
</x-crm.page>
