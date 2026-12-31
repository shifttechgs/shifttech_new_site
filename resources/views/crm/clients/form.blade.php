{{-- The add and edit form. $client: a new BusinessClient, or the one being edited. $action, $save, $back --}}
@php
    $val = fn ($k) => old($k, $client->$k);
    // older records hold "walk-in" or a value no longer listed: match without case, and keep what isn't in the list
    $pick = function (string $k, array $options) use ($val) {
        $now = (string) $val($k);
        $hit = collect($options)->first(fn ($o) => strcasecmp($o, $now) === 0);
        if ($now !== '' && ! $hit) { $options[] = $hit = $now; }
        return [$options, $hit];
    };
    $says = [
        'Lead'     => 'Still a lead. You’ll be reminded to make first contact.',
        'Prospect' => 'You’re finding out if it’s a good fit.',
        'Client'   => 'Ready to quote and invoice.',
        'Inactive' => 'Kept on file for later.',
    ];
    $types = array_values(array_filter(array_keys($says), fn ($t) => $t !== 'Prospect' || $client->client_type === 'Prospect'));
    $type = in_array($val('client_type'), $types, true) ? $val('client_type') : 'Client';
@endphp

<div class="dsh is-page">
    <p class="dsh-hello"><small><a href="{{ $back }}">{{ $backLabel }}</a></small>{{ $heading }}</p>

    <section class="dsh-card">
        <form method="POST" action="{{ $action }}" class="lfm" data-lead>
            @csrf @if ($client->exists) @method('PUT') @endif
            @if ($errors->any())<p class="lfm-err" role="alert">Not saved yet. Please check the fields marked in red.</p>@endif
            <div class="lfm-row is-3">
                @foreach ([
                    ['firstname', 'First name', 'text', 'Peter', true], ['lastname', 'Last name', 'text', 'Harris', true], ['company', 'Company, if they have one', 'text', 'Acme Logistics', false],
                    ['phone_number', 'Phone', 'tel', '082 123 4567', false], ['email', 'Email', 'email', 'peter@company.com', false],
                ] as [$k, $label, $kind, $eg, $must])
                    <label>{{ $label }}
                        <input type="{{ $kind }}" name="{{ $k }}" value="{{ $val($k) }}" placeholder="{{ $eg }}" autocomplete="off" @required($must) @if ($k === 'firstname' && ! $client->exists) autofocus @endif @error($k) aria-invalid="true" @enderror>
                        @error($k)<span class="lfm-err">{{ $message }}</span>@enderror
                    </label>
                @endforeach
                <label>How they like to be contacted
                    @php [$options, $on] = $pick('communication_preference', ['Email', 'WhatsApp', 'Phone']); @endphp
                    <select name="communication_preference" data-native><option value="">Not sure yet</option>@foreach ($options as $o)<option @selected($o === $on)>{{ $o }}</option>@endforeach</select>
                </label>
                <label>Type
                    <select name="client_type" data-native>@foreach ($types as $t)<option data-soon="{{ $says[$t] }}" @selected($t === $type)>{{ $t }}</option>@endforeach</select>
                    @error('client_type')<span class="lfm-err">{{ $message }}</span>@enderror
                </label>
                <label>Where they came from
                    @php [$options, $on] = $pick('lead_source', ['Website', 'Referral', 'Social Media', 'Cold Call', 'Walk-in', 'Other']); @endphp
                    <select name="lead_source" data-native><option value="">Not sure</option>@foreach ($options as $o)<option @selected($o === $on)>{{ $o }}</option>@endforeach</select>
                </label>
                <label>Looked after by
                    <select name="user_id" data-native><option value="">Nobody yet</option>@foreach ($reps as $rep)<option value="{{ $rep->id }}" @selected((string) $val('user_id') === (string) $rep->id)>{{ $rep->name }}</option>@endforeach
                        @if ($client->assignedRep && ! $reps->contains('id', $client->user_id))<option value="{{ $client->user_id }}" @selected((string) $val('user_id') === (string) $client->user_id)>{{ $client->assignedRep->name }}</option>@endif</select>
                </label>
            </div>
            <label>Notes, only your team sees these
                <textarea name="notes" rows="2" placeholder="Prefers a call before 10. Year end is February.">{{ $val('notes') }}</textarea>
            </label>
            <fieldset>
                <legend>Address. Only the street is printed on quotes and invoices</legend>
                <div class="lfm-row is-3">
                    @foreach ([['street', 'Street'], ['city', 'City'], ['province', 'Province'], ['postal_code', 'Postal code'], ['country', 'Country']] as [$k, $label])
                        <label class="{{ $k === 'street' ? 'is-two' : '' }}">{{ $label }}
                            <input name="{{ $k }}" value="{{ $val($k) }}" autocomplete="off" @error($k) aria-invalid="true" @enderror>
                            @error($k)<span class="lfm-err">{{ $message }}</span>@enderror
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="lfm-end"><button type="submit" class="dsh-btn">{{ $save }}</button><a href="{{ $back }}" class="dsh-btn is-plain">Cancel</a></div>
        </form>
    </section>

    <section class="dsh-card dsh-money led-next" aria-live="polite">
        <div class="dsh-view">
            <h2 class="dsh-money__say"><span data-who data-empty="Your new client">{{ $val('company') ?: (trim($val('firstname') . ' ' . rtrim((string) $val('lastname'), '-')) ?: 'Your new client') }}</span> <span data-b data-soon>{{ $says[$type] }}</span></h2>
            <p>{{ $client->exists ? 'A new name, street, email or phone also shows on their older quotes and invoices the next time one is opened.' : 'Only a first and last name are needed. The rest can wait until you send a quote.' }}</p>
        </div>
    </section>
</div>

<script>
    // the card beside the form follows the name and type
    (() => {
        const form = document.querySelector('[data-lead]'), el = form.elements, who = document.querySelector('[data-who]'), soon = document.querySelector('span[data-soon]');
        const say = () => {
            who.textContent = el.company.value.trim() || `${el.firstname.value} ${el.lastname.value.replace(/^-$/, '')}`.trim() || who.dataset.empty;
            soon.textContent = el.client_type.selectedOptions[0].dataset.soon;
        };
        ['company', 'firstname', 'lastname', 'client_type'].forEach((k) => el[k].addEventListener('change', say));
        say();
    })();
</script>
