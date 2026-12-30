{{-- The add and edit form. $e: a new Expense, or the one being edited. $categories --}}
@php $new = ! $e->exists; $val = fn ($k) => old($k, $e->$k); $back = route('crm.expenses.index'); $rep = $val('is_recurring') ? ($val('recurrence_type') ?: 'Monthly') : 'Monthly'; @endphp
<x-crm.page :title="$new ? 'Add an expense' : 'Edit expense'" small="Back to expenses" :back="$back" :action="$new ? route('crm.expenses.store') : route('crm.expenses.update', $e)" :method="$new ? 'POST' : 'PUT'" files :data="'{ rep: ' . ($val('is_recurring') ? 'true' : 'false') . ' }'">
    <div class="led-col"><section class="dsh-card"><div class="lfm">
        @if ($errors->any())<p class="lfm-err" role="alert">Not saved yet. {{ $errors->first() }}</p>@endif
        <label>What it was for<input name="description" value="{{ $val('description') }}" required maxlength="255" placeholder="Hosting for client sites" autocomplete="off"></label>
        <div class="lfm-row">
            <label>Who you paid<input name="vendor" value="{{ $val('vendor') }}" maxlength="255" autocomplete="off"></label>
            <label>Amount in rand<input type="number" name="amount" value="{{ $val('amount') }}" min="0" step="0.01" required></label>
            <label>Date<input type="date" name="expense_date" value="{{ old('expense_date', $e->expense_date?->format('Y-m-d')) }}" required></label>
            <label>Category<select name="category_id" data-native required><option value="">Choose one</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((string) $val('category_id') === (string) $c->id)>{{ $c->name }}</option>@endforeach</select></label>
        </div>
        <label>Notes<textarea name="notes" rows="2">{{ $val('notes') }}</textarea></label>
        <label>{{ $e->receipt_path ? 'Replace the receipt' : 'Receipt' }}. A photo or PDF, up to 4 MB<input type="file" name="receipt" accept=".jpg,.jpeg,.png,.pdf"></label>
        @if ($e->receipt_path)<p class="led-note"><a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($e->receipt_path) }}" target="_blank" rel="noopener" style="text-decoration: underline">Open the saved receipt</a></p>@endif
        <label class="lfm-tick"><input type="checkbox" name="is_recurring" value="1" x-model="rep"> I pay this regularly</label>
        <label x-show="rep" x-cloak>How often<select name="recurrence_type" data-native :disabled="! rep">@foreach (['Weekly' => 'Every week', 'Monthly' => 'Every month', 'Yearly' => 'Every year'] as $k => $label)<option value="{{ $k }}" @selected($rep === $k)>{{ $label }}</option>@endforeach</select></label>
        <div class="lfm-end"><button type="submit" class="dsh-btn">{{ $new ? 'Add expense' : 'Save changes' }}</button><a href="{{ $back }}" class="dsh-btn is-plain">Cancel</a></div>
    </div></section></div>
    <div class="led-col"><section class="dsh-card dsh-money led-next"><div class="dsh-view"><h2 class="dsh-money__say"><span>{{ $new ? 'Every cost counts.' : \Illuminate\Support\Str::limit($e->description, 60) }}</span> <span data-b>{{ $new ? 'Your profit is only right when it’s all here.' : \App\Support\Money::show($e->amount) }}</span></h2><p>Ticking “I pay this regularly” only marks it. You still add each payment when it goes out.</p></div></section></div>
</x-crm.page>
