{{--
    Client discovery pages. Deliberately not the site layout: no analytics, cookie notice, menu or
    3D, nothing off-site (PrivatePage also blocks it). Styles: public/redesign/v2/discovery.css.
--}}
@php $v = '/redesign/v2'; $ver = fn ($f) => substr(md5_file(public_path("redesign/v2/$f")), 0, 10); @endphp
<!DOCTYPE html>
<html lang="en-ZA">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'Business discovery') | ShiftTech</title>
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="referrer" content="no-referrer">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#020e09">
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/assets/favicon.ico" sizes="48x48">
    <link rel="preload" href="{{ $v }}/fonts/inter-tight-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ $v }}/discovery.css?v={{ $ver('discovery.css') }}">
</head>
<body class="@yield('body_class')">
@yield('body')
</body>
</html>
