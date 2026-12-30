{{-- The add and edit form. $s: a new BusinessService, or the one being edited --}}
@php
    $new = ! $s->exists; $val = fn ($k) => old($k, $s->$k); $back = route('crm.services.index');
    $cats = ['Web', 'Mobile', 'Design', 'Software', 'Cloud', 'AI', 'Support', 'Consulting', 'Other'];
    if ($val('category') && ! in_array($val('category'), $cats, true)) { $cats[] = $val('category'); }
    $on = old('_token') ? (bool) old('is_active') : (bool) $s->is_active;
@endphp
<x-crm.page :title="$new ? 'Add a service' : 'Edit service'" small="Back to services" :back="$back" :action="$new ? route('crm.services.store') : route('crm.services.update', $s)" :method="$new ? 'POST' : 'PUT'">
    <div class="led-col"><section class="dsh-card"><div class="lfm">
        @if ($errors->any())<p class="lfm-err" role="alert">Not saved yet. {{ $errors->first() }}</p>@endif
        <label>Service<input name="name" value="{{ $val('name') }}" required maxlength="255" placeholder="Website design" autocomplete="off"></label>
        <div class="lfm-row is-3">
            <label>Price in rand<input type="number" name="unit_price" value="{{ $val('unit_price') }}" min="0" step="0.01" required></label>
            <label>Priced<select name="unit_type" data-native>@foreach (['job' => 'As a fixed price', 'hour' => 'Per hour', 'day' => 'Per day', 'month' => 'Per month', 'item' => 'Per item'] as $k => $label)<option value="{{ $k }}" @selected($val('unit_type') === $k)>{{ $label }}</option>@endforeach</select></label>
            <label>Category<select name="category" data-native><option value="">None</option>@foreach ($cats as $c)<option value="{{ $c }}" @selected($val('category') === $c)>{{ $c === 'AI' ? 'AI and automation' : $c }}</option>@endforeach</select></label>
        </div>
        <label>Description<textarea name="description" rows="3" placeholder="What’s included, in a sentence or two.">{{ $val('description') }}</textarea></label>
        <label class="lfm-tick"><input type="checkbox" name="is_active" value="1" @checked($on)> On offer, so it can be picked</label>
        <div class="lfm-end"><button type="submit" class="dsh-btn">{{ $new ? 'Add service' : 'Save changes' }}</button><a href="{{ $back }}" class="dsh-btn is-plain">Cancel</a></div>
    </div></section></div>
    <div class="led-col"><section class="dsh-card dsh-money led-next"><div class="dsh-view"><h2 class="dsh-money__say"><span>{{ $new ? 'Set the price once.' : $s->name }}</span> <span data-b>{{ $new ? 'It fills in on every quote and invoice.' : 'A new price only changes new quotes and invoices.' }}</span></h2><p>You can still change the price on any one quote.</p></div></section></div>
</x-crm.page>
