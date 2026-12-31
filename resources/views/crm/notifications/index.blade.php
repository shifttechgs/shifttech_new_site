<x-crm.page title="Notifications" small="Newest first">
    <section class="dsh-card dsh-money ntf-top"><div class="dsh-view">
        <h1 class="dsh-money__say"><span>{{ $unread ? ($unread === 1 ? 'One you haven’t read.' : "$unread you haven’t read.") : 'You’re up to date.' }}</span></h1>
        @if ($unread)<div class="dsh-decide"><form method="POST" action="{{ route('crm.notifications.read-all') }}">@csrf<button type="submit" class="dsh-btn">Mark all as read</button></form></div>@endif
    </div></section>
    <section class="dsh-card lds" aria-label="Notifications">
        @if ($notifications->isEmpty())<p class="lds-empty">Nothing yet. New leads, accepted quotes and payments show here.</p>
        @else
            <ul class="ntf">
                @foreach ($notifications as $n)
                    <li @class(['is-new' => ! $n->is_read, 'is-late' => $n->type === 'danger'])>
                        <div><b>@if (! $n->is_read)<span class="lds-sr">Not read: </span>@endif{{ trim(preg_replace('/!?\s*[\x{2600}-\x{27BF}\x{1F300}-\x{1FAFF}]\x{FE0F}?/u', '', $n->title)) }}</b><p>{{ $n->description }}</p></div>
                        <time datetime="{{ $n->created_at->toIso8601String() }}">{{ ucfirst($n->created_at->diffForHumans()) }}</time>
                        <div class="lds-acts">
                            @if ($n->link)<a class="lds-edit" href="{{ str_replace('/useluminii/', '/luminii/', $n->link) }}" aria-label="Open: {{ $n->title }}">Open</a>@endif
                            @if (! $n->is_read)<form method="POST" action="{{ route('crm.notifications.read', $n) }}">@csrf<button type="submit" class="lds-edit">Mark as read</button></form>@endif
                        </div>
                    </li>
                @endforeach
            </ul>
            @include('crm.partials.list-foot', ['paginator' => $notifications])
        @endif
    </section>
</x-crm.page>
