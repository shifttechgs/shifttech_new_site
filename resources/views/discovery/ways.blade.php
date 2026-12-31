{{-- how to reach us when there is no booking page: WhatsApp, phone, email --}}
@php $c = config('discovery.contact'); @endphp
<p class="ways"><a href="https://wa.me/{{ $c['whatsapp'] }}" rel="noopener noreferrer">WhatsApp us</a><a href="tel:{{ str_replace(' ', '', $c['phone']) }}">Call {{ $c['phone'] }}</a><a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a></p>
