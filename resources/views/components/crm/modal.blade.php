{{--
    "Are you sure?" and small forms. show: the Alpine variable that opens it. action: where it posts, or bind: an Alpine
    expression for that. Put it straight inside the page: a fixed box inside a frosted card would be trapped in it.
--}}
@props(['show', 'title', 'yes', 'no' => 'Cancel', 'action' => null, 'bind' => null, 'method' => 'POST', 'late' => false])
<div x-show="{{ $show }}" x-cloak class="crm-modal-overlay" @click.self="{{ $show }} = null" @keydown.escape.window="{{ $show }} = null">
    <div class="crm-modal led-modal" role="dialog" aria-modal="true" aria-label="{{ $title }}">
        <h2>{{ $title }}</h2>
        <form method="POST" @if ($bind) :action="{{ $bind }}" @else action="{{ $action }}" @endif>@csrf @if ($method !== 'POST') @method($method) @endif
            {{ $slot }}
            <div class="led-acts">
                <button type="submit" class="dsh-btn {{ $late ? 'is-late' : '' }}">{{ $yes }}</button>
                <button type="button" class="dsh-btn is-plain" @click="{{ $show }} = null">{{ $no }}</button>
            </div>
        </form>
    </div>
</div>
