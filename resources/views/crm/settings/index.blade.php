@php
    $val = fn ($k, $else = null) => old($k, $setup->$k ?? $else);
    $gaps = array_keys(array_filter(['your bank details' => ! $setup->bank_account_number, 'your address' => ! $setup->street, 'your phone number' => ! $setup->phone, 'your logo' => ! $setup->logo_path]));
    $list = count($gaps) > 1 ? implode(', ', array_slice($gaps, 0, -1)) . ' and ' . end($gaps) : ($gaps[0] ?? '');
    $field = fn ($name, $label, $type = 'text', $more = '') => new \Illuminate\Support\HtmlString('<label>' . e($label) . '<input type="' . $type . '" name="' . $name . '" value="' . e($val($name)) . '" ' . $more . '></label>');
@endphp
<x-crm.page title="Settings" small="Your business details" :action="route('crm.settings.update')" files>
    <div class="led-col">
        <section class="dsh-card"><header><h2>Your business</h2></header><div class="lfm">
            @if ($errors->any())<p class="lfm-err" role="alert">Not saved yet. {{ $errors->first() }}</p>@endif
            <div class="lfm-row">
                {{ $field('business_name', 'Business name', 'text', 'required') }}
                {{ $field('email', 'Email', 'email', 'required') }}
                {{ $field('phone', 'Phone', 'tel') }}
                {{ $field('website', 'Website') }}
                {{ $field('registration_number', 'Registration number') }}
                {{ $field('vat_number', 'VAT number, if you’re registered') }}
            </div>
            <label>{{ $setup->logo_path ? 'Replace your logo' : 'Logo' }}. PNG or JPG, up to 2 MB<input type="file" name="logo" accept=".jpg,.jpeg,.png"></label>
            @if ($setup->logo_path)<img class="set-logo" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($setup->logo_path) }}" alt="Your logo now">@endif
        </div></section>
        <section class="dsh-card"><header><h2>Address</h2></header><div class="lfm">
            {{ $field('street', 'Street') }}
            <div class="lfm-row">{{ $field('city', 'City') }}{{ $field('province', 'Province') }}{{ $field('postal_code', 'Postal code') }}<label>Country<input name="country" value="{{ $val('country', 'South Africa') }}"></label></div>
        </div></section>
        <section class="dsh-card"><header><h2>Where clients pay you</h2></header><div class="lfm">
            <div class="lfm-row">{{ $field('bank_name', 'Bank') }}{{ $field('bank_account_name', 'Account name') }}{{ $field('bank_account_number', 'Account number', 'text', 'inputmode="numeric" autocomplete="off"') }}{{ $field('bank_branch_code', 'Branch code', 'text', 'inputmode="numeric"') }}{{ $field('bank_account_type', 'Account type') }}</div>
            <label>How to pay, in your words<textarea name="payment_instructions" rows="3" placeholder="Please use the invoice number as your reference.">{{ $val('payment_instructions') }}</textarea></label>
        </div></section>
    </div>
    <div class="led-col"><section class="dsh-card dsh-money led-stick"><div class="dsh-view">
        <h1 class="dsh-money__say"><span>Clients see these on every quote and invoice.</span> <span data-b>{{ $gaps ? 'Still missing: ' . $list . '.' : 'Nothing is missing.' }}</span></h1>
        <div class="led-save"><button type="submit" class="dsh-btn">Save changes</button><p>Check the account number twice. It’s where your money goes.</p></div>
    </div></section></div>
</x-crm.page>
