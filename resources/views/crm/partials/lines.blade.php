{{-- The lines card on quote, invoice and recurring forms. Needs crmDoc() around it (public/js/crm-doc.js) and $services. --}}
<section class="dsh-card ldc">
    <header><h2>What it’s for</h2><span x-show="currency !== 'ZAR'" x-cloak>Service prices are in rand. Check them.</span></header>
    @if ($errors->has('items.*'))<p class="lfm-err" role="alert">Each line needs a description, a quantity and a price.</p>@endif
    <div class="ldc-rows">
        <div class="ldc-row ldc-head" aria-hidden="true"><span>Description</span><span>Quantity</span><span>Price each</span><span>Total</span><span></span></div>
        <template x-for="(r, i) in rows" :key="r.key">
            <div class="ldc-row">
                <input data-line :name="`items[${i}][description]`" x-model="r.description" aria-label="Description" placeholder="Website design" autocomplete="off">
                <input type="number" :name="`items[${i}][quantity]`" x-model="r.quantity" aria-label="Quantity" min="0" step="0.01">
                <input type="number" :name="`items[${i}][unit_price]`" x-model="r.unit_price" aria-label="Price each" min="0" step="0.01">
                <b x-text="sum(r)"></b>
                <button type="button" class="ldc-x" @click="drop(r)" aria-label="Remove this line"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg></button>
            </div>
        </template>
    </div>
    <div class="led-acts ldc-add">
        <button type="button" class="dsh-btn is-plain" @click="add()">Add a line</button>
        @if ($services->isNotEmpty())
            <select data-native aria-label="Add from your services" @change="addService($event)">
                <option value="">Add from your services</option>
                @foreach ($services->groupBy(fn ($s) => $s->category ?: 'Other') as $group => $list)
                    <optgroup label="{{ $group }}">@foreach ($list as $s)<option value="{{ $s->service_id }}">{{ $s->name }}, {{ \App\Support\Money::show($s->unit_price) }}</option>@endforeach</optgroup>
                @endforeach
            </select>
        @endif
    </div>
</section>
