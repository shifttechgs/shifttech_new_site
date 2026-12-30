<p class="k">Business discovery</p>
<h1 class="big" tabindex="-1">Thank you, {{ $d->firstName() }}.</h1>
<p class="lead">We’ve received your answers. Our team will review them before our conversation so we can focus on what matters most to your business.</p>
<p class="lead">We’ll be in touch within 24 hours.</p>
@if ($url = config('discovery.booking_url'))
    <a class="btn btn--lime" href="{{ $url }}" rel="noopener noreferrer">Book a discovery call <span aria-hidden="true">→</span></a>
@else
    <p class="lead lead--s">Rather set up a call now?</p>
    @include('discovery.ways')
@endif
