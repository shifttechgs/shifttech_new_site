{{-- The add and edit form. $r: a new ClientRequest, or the one being edited. $clients, $clientId when new --}}
@php
    $new = ! $r->exists; $val = fn ($k) => old($k, $r->$k); $back = $new ? route('crm.requests.index') : route('crm.requests.show', $r);
    $name = $r->client ? ($r->client->company ?: rtrim($r->client->full_name, ' -')) : 'Deleted client';
    $says = ['Urgent' => 'Reply to them today.', 'High' => 'Aim to quote within two days.', 'Medium' => 'Aim to quote within three days.', 'Low' => 'Fit it in when you can.'];
@endphp
<x-crm.page :title="$new ? 'Add a request' : 'Edit request'" :small="$new ? 'Back to requests' : 'Back to the request'" :back="$back" :action="$new ? route('crm.requests.store') : route('crm.requests.update', $r)" :method="$new ? 'POST' : 'PUT'" :data="'{ p: ' . \Illuminate\Support\Js::from(isset($says[$val('priority')]) ? $val('priority') : 'Medium') . ', says: ' . \Illuminate\Support\Js::from($says) . ' }'">
    <div class="led-col">
        <section class="dsh-card"><div class="lfm">
            @if ($errors->any())<p class="lfm-err" role="alert">Not saved yet. {{ $errors->first() }}</p>@endif
            @if ($new)
                <label>Client<select name="client_id" required><option value="">Choose a client</option>@foreach ($clients as $c)<option value="{{ $c->client_id }}" @selected(old('client_id', $clientId) === $c->client_id)>{{ $c->company ? $c->company . ', ' . rtrim($c->full_name, ' -') : rtrim($c->full_name, ' -') }}</option>@endforeach</select></label>
            @endif
            <label>What they need, in a few words<input name="title" value="{{ $val('title') }}" required maxlength="255" placeholder="Online booking on their website" autocomplete="off"></label>
            <label>What they asked for<textarea name="description" rows="5" placeholder="In their own words, with any dates or budget.">{{ $val('description') }}</textarea></label>
            <label>Notes, only your team sees these<textarea name="assessment_notes" rows="3">{{ $val('assessment_notes') }}</textarea></label>
            <div class="lfm-row">
                <label>Priority<select name="priority" data-native x-model="p">@foreach (array_keys($says) as $k)<option>{{ $k }}</option>@endforeach</select></label>
                <label>Stage<select name="status" data-native>@foreach (['New' => 'New', 'InReview' => 'Being priced', 'Quoted' => 'Quoted', 'Approved' => 'Approved', 'Closed' => 'Closed'] as $k => $label)<option value="{{ $k }}" @selected($val('status') === $k)>{{ $label }}</option>@endforeach</select></label>
            </div>
            <div class="lfm-end"><button type="submit" class="dsh-btn">{{ $new ? 'Add request' : 'Save changes' }}</button><a href="{{ $back }}" class="dsh-btn is-plain">Cancel</a></div>
        </div></section>
    </div>
    <div class="led-col"><section class="dsh-card dsh-money led-next"><div class="dsh-view"><h2 class="dsh-money__say"><span>{{ $new ? 'Your new request' : $name }}</span> <span data-b x-text="says[p]">{{ $says['Medium'] }}</span></h2><p>When you write the quote, these details are filled in for you.</p></div></section></div>
</x-crm.page>
