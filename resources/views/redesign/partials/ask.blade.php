{{-- The closing ask on the inner pages: a dark band with one question and the way in (the contact page).
     $ask: the question. $track: an analytics id. $p (optional): the line under it. --}}
@php
    $askLines = collect(is_array($ask) ? $ask : [$ask])->map(fn ($l, $i) => '<span class="sp-ln"><span style="--i: ' . $i . '">' . e($l) . '</span></span>')->implode(' ');
@endphp
<section class="sp-ask">
    <div class="sp-ask__in">
        <p class="sp-k sp-up">The first step</p>
        <h2 class="sp-ask__h sp-lines">{!! $askLines !!}</h2>
        <p class="sp-ask__p sp-up">{{ $p ?? 'Thirty minutes, free. Tell us where it’s stuck, and we’ll tell you honestly what would fix it, and what it would take.' }}</p>
        <div class="sp-ask__row sp-up">
            <a class="sp-ask__btn" href="{{ url('/contact') }}" data-track="ask_{{ $track }}">
                <span>tell us the problem</span>
                <span class="wc__arrow" aria-hidden="true"><svg viewBox="0 0 16 16" width="12" height="12"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span>
            </a>
            <a class="ln sp-ask__ln" href="mailto:sales@shifttechgs.com" data-track="ask_email_{{ $track }}">sales@shifttechgs.com</a>
        </div>
    </div>
</section>
