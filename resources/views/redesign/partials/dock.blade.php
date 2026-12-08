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
    // the services dropdown: every service page, in the order /services tells them
    $servicePages = collect(config('service-pages'))->sortBy('n');
@endphp
<nav class="dock{{ $onHome ? '' : ' dock--top' }}" data-skin="{{ $onHome ? 'dark' : 'light' }}" aria-label="Primary">
    <a class="dock__brand" href="{{ $onHome ? '#top' : url('/') }}" aria-label="{{ $onHome ? 'ShiftTech, back to top' : 'ShiftTech, home' }}">
        <img src="{{ asset('assets/images/logo/shifttech-white.png') }}" alt="" width="780" height="186" class="dock__logo dock__logo--light">
        <img src="{{ asset('assets/images/logo/shifttech.png') }}" alt="" width="322" height="80" class="dock__logo dock__logo--dark">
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
        {{-- on the home page insights and contact are its own sections; elsewhere their pages --}}
        <li><a href="{{ $onHome ? '#insights' : url('/blog') }}" @if ($onHome) data-spy="insights" @endif @if ($onBlog) aria-current="page" @endif>insights</a></li>
        <li><a href="{{ $onHome ? '#contact' : url('/contact') }}" @if ($onHome) data-spy="contact" @endif @if ($onContact) aria-current="page" @endif>contact</a></li>
    </ul>
    <a class="dock__cta" href="{{ $onHome ? '#contact' : url('/contact') }}" data-track="cta_dock">
        <span>start a project</span>
        <span class="dock__arrow" aria-hidden="true"><svg viewBox="0 0 16 16" width="12" height="12"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span>
    </a>
</nav>
