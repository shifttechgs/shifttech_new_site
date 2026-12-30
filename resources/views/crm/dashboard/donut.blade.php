{{--
    A donut with its list. Every slice is named and valued in the list; pointing at either lights up both.
    $parts: [['label', 'value', 'text', 'color', 'url'?, 'note'?], …]   $big, $small: what the middle says   $wide: list beside the circle
--}}
@php $sum = max(array_sum(array_column($parts, 'value')), 0); $live = array_filter($parts, fn ($p) => $p['value'] > 0); $at = 0; $gap = count($live) > 1 ? 1.1 : 0; @endphp
<div class="dsh-donut {{ ($wide ?? false) ? 'is-wide' : '' }}" data-donut>
    <div class="dsh-donut__pic">
        <svg viewBox="0 0 120 120" aria-hidden="true">
            <circle class="dsh-donut__track" cx="60" cy="60" r="50" />
            @foreach ($parts as $n => $p)
                @continue($p['value'] <= 0)
                @php $len = $p['value'] / $sum * 100; @endphp
                <circle data-n="{{ $n }}" cx="60" cy="60" r="50" pathLength="100" stroke="{{ $p['color'] }}" stroke-dasharray="{{ round(max($len - $gap, .6), 2) }} 100" stroke-dashoffset="{{ round(-$at - $gap / 2, 2) }}" />
                @php $at += $len; @endphp
            @endforeach
        </svg>
        <p class="dsh-donut__mid"><b data-big data-was="{{ $big }}">{{ $big }}</b><span data-small data-was="{{ $small }}">{{ $small }}</span></p>
    </div>
    <ul class="dsh-list">
        @foreach ($parts as $n => $p)
            <li data-n="{{ $n }}" data-big="{{ $p['text'] }}" data-small="{{ $sum > 0 ? round($p['value'] / $sum * 100) . '%' : '' }}">
                <{{ isset($p['url']) ? 'a href=' . $p['url'] : 'div' }}>
                    <i style="background: {{ $p['color'] }}"></i><span title="{{ $p['label'] }}"><em>{{ $p['label'] }}</em>@isset($p['note'])<small>{{ $p['note'] }}</small>@endisset</span><b>{{ $p['text'] }}</b>
                </{{ isset($p['url']) ? 'a' : 'div' }}>
            </li>
        @endforeach
    </ul>
</div>
