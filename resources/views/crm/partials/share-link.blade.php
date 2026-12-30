{{-- The private link a client opens. $url, $note --}}
<section class="dsh-card" x-data="{ done: false }">
    <header><h2>Client’s link</h2></header>
    <p class="led-note">{{ $note }}</p>
    <div class="led-link">
        <input readonly value="{{ $url }}" aria-label="Client’s link" x-ref="url" @focus="$el.select()">
        <button type="button" class="dsh-btn is-plain" @click="navigator.clipboard ? navigator.clipboard.writeText($refs.url.value).then(() => done = true) : $refs.url.select(); setTimeout(() => done = false, 2500)" x-text="done ? 'Copied' : 'Copy'">Copy</button>
    </div>
</section>
