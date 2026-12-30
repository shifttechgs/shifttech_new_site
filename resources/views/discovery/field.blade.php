{{-- one question. $k key, $f definition, $s its screen, $a answers --}}
@php
    $v = $a[$k] ?? null;
    $id = "f-$k";
    $label = $q->wording($s, $f, $a);
    $own = isset($f['q']);
    $grp = in_array($f['type'], ['choice', 'multi', 'number', 'money'], true);
    $optional = empty($f['required']);
@endphp
<div class="f" data-field="{{ $k }}" data-type="{{ $f['type'] }}" @if ($grp) role="group" aria-labelledby="{{ $own ? "$id-l" : 'h-' . $sk }}" @endif aria-describedby="{{ $id }}-e">
    @if ($own)
        @if ($grp)<p class="f__q" id="{{ $id }}-l"><span data-label>{{ $label }}</span>@if ($optional) <small>optional</small>@endif</p>
        @else<label class="f__q" for="{{ $id }}"><span data-label>{{ $label }}</span>@if ($optional) <small>optional</small>@endif</label>@endif
    @endif
    @if (! empty($f['hint']))<p class="f__hint">{{ $f['hint'] }}</p>@endif

    @switch ($f['type'])
        @case('textarea')
            <textarea id="{{ $id }}" rows="3" maxlength="{{ $f['max'] ?? 1000 }}" @unless ($own) aria-labelledby="h-{{ $sk }}" @endunless aria-describedby="{{ $id }}-e">{{ $v }}</textarea>
            @break
        @case('text')
            <input id="{{ $id }}" type="text" maxlength="{{ $f['max'] ?? 300 }}" value="{{ $v }}" @if ($k === 'website_url') inputmode="url" autocapitalize="none" spellcheck="false" @endif aria-describedby="{{ $id }}-e">
            @break
        @case('date')
            <input id="{{ $id }}" class="in--s" type="date" min="{{ now('Africa/Johannesburg')->toDateString() }}" value="{{ $v }}" aria-describedby="{{ $id }}-e">
            @break
        @case('choice') @case('multi')
            <div class="opts">
                @foreach ($f['options'] as $o => $l)
                    <label class="opt" data-opt="{{ $o }}"><input type="{{ $f['type'] === 'multi' ? 'checkbox' : 'radio' }}" name="{{ $k }}" value="{{ $o }}" @checked(in_array((string) $o, array_map('strval', (array) $v), true))><span>{{ $l }}</span></label>
                @endforeach
            </div>
            @break
        @case('number')
            @php $b = $v['basis'] ?? null; @endphp
            <div class="num">
                <span class="num__in">@if (! empty($f['money']))<i>R</i>@endif<input id="{{ $id }}" type="text" inputmode="decimal" maxlength="14" autocomplete="off" aria-labelledby="{{ $id }}-l" aria-describedby="{{ $id }}-e" value="{{ $v['value'] ?? '' }}" @disabled($b === 'unknown')></span>
                <span class="seg">
                    @foreach (['estimate' => 'Estimate', 'exact' => 'Exact', 'unknown' => 'I’m not sure'] as $o => $l)
                        <label><input type="radio" name="{{ $k }}-b" value="{{ $o }}" @checked(($b ?? 'estimate') === $o)><span>{{ $l }}</span></label>
                    @endforeach
                </span>
            </div>
            @break
        @case('money')
            @php $cur = $v['currency'] ?? 'ZAR'; @endphp
            <label class="cur">Currency <select data-cur>@foreach (['ZAR' => 'Rand (ZAR)', 'EUR' => 'Euro (EUR)', 'USD' => 'US dollar (USD)', 'other' => 'Another currency'] as $c => $l)<option value="{{ $c }}" @selected($cur === $c)>{{ $l }}</option>@endforeach</select></label>
            <div class="opts">
                @foreach (config('discovery-offers.budget_bands') as $c => $bands)
                    @foreach ($bands as $o => $l)
                        <label class="opt" data-band="{{ $c }}"><input type="radio" name="{{ $k }}" value="{{ $c }}:{{ $o }}" @checked($cur === $c && ($v['band'] ?? null) === (string) $o)><span>{{ $l }}</span></label>
                    @endforeach
                @endforeach
                <label class="opt"><input type="radio" name="{{ $k }}" value="amount" @checked(isset($v['amount']))><span>Another amount</span></label>
                <label class="opt"><input type="radio" name="{{ $k }}" value="undecided" @checked(! empty($v['undecided']))><span>Not decided yet</span></label>
            </div>
            <div class="amt" hidden>
                <input type="text" class="in--s" data-curname maxlength="20" placeholder="Currency, e.g. GBP" aria-label="Which currency?" value="{{ $v['currency_name'] ?? '' }}" hidden>
                <input type="text" class="in--s" data-amount inputmode="decimal" maxlength="14" placeholder="Amount" aria-label="Amount" value="{{ $v['amount'] ?? '' }}">
            </div>
            @break
    @endswitch
    <p class="f__err" id="{{ $id }}-e" role="alert"></p>
</div>
