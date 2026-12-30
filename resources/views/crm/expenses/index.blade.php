@php
    use App\Support\Money;
    $now = now('Africa/Johannesburg'); $diff = $month - $before; $last = $now->copy()->subMonthNoOverflow()->format('F');
    $a = $counts[''] ? ($month > 0 ? 'You spent ' . Money::show(round($month)) . ' in ' . $now->format('F') . '.' : 'Nothing spent in ' . $now->format('F') . ' yet.') : 'No expenses yet.';
    $b = match (true) { ! $counts[''] => 'Add what you pay for, so profit is right.', $before <= 0 && $month > 0 => "Nothing was logged in $last.", abs($diff) < 1 => "The same as $last.", $diff > 0 => Money::show(round($diff)) . " more than $last.", default => Money::show(round(-$diff)) . " less than $last." };
    $hues = ['#020e09', '#84b63a', '#4a7322', '#b9d68c', '#7d8f84']; $rest = $byCategory->slice(4)->sum('value');
    $parts = $byCategory->take(4)->map(fn ($c, $k) => ['label' => $c['name'], 'value' => $c['value'], 'text' => Money::show(round($c['value'])), 'color' => $hues[$k]] + ($c['id'] ? ['url' => route('crm.expenses.index', ['category' => $c['id']])] : []))->all();
    if ($rest > 0) { $parts[] = ['label' => 'Everything else', 'value' => $rest, 'text' => Money::show(round($rest)), 'color' => $hues[4]]; }
@endphp
<x-crm.page title="Expenses" small="Newest first" data="{ del: null }">
    <section class="dsh-card dsh-money" aria-label="What you spend">
        <div class="dsh-view">
            <h1 class="dsh-money__say"><span>{{ $a }}</span> <span data-b>{{ $b }}</span></h1>
            <dl class="led-facts"><div><dt>This year</dt><dd>{{ Money::show(round($year)) }}</dd></div><div><dt>Repeats every month</dt><dd>{{ $monthly > 0 ? Money::show(round($monthly)) : 'None marked' }}</dd></div><div><dt>Without a receipt</dt><dd>{{ $counts['none'] }}</dd></div></dl>
            <div class="dsh-decide">
                @if ($counts['none'])<p>Add the missing receipts before tax time.</p><a class="dsh-btn" href="{{ route('crm.expenses.index', ['status' => 'none']) }}">Show them</a>
                @else<p>Paid for something?</p><a class="dsh-btn" href="{{ route('crm.expenses.create') }}">Add an expense</a>@endif
            </div>
        </div>
    </section>
    <section class="dsh-card dsh-leads is-money">
        <header><h2>Where it goes</h2><span>This year</span></header>
        @if ($parts)@include('crm.dashboard.donut', ['big' => Money::show(round($year)), 'small' => 'spent', 'parts' => $parts])@else<p class="led-note">Nothing spent this year.</p>@endif
    </section>
    <section class="dsh-card lds" aria-label="Expense list">
        @include('crm.partials.list-bar', ['route' => 'crm.expenses.index', 'tabs' => ['' => 'All', 'repeat' => 'Repeating', 'none' => 'No receipt'], 'add' => ['Add an expense', route('crm.expenses.create')], 'find' => 'Search what or who you paid', 'picks' => [['category', 'Category', 'All categories', $categories->pluck('name', 'id')->all()]]])
        @if ($expenses->isEmpty())
            <p class="lds-empty">@if ($counts[''])No expenses match. <a href="{{ route('crm.expenses.index') }}">Show all expenses</a>@else No expenses yet. <a href="{{ route('crm.expenses.create') }}">Add the first one</a>@endif</p>
        @else
            <table class="lds-table">
                <thead><tr><th>What for</th><th>Category</th><th class="is-extra">Date</th><th class="is-wide">Receipt</th><th class="lds-num">Amount</th><th class="is-extra"><span class="lds-sr">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($expenses as $e)
                    <tr>
                        <td class="lds-who"><span><a href="{{ route('crm.expenses.edit', $e) }}">{{ $e->description }}</a>@if ($e->vendor)<small>{{ $e->vendor }}</small>@endif</span></td>
                        <td>{{ $e->category?->name ?? 'No category' }}@if ($e->is_recurring)<small>{{ ['Weekly' => 'Every week', 'Yearly' => 'Every year'][$e->recurrence_type] ?? 'Every month' }}</small>@endif</td>
                        <td class="is-extra">{{ $e->expense_date?->format('j M Y') ?? 'No date' }}</td>
                        <td class="is-wide">@if ($e->receipt_path)<a class="lds-edit" style="margin-left: -.6rem" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($e->receipt_path) }}" target="_blank" rel="noopener">Open</a>@else None @endif</td>
                        <td class="lds-num"><b>{{ Money::show($e->amount) }}</b></td>
                        <td class="is-extra lds-acts"><a class="lds-edit" href="{{ route('crm.expenses.edit', $e) }}">Edit</a><button type="button" class="lds-edit" aria-label="Delete {{ $e->description }}" @click="del = {{ \Illuminate\Support\Js::from(['what' => $e->description, 'sum' => Money::show($e->amount), 'url' => route('crm.expenses.destroy', $e)]) }}">Delete</button></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @include('crm.partials.list-foot', ['paginator' => $expenses])
        @endif
    </section>
    <x-crm.modal show="del" title="Delete this expense?" yes="Delete expense" no="Keep it" method="DELETE" late bind="del?.url"><p><span x-text="del?.what"></span> for <span x-text="del?.sum"></span> will be removed, with its receipt. This can’t be undone.</p></x-crm.modal>
</x-crm.page>
