{{--
    Tab bar: the phone and tablet navigation (900px and narrower), in place of the dock there.
    A frosted capsule above the home indicator: Home, Work, a raised lime Start in the middle,
    Services (opens a sheet with every service page) and Insights. The current page's tab holds
    a glow that glides to the next tab on navigation (a cross-page view transition, where the
    browser has them). Styles: redesign.css, TAB BAR. Script: redesign.js, tab bar.
--}}
@php
    $tbHome = request()->routeIs('home');
    $tbWork = request()->routeIs('work.*');
    $tbServices = request()->routeIs('services.*');
    $tbBlog = request()->routeIs('blog.*');
    $tbContact = request()->routeIs('contact.page');
    $tbServicePages = collect(config('service-pages'))->sortBy('n');
@endphp
@unless ($tbHome)
    {{-- the wordmark at the top of inner pages on phones (scrolls away with the page) --}}
    <a class="mbrand" href="{{ url('/') }}" aria-label="ShiftTech, home">
        <img src="{{ asset('assets/images/logo/shifttech.png') }}" alt="ShiftTech logo" width="322" height="80">
    </a>
@endunless
<nav class="tb" aria-label="Primary (mobile)">
    <a class="tb__tab" href="{{ $tbHome ? '#top' : url('/') }}" @if ($tbHome) aria-current="page" @endif data-track="tab_home">
        @if ($tbHome)<span class="tb__glow" aria-hidden="true"></span>@endif
        <svg class="tb__ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 10.2 12 4.2l7.5 6V19a1 1 0 0 1-1 1h-4.2v-5.6H9.7V20H5.5a1 1 0 0 1-1-1z"/></svg>
        <span class="tb__lbl">Home</span>
    </a>
    <a class="tb__tab" href="{{ url('/work') }}" @if ($tbWork) aria-current="page" @endif data-track="tab_work">
        @if ($tbWork)<span class="tb__glow" aria-hidden="true"></span>@endif
        <svg class="tb__ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="1.6"/><rect x="13" y="4" width="7" height="7" rx="1.6"/><rect x="4" y="13" width="7" height="7" rx="1.6"/><rect x="13" y="13" width="7" height="7" rx="1.6"/></svg>
        <span class="tb__lbl">Work</span>
    </a>
    <a class="tb__start" href="{{ url('/contact') }}" @if ($tbContact) aria-current="page" @endif data-track="tab_start">
        <span class="tb__disc" aria-hidden="true"><span class="tb__start-ring"></span><svg viewBox="0 0 24 24"><path d="M7 17 17 7M8.5 7H17v8.5"/></svg></span>
        <span class="tb__lbl">Start</span>
    </a>
    <button class="tb__tab" type="button" aria-expanded="false" aria-controls="tb-sheet" @if ($tbServices) aria-current="page" @endif data-track="tab_services">
        @if ($tbServices)<span class="tb__glow" aria-hidden="true"></span>@endif
        <svg class="tb__ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4 3.8 8.4 12 12.8l8.2-4.4z"/><path d="m3.8 12.2 8.2 4.4 8.2-4.4"/><path d="m3.8 15.9 8.2 4.4 8.2-4.4"/></svg>
        <span class="tb__lbl">Services</span>
    </button>
    <a class="tb__tab" href="{{ url('/blog') }}" @if ($tbBlog) aria-current="page" @endif data-track="tab_insights">
        @if ($tbBlog)<span class="tb__glow" aria-hidden="true"></span>@endif
        <svg class="tb__ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5.5 4.5h9l4 4V19a.5.5 0 0 1-.5.5H5.5a.5.5 0 0 1-.5-.5V5a.5.5 0 0 1 .5-.5z"/><path d="M14.5 4.5v4h4M8.5 12.5h7M8.5 15.8h4.5"/></svg>
        <span class="tb__lbl">Insights</span>
    </a>
</nav>

{{-- the services sheet: slides up from the tab bar --}}
<div class="tb-sheet" id="tb-sheet" role="dialog" aria-modal="true" aria-label="Services" hidden>
    <button class="tb-sheet__scrim" type="button" tabindex="-1" aria-label="Close"></button>
    <div class="tb-sheet__panel">
        <span class="tb-sheet__grip" aria-hidden="true"></span>
        <p class="tb-sheet__k">Services <span>{{ str_pad($tbServicePages->count(), 2, '0', STR_PAD_LEFT) }}</span></p>
        <ul class="tb-sheet__list">
            @foreach ($tbServicePages as $slug => $sv)
                <li style="--i: {{ $loop->index }}">
                    <a href="{{ url('/services/' . $slug) }}" @if (request()->is('services/' . $slug)) aria-current="page" @endif data-track="tab_service_{{ $slug }}">
                        <span class="tb-sheet__n">{{ $sv['n'] }}</span>
                        <span class="tb-sheet__t"><b>{{ $sv['name'] }}</b><small>{{ $sv['side'] }}</small></span>
                        <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M4 12 12 4M5.5 4H12v6.5"/></svg>
                    </a>
                </li>
            @endforeach
        </ul>
        <a class="tb-sheet__all" href="{{ url('/services') }}" style="--i: {{ $tbServicePages->count() }}">All services <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M4 12 12 4M5.5 4H12v6.5"/></svg></a>
        {{-- the free tools, for anyone not sure which service they need --}}
        <a class="tb-sheet__all tb-sheet__check" href="{{ url('/potential-check') }}" style="--i: {{ $tbServicePages->count() + 1 }}" data-track="tab_check">Losing customers? Free 2-minute check <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M4 12 12 4M5.5 4H12v6.5"/></svg></a>
        <a class="tb-sheet__all tb-sheet__check" href="{{ url('/ai-visibility-check') }}" style="--i: {{ $tbServicePages->count() + 2 }}" data-track="tab_aivis">Can AI assistants find you? Free AI visibility check <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M4 12 12 4M5.5 4H12v6.5"/></svg></a>
    </div>
</div>
