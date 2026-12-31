{{-- The lines and totals of a finished quote, invoice or schedule. $items, $code, $sums: [label, amount, is it the total] --}}
@php use App\Support\Money; @endphp
<section class="dsh-card">
    <header><h2>What it’s for</h2></header>
    @if ($items->isEmpty())
        <p class="led-note">No lines yet. Add them under Edit.</p>
    @else
        <table class="lds-table ldc-doc">
            <thead><tr><th>Description</th><th class="lds-num is-extra">Quantity</th><th class="lds-num is-extra">Price each</th><th class="lds-num">Total</th></tr></thead>
            <tbody>
            @foreach ($items as $i)
                <tr><td><b>{{ $i->description }}</b></td><td class="lds-num is-extra">{{ (float) $i->quantity }}</td><td class="lds-num is-extra">{{ Money::show($i->unit_price, $code) }}</td><td class="lds-num"><b>{{ Money::show($i->line_total, $code) }}</b></td></tr>
            @endforeach
            </tbody>
        </table>
    @endif
    <dl class="ldt is-right">
        @foreach ($sums as [$label, $amount, $main])<div class="{{ $main ? 'is-sum' : '' }}"><dt>{{ $label }}</dt><dd>{{ Money::show($amount, $code) }}</dd></div>@endforeach
    </dl>
</section>
