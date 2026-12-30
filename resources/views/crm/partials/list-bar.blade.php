{{--
    Above a list: its tabs, the "add" button, search and filters.
    $route, $tabs: [key => label], $status, $counts, $add: [label, url], $find: search hint, $picks: [[name, label, first choice, [value => label]]]
--}}
@php $to = fn (array $extra) => route($route, array_filter(array_merge(request()->except('page'), $extra), fn ($v) => $v !== null && $v !== '')); $names = array_merge(['q'], array_column($picks ?? [], 0)); @endphp
<div class="lds-bar">
    <nav class="lds-tabs" aria-label="Show">
        @foreach ($tabs as $key => $label)<a href="{{ $to(['status' => $key]) }}" @if ((string) $status === (string) $key) aria-current="page" @endif>{{ $label }} <em>{{ $counts[$key] ?? 0 }}</em></a>@endforeach
    </nav>
    @isset($add)<a href="{{ $add[1] }}" class="dsh-btn">{{ $add[0] }}</a>@endisset
</div>
<form method="GET" class="lds-tools" role="search">
    @foreach (request()->only('status', 'per_page') as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
    <label class="lds-search">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $find }}" aria-label="Search">
    </label>
    @foreach ($picks ?? [] as [$name, $label, $all, $options])
        <select name="{{ $name }}" data-native aria-label="{{ $label }}" onchange="this.form.submit()">
            <option value="">{{ $all }}</option>
            @foreach ($options as $k => $o)<option value="{{ $k }}" @selected((string) request($name) === (string) $k)>{{ $o }}</option>@endforeach
        </select>
    @endforeach
    @if (array_filter(request()->only($names)))<a class="lds-clear" href="{{ $to(array_fill_keys($names, null)) }}">Clear</a>@endif
</form>
