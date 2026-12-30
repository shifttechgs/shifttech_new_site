{{-- Choose a client, inside a crmDoc() form. $clients, $chosen --}}
<label class="is-whole">Client
    <select name="client_id" required x-ref="client" @change="pickClient($event.target.value)" @error('client_id') aria-invalid="true" @enderror>
        <option value="">Choose a client</option>
        @foreach ($clients as $c)<option value="{{ $c->client_id }}" @selected($chosen === $c->client_id)>{{ $c->company ? $c->company . ', ' . rtrim($c->full_name, ' -') : rtrim($c->full_name, ' -') }}</option>@endforeach
    </select>
    @error('client_id')<span class="lfm-err">{{ $message }}</span>@enderror
</label>
