@php $disc = $lead->discoveries()->first(); @endphp
<section class="dsh-card">
    <header><h2>Discovery</h2>@if ($disc)<a href="{{ route('crm.discovery.show', $disc) }}">Open</a>@endif</header>
    @if ($disc)
        @php [$na, $nt] = $disc->nextAction(); @endphp
        <dl class="led-dl">
            <div><dt>Status</dt><dd>{{ \App\Models\Discovery::STATUSES[$disc->status] }}</dd></div>
            <div><dt>Progress</dt><dd>{{ $disc->progress }}%</dd></div>
            <div><dt>Next step</dt><dd class="{{ $nt === 'danger' ? 'is-late' : '' }}">{{ $na }}</dd></div>
        </dl>
    @elseif (! in_array($lead->status, ['Converted', 'Closed'], true))
        <p class="led-note">A short questionnaire about their business, to fill in before the call.</p>
        <form method="POST" action="{{ route('crm.discovery.store') }}" class="led-acts">@csrf
            <input type="hidden" name="who" value="lead"><input type="hidden" name="lead_id" value="{{ $lead->lead_id }}">
            @if ($lead->email)<button class="dsh-btn" name="send" value="1">Email invitation</button>@endif
            <button class="dsh-btn is-plain" name="send" value="0">Get a link</button>
        </form>
    @else
        <p class="led-note">None sent.</p>
    @endif
</section>
