{{--
    Layout for the redesign's inner pages (work, case studies). The home page
    (redesign/home.blade.php) carries its own head because of its loader and 3D;
    both share the dock and footer partials, redesign.css and redesign.js.
    Page styles: public/redesign/v2/work.css. Smooth scrolling without the 3D
    bundle: public/redesign/v2/smooth.js (resources/js/redesign/smooth.js).
--}}
@php
    $v = '/redesign/v2';
    $ver = fn ($f) => substr(md5_file(public_path("redesign/v2/$f")), 0, 10);
    // @section('title', ...) already escapes its value; decode it so {{ }} below escapes it once, not twice
    $title = html_entity_decode(trim($__env->yieldContent('title', 'ShiftTech: websites, custom software and AI visibility')), ENT_QUOTES | ENT_HTML5);
    $desc = html_entity_decode(trim($__env->yieldContent('description', 'Founder-led studio in Cape Town: strategy workshops, AI visibility, websites and custom software.')), ENT_QUOTES | ENT_HTML5);
    $image = trim($__env->yieldContent('og_image', asset('assets/images/og/shifttech-og.png')));
    // social previews: LinkedIn, Facebook and WhatsApp don't reliably show .webp or .svg, so a page image
    // with a 1200x630 JPG twin in img/og (made from it) is shared as that JPG instead
    $ogTwin = 'redesign/v2/img/og/' . pathinfo(parse_url($image, PHP_URL_PATH) ?? '', PATHINFO_FILENAME) . '.jpg';
    if (preg_match('/.(webp|svg)$/i', $image) && is_file(public_path($ogTwin))) { $image = asset($ogTwin); }
    // the page's own link-preview card (headline outcome + value lines, made by scripts/og-cards.mjs)
    // wins when one exists; ?v= changes with the file, so WhatsApp and LinkedIn fetch a new one
    $ogCard = 'redesign/v2/img/og/cards/' . (trim(request()->path(), '/') === '' ? 'home' : str_replace('/', '-', trim(request()->path(), '/'))) . '.jpg';
    $hasCard = is_file(public_path($ogCard));
    if ($hasCard) { $image = asset($ogCard) . '?v=' . filemtime(public_path($ogCard)); }
@endphp
<!DOCTYPE html>
<html lang="en-ZA">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $desc }}">
    <meta name="robots" content="@yield('robots', 'index, follow')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#eff4f7">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $desc }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $image }}">
    <meta property="og:image:secure_url" content="{{ $image }}">
    @if ($hasCard)
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    @endif
    <meta property="og:image:alt" content="{{ $title }}">
    <meta property="og:site_name" content="ShiftTech">
    <meta property="og:locale" content="en_ZA">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ $desc }}">
    <meta name="twitter:image" content="{{ $image }}">
    <meta name="twitter:image:alt" content="{{ $title }}">
    {{-- the ShiftTech ring on a rounded tile: vector for modern browsers, .ico for the rest, a full square for Apple (it rounds its own) --}}
    <link rel="icon" href="{{ asset('assets/favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('assets/favicon.ico') }}" sizes="48x48">
    <link rel="apple-touch-icon" href="{{ asset('assets/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    @include('redesign.partials.analytics')
    <link rel="preload" href="{{ $v }}/fonts/inter-tight-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ $v }}/redesign.css?v={{ $ver('redesign.css') }}">
    <link rel="stylesheet" href="{{ $v }}/work.css?v={{ $ver('work.css') }}">
    @stack('head')
    <script>document.documentElement.classList.add('js');</script>
    @include('redesign.partials.org-schema')
    @stack('schema')
</head>
<body class="pg @yield('body_class')">
<a class="skip" href="#main">Skip to content</a>

@include('redesign.partials.dock')
@include('redesign.partials.tabbar')

<main id="main" tabindex="-1">
    @yield('content')
</main>

@include('redesign.partials.footer')
@include('redesign.partials.consent')
<span class="cursor-pill" aria-hidden="true"></span>
<div class="cursor" aria-hidden="true"><span class="cursor__dot"></span></div>

<script src="{{ $v }}/redesign.js?v={{ $ver('redesign.js') }}" defer></script>
<script src="{{ $v }}/journey.js?v={{ $ver('journey.js') }}" defer></script>
<script src="{{ $v }}/work.js?v={{ $ver('work.js') }}" defer></script>
<script type="module" src="{{ $v }}/smooth.js?v={{ $ver('smooth.js') }}"></script>
@stack('scripts')
</body>
</html>
