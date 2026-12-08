{{--
    A project's cover: the image edge to edge, no plate, in a frame of the image's own
    proportions (--ar), so nothing is cropped. Projects with a finished showcase image (mode
    'scene', like Nexa's) use it; the rest show their homepage screenshot until theirs is made.
    Needs: $p (WorkController::all() entry), $class (wl__img | cs__cover | wg__img), $sizes; optional $eager.
--}}
@php
    $base = $p['cover'] ? '/redesign/v2/img/work/' . $p['cover'] : null;
    $big = $base ? $base . '.webp' : null;
    $scene = ($p['mode'] ?? 'plate') === 'scene';   // a finished showcase image: edge to edge, no plate
    $small = $base && ($p['small'] ?? false) ? $base . ($scene ? '-800.webp' : '-720.webp') : $big;
    $srcset = $base && ($p['small'] ?? false) ? ($scene ? "$small 800w, $big 1600w" : "$small 720w, $big 1200w") : null;
    $eager = $eager ?? false;
    $size = $big && is_file(public_path(ltrim($big, '/'))) ? @getimagesize(public_path(ltrim($big, '/'))) : null;
    $ar = $size ? round($size[0] / $size[1], 4) : 1.6;
@endphp
<figure class="{{ $class }} cv cv--{{ $p['mode'] ?? 'plate' }}" style="--ar: {{ $ar }}">
@if ($base)
    <span class="cv__pane">
        <img src="{{ $small }}" @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif alt="{{ $p['title'] }}: the {{ strtolower($p['service_label']) }} we built" @if ($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async">
    </span>
@endif
</figure>
