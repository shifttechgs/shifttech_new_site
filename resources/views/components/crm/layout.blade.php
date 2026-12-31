<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — ShiftTech CRM</title>
    <link rel="icon" href="/assets/images/favicon.ico">
    <link rel="preload" href="/redesign/v2/fonts/inter-tight-var.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/crm.css', 'resources/js/crm.js'])
    <link rel="stylesheet" href="{{ asset('css/crm-design-system.css') }}?v={{ filemtime(public_path('css/crm-design-system.css')) }}">
    {{-- the Luminii look (ShiftTech greens): loaded last, so it sets the tokens and the shell --}}
    <link rel="stylesheet" href="{{ asset('css/crm-luminii.css') }}?v={{ filemtime(public_path('css/crm-luminii.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/busy.css') }}?v={{ filemtime(public_path('css/busy.css')) }}">
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
    {{-- remembered sidebar state, set before paint so the page doesn't jump --}}
    <script>try { if (localStorage.getItem('lx-rail') === '1') document.documentElement.classList.add('lx-rail'); } catch (e) {}</script>
    {{ $head ?? '' }}
    @stack('head')
</head>
<body class="lx">
@php
    // heroicons (outline, 24px) for the sidebar
    $ico = [
        'home'     => 'M2.25 12l8.954-8.955a1.126 1.126 0 011.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25',
        'lead'     => 'M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75',
        'pipeline' => 'M9 4.5v15m6-15v15m-10.875 0h15.75c.621 0 1.125-.504 1.125-1.125V5.625c0-.621-.504-1.125-1.125-1.125H4.125C3.504 4.5 3 5.004 3 5.625v12.75c0 .621.504 1.125 1.125 1.125z',
        'discovery' => 'M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z',
        'clients'  => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
        'request'  => 'M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z',
        'quote'    => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
        'jobs'     => 'M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 00-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0112 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 01-.673-.38m0 0A2.18 2.18 0 013 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 013.413-.387m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.894m7.5 0a48.667 48.667 0 00-7.5 0',
        'clock'    => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'calendar' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
        'invoice'  => 'M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z',
        'repeat'   => 'M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99',
        'expense'  => 'M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0c1.1.128 1.907 1.077 1.907 2.185z',
        'reports'  => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
        'services' => 'M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z M6 6h.008v.008H6V6z',
        'team'     => 'M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z',
        'bell'     => 'M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0',
        'settings' => 'M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 011.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.559.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.894.149c-.424.07-.764.383-.929.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 01-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.398.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.269-1.45-.12l-.773-.774a1.125 1.125 0 01-.12-1.45l.527-.737c.25-.35.272-.806.108-1.204-.165-.397-.506-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.108-1.204l-.526-.738a1.125 1.125 0 01.12-1.45l.773-.773a1.125 1.125 0 011.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
    ];
    $nav = [
        'Overview' => [
            ['Dashboard', 'crm.dashboard', 'crm.dashboard', 'home', 0],
        ],
        'Sales' => [
            ['Leads', 'crm.leads.index', 'crm.leads.*', 'lead', $newLeadsCount],
            ['Pipeline', 'crm.pipeline', 'crm.pipeline', 'pipeline', 0],
            ...(auth()->user()?->can('discovery') ? [['Discovery', 'crm.discovery.index', 'crm.discovery.*', 'discovery', \App\Models\Discovery::visibleTo(auth()->user())->where('status', 'Completed')->count()]] : []),
            ['Clients', 'crm.clients.index', 'crm.clients.*', 'clients', 0],
            ['Client Requests', 'crm.requests.index', 'crm.requests.*', 'request', $newRequestsCount],
        ],
        'Work' => [
            ['Quotes', 'crm.quotes.index', 'crm.quotes.*', 'quote', $draftQuotesCount],
            ['Projects', 'crm.projects.index', 'crm.projects.*', 'jobs', $activeJobsCount],
            ['Time', 'crm.time.index', 'crm.time.*', 'clock', 0],
        ],
        'Money' => [
            ['Invoices', 'crm.invoices.index', 'crm.invoices.*', 'invoice', $overdueInvoicesCount],
            ['Recurring', 'crm.recurring.index', 'crm.recurring.*', 'repeat', 0],
            ['Expenses', 'crm.expenses.index', 'crm.expenses.*', 'expense', 0],
            ['Reports', 'crm.reports', 'crm.reports', 'reports', 0],
        ],
        'Workspace' => [
            ['Services', 'crm.services.index', 'crm.services.*', 'services', 0],
            ...(auth()->user()?->can('viewAny', \App\Models\TeamMember::class) ? [['Team', 'crm.team.index', 'crm.team.*', 'team', 0]] : []),
            ['Notifications', 'crm.notifications.index', 'crm.notifications.*', 'bell', $unreadNotifications],
            ...(auth()->user()?->can('settings') ? [['Settings', 'crm.settings', 'crm.settings', 'settings', 0]] : []),
        ],
    ];
    $badgeAlert = ['crm.invoices.index'];   // badges that mean "act now" (red)
@endphp

<div class="crm-shell" x-data="{
        sidebar: false, peek: false, t: null,
        desk() { return matchMedia('(min-width: 1024px)').matches },
        toggle() {
            if (!this.desk()) { this.sidebar = !this.sidebar; return; }
            const on = document.documentElement.classList.toggle('lx-rail');
            this.peek = false;
            try { localStorage.setItem('lx-rail', on ? '1' : '0') } catch (e) {}
        },
        hover(on) {
            clearTimeout(this.t);
            if (!document.documentElement.classList.contains('lx-rail') || !this.desk()) return;
            this.t = setTimeout(() => this.peek = on, on ? 180 : 120);
        },
    }" @keydown.escape.window="sidebar = false">

    {{-- ── Sidebar overlay (mobile) ── --}}
    <div x-show="sidebar" x-transition.opacity @click="sidebar = false" class="lx-scrim" style="display:none;"></div>

    {{-- ── Sidebar ── --}}
    <aside class="crm-sidebar lx-side" :class="{ open: sidebar, 'is-peek': peek }" @mouseenter="hover(true)" @mouseleave="hover(false)" @focusin="hover(true)" @focusout="hover(false)">

        <div class="crm-sidebar-header lx-side__brand">
            <a href="{{ route('crm.dashboard') }}" class="lx-logo" aria-label="ShiftTech CRM, dashboard">
                <img src="{{ asset('assets/images/logo/shifttech.png') }}" alt="ShiftTech" width="322" height="80" class="lx-logo__img">
            </a>
        </div>

        <nav class="crm-sidebar-nav lx-nav" aria-label="CRM">
            @foreach ($nav as $section => $items)
                @php $here = collect($items)->contains(fn ($i) => request()->routeIs($i[2])); $grpCount = collect($items)->sum(fn ($i) => $i[4]); $solo = count($items) === 1; /* a group of one needs no heading */ @endphp
                <div class="lx-grp" x-data="{ open: true, key: 'lx-nav-' + @js(\Illuminate\Support\Str::slug($section)), here: @js($here || $solo),
                         init() { try { this.open = this.here || localStorage.getItem(this.key) !== '0' } catch (e) {} },
                         flip() { this.open = !this.open; try { localStorage.setItem(this.key, this.open ? '1' : '0') } catch (e) {} } }" :class="{ 'is-closed': !open }">
                @unless ($solo)
                <button type="button" class="lx-nav__label lx-grp__head" @click="flip()" :aria-expanded="open" aria-controls="grp-{{ \Illuminate\Support\Str::slug($section) }}">
                    <span>{{ $section }}</span>
                    @if ($grpCount > 0)<em class="lx-grp__count" x-show="!open" x-cloak>{{ $grpCount }}</em>@endif
                    <svg class="lx-grp__chev" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>
                </button>
                @endunless
                <div class="lx-grp__body" id="grp-{{ \Illuminate\Support\Str::slug($section) }}"><div>
                @foreach ($items as [$label, $route, $match, $icon, $count])
                    @php $on = request()->routeIs($match); @endphp
                    <a href="{{ route($route) }}" title="{{ $label }}" class="lx-nav__item {{ $on ? 'is-on' : '' }}" @if ($on) aria-current="page" @endif>
                        <svg class="lx-nav__ico" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ico[$icon] }}"/></svg>
                        <span>{{ $label }}</span>
                        @if ($count > 0)<span class="lx-nav__badge {{ in_array($route, $badgeAlert) ? 'is-alert' : '' }}">{{ $count }}</span>@endif
                    </a>
                @endforeach
                </div></div>
                </div>
            @endforeach
        </nav>

        {{-- User --}}
        <div class="crm-sidebar-footer lx-side__foot">
            @auth
            <div class="lx-user" x-data="{ open: false }" @click.outside="open = false">
                <button type="button" class="lx-user__btn" @click="open = !open" :aria-expanded="open">
                    <span class="lx-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                    <span class="lx-user__txt">
                        <b>{{ auth()->user()->name }}</b>
                        <small>{{ auth()->user()->email }}</small>
                    </span>
                    <svg class="lx-user__chev" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/></svg>
                </button>
                <div x-show="open" x-transition x-cloak class="lx-menu lx-menu--up">
                    @can('settings')<a href="{{ route('crm.settings') }}" class="lx-menu__item">Settings</a>@endcan
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="lx-menu__item is-danger">Sign out</button>
                    </form>
                </div>
            </div>
            @endauth
        </div>
    </aside>

    {{-- ── Main ── --}}
    <div class="crm-main lx-main">

        <header class="crm-topbar lx-top">
            <button type="button" @click="toggle()" class="lx-iconbtn lx-top__menu" aria-label="Show or hide the menu" title="Show or hide the menu">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            <span class="lx-top__title">@isset($heading){{ $heading }}@else<span class="lx-hello"><b>{{ $title }}</b></span>@endisset</span>

            <form method="GET" action="{{ route('crm.clients.index') }}" class="lx-search" role="search">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
                <input type="search" name="q" placeholder="Search clients…" aria-label="Search clients" value="{{ request()->routeIs('crm.clients.index') ? request('q') : '' }}">
            </form>

            <div class="lx-top__actions">
                @if ($runningTimer)
                    @php $tLabel = $runningTimer->task?->title ?? $runningTimer->project?->job_title ?? 'Timer'; @endphp
                    <form method="POST" action="{{ route('crm.time.stop') }}" class="lx-timer"
                          x-data="{ s: {{ (int) $runningTimer->running_since->diffInSeconds(now(), true) + $runningTimer->minutes * 60 }}, t: '' }"
                          x-init="const f = () => { const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60; t = h + ':' + String(m).padStart(2, '0') + ':' + String(x).padStart(2, '0'); }; f(); setInterval(() => { s++; f(); }, 1000)">
                        @csrf
                        <span class="lx-timer__dot" aria-hidden="true"></span>
                        <a href="{{ route('crm.time.index') }}" class="lx-timer__txt" title="{{ $tLabel }}"><b x-text="t"></b><span>{{ \Illuminate\Support\Str::limit($tLabel, 26) }}</span></a>
                        <button type="submit" class="lx-timer__stop" aria-label="Stop the timer" title="Stop"><i></i></button>
                    </form>
                @endif
                <a href="{{ route('crm.notifications.index') }}" class="lx-iconbtn" aria-label="Notifications">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ico['bell'] }}"/></svg>
                    @if ($unreadNotifications > 0)<span class="lx-iconbtn__dot"></span>@endif
                </a>
                <div class="lx-new" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" class="lx-btn lx-btn--deep" @click="open = !open" :aria-expanded="open">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                        New
                    </button>
                    <div x-show="open" x-transition x-cloak class="lx-menu">
                        <a href="{{ route('crm.leads.create') }}" class="lx-menu__item">Lead</a>
                        <a href="{{ route('crm.quotes.create') }}" class="lx-menu__item">Quote</a>
                        <a href="{{ route('crm.projects.create') }}" class="lx-menu__item">Project</a>
                        <a href="{{ route('crm.invoices.create') }}" class="lx-menu__item">Invoice</a>
                        <a href="{{ route('crm.clients.create') }}" class="lx-menu__item">Client</a>
                    </div>
                </div>
            </div>
        </header>

        @if (session('success'))
            <div class="lx-flash lx-flash--ok" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="lx-flash lx-flash--err" role="alert">{{ session('error') }}</div>
        @endif

        <main class="crm-content crm-fade-in lx-content">
            {{ $slot }}
        </main>
    </div>

</div>

{{-- searchable dropdowns for long lists (client pickers etc.); styled in crm-luminii.css --}}
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script src="{{ asset('js/crm-selects.js') }}?v={{ filemtime(public_path('js/crm-selects.js')) }}"></script>
{{-- spinner in the button while a form saves --}}
<script src="{{ asset('js/crm-busy.js') }}?v={{ filemtime(public_path('js/crm-busy.js')) }}"></script>
@stack('scripts')
</body>
</html>
