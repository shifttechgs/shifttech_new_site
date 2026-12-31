<x-crm::layout title="Add lead">
{{-- Styles: public/css/crm-dashboard.css (cards) and crm-list.css (lead page and forms). --}}
@push('head')
@foreach (['crm-dashboard', 'crm-list'] as $css)
<link rel="stylesheet" href="{{ asset("css/$css.css") }}?v={{ filemtime(public_path("css/$css.css")) }}">
@endforeach
@endpush
@php
    // the same rules as LeadsController::nextAction, said before the lead exists
    $soon = ['Urgent' => 'Call them immediately.', 'High' => 'Call them today.', 'Normal' => 'Reply within two days.', 'Low' => 'Reply within two days.'];
    $prio = array_key_exists(old('priority', 'Normal'), $soon) ? old('priority', 'Normal') : 'Normal';
@endphp

<x-slot:heading>
    <span class="lx-hello"><small><a href="{{ route('crm.leads.index') }}">Back to leads</a></small><b>Add a lead</b></span>
</x-slot:heading>

<div class="dsh is-page">
    <p class="dsh-hello"><small><a href="{{ route('crm.leads.index') }}">Back to leads</a></small>Add a lead</p>

    <section class="dsh-card">
        <form method="POST" action="{{ route('crm.leads.store') }}" class="lfm" data-lead>
            @csrf
            <div class="lfm-row">
                <label>Name
                    <input name="name" value="{{ old('name') }}" required autofocus autocomplete="off" placeholder="Peter Harris" @error('name') aria-invalid="true" @enderror>
                    @error('name')<span class="lfm-err">{{ $message }}</span>@enderror
                </label>
                <label>Company, if they have one
                    <input name="company" value="{{ old('company') }}" autocomplete="off" placeholder="Acme Logistics">
                </label>
                <label>Phone
                    <input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="off" placeholder="082 123 4567" @error('phone') aria-invalid="true" @enderror>
                    @error('phone')<span class="lfm-err">{{ $message }}</span>@enderror
                </label>
                <label>Email
                    <input type="email" name="email" value="{{ old('email') }}" autocomplete="off" placeholder="peter@company.com" @error('email') aria-invalid="true" @enderror>
                    @error('email')<span class="lfm-err">{{ $message }}</span>@enderror
                </label>
                <label>Where they came from
                    <select name="source" data-native>
                        @foreach ($sources as $k => $label)
                            @continue($k === 'website')
                            <option value="{{ $k }}" @selected(old('source', 'call') === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Priority
                    <select name="priority">@foreach ($soon as $p => $text)<option data-soon="{{ $text }}" @selected($prio === $p)>{{ $p }}</option>@endforeach</select>
                </label>
            </div>
            @if ($services->isNotEmpty())
                <fieldset>
                    <legend>Interested in</legend>
                    <div class="lfm-picks">
                        @foreach ($services as $s)
                            <label><input type="checkbox" name="services_interested[]" value="{{ $s }}" @checked(in_array($s, (array) old('services_interested', [])))>{{ $s }}</label>
                        @endforeach
                    </div>
                </fieldset>
            @endif
            <label>What they need
                <textarea name="message" rows="3" placeholder="Wants a new booking site before the busy season. Asked about price.">{{ old('message') }}</textarea>
            </label>
            @if ($errors->hasAny(['source', 'priority', 'services_interested', 'services_interested.*', 'message', 'company']))<p class="lfm-err" role="alert">{{ $errors->first() }}</p>@endif
            <div class="lfm-end"><button type="submit" class="dsh-btn">Add lead</button><a href="{{ route('crm.leads.index') }}" class="dsh-btn is-plain">Cancel</a></div>
        </form>
    </section>

    <section class="dsh-card dsh-money led-next" aria-live="polite">
        <div class="dsh-view">
            <h2 class="dsh-money__say"><span data-who data-empty="Someone got in touch.">{{ old('name') ?: 'Someone got in touch.' }}</span> <span data-b data-soon>{{ $soon[$prio] }}</span></h2>
            <p>They’ll join your open leads as New. The dashboard reminds you if nobody has replied in time.</p>
        </div>
    </section>
</div>

<script>
    // the card beside the form follows the name and priority
    (() => {
        const form = document.querySelector('[data-lead]'), who = document.querySelector('[data-who]'), soon = document.querySelector('span[data-soon]');
        const say = () => {
            who.textContent = form.elements.name.value.trim() || who.dataset.empty;
            soon.textContent = form.elements.priority.selectedOptions[0].dataset.soon;
        };
        form.elements.name.addEventListener('change', say);
        form.elements.priority.addEventListener('change', say);
        say();
    })();
</script>
</x-crm::layout>
