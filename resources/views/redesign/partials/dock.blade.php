{{--
    Dock: Übernatural's navigation bar, shared by every redesign page. Dark skin over dark
    sections, Mads light skin elsewhere (redesign.js). On the home page the links are its own
    sections and light up as you scroll past them; elsewhere they point back into the home page,
    and the current page's link stays lit.
--}}
@php
    $onHome = request()->routeIs('home');
    $h = $onHome ? '' : url('/');
    $onWork = request()->routeIs('work.*');
    $onService = request()->routeIs('services.*');
    $onBlog = request()->routeIs('blog.*');
    $onContact = request()->routeIs('contact.page');
    $onCheck = request()->routeIs('potential-check');
    // the services dropdown: every service page, in the order /services tells them
    $servicePages = collect(config('service-pages'))->sortBy('n');
@endphp
<nav class="dock{{ $onHome ? '' : ' dock--top' }}" data-skin="{{ $onHome ? 'dark' : 'light' }}" aria-label="Primary">
    <a class="dock__brand" href="{{ $onHome ? '#top' : url('/') }}" aria-label="{{ $onHome ? 'ShiftTech, back to top' : 'ShiftTech, home' }}">
        <img src="{{ asset('assets/images/logo/shifttech-white.png') }}" alt="ShiftTech logo" width="780" height="186" class="dock__logo dock__logo--light">
        <img src="{{ asset('assets/images/logo/shifttech.png') }}" alt="ShiftTech logo" width="322" height="80" class="dock__logo dock__logo--dark">
    </a>
    <ul class="dock__links">
        {{-- work always opens the projects page (/work), from every page --}}
        <li><a href="{{ url('/work') }}" @if ($onWork) aria-current="page" @endif>work</a></li>
        {{-- services opens the services page (/services); hovering or focusing it opens a panel
             with every service page (redesign.css: DOCK DROPDOWN) --}}
        <li class="dock__drop">
            <a href="{{ url('/services') }}" @if ($onService) aria-current="page" @endif>services</a>
            <div class="dock__sub">
                <ul>
                    @foreach ($servicePages as $slug => $sv)
                        <li><a href="{{ url('/services/' . $slug) }}" @if (request()->is('services/' . $slug)) aria-current="page" @endif data-track="dock_service_{{ $slug }}"><b>{{ $sv['name'] }}</b><span>{{ $sv['side'] }}</span></a></li>
                    @endforeach
                    <li class="dock__sub-all"><a href="{{ url('/services') }}">All services <svg viewBox="0 0 16 16" width="11" height="11" aria-hidden="true"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></a></li>
                </ul>
            </div>
        </li>
        {{-- insights and "start a project" open their pages from every page, the home page included
             (on the home page they used to jump to its own sections, which read as broken links).
             There is no separate "contact" link: it went to the same page as "start a project". --}}
        <li><a href="{{ url('/blog') }}" @if ($onBlog) aria-current="page" @endif>insights</a></li>
        {{-- the free potential check: a few questions, a first read (/potential-check) --}}
        <li><a class="dock__check" href="{{ url('/potential-check') }}" @if ($onCheck) aria-current="page" @endif data-track="dock_check" title="Free 2-minute check: see where you're losing customers" aria-label="Losing customers? Free 2-minute check">lost customers?</a></li>
    </ul>
    <a class="dock__cta" href="{{ url('/contact') }}" @if ($onContact) aria-current="page" @endif data-track="cta_dock">
        <span>start a project</span>
        <span class="dock__arrow" aria-hidden="true"><svg viewBox="0 0 16 16" width="12" height="12"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span>
    </a>
</nav>
