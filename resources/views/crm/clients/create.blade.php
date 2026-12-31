<x-crm::layout title="Add client">
{{-- The form itself: form.blade.php --}}
@push('head')
@foreach (['crm-dashboard', 'crm-list'] as $css)
<link rel="stylesheet" href="{{ asset("css/$css.css") }}?v={{ filemtime(public_path("css/$css.css")) }}">
@endforeach
@endpush

<x-slot:heading>
    <span class="lx-hello"><small><a href="{{ route('crm.clients.index') }}">Back to clients</a></small><b>Add a client</b></span>
</x-slot:heading>

@include('crm.clients.form', ['client' => new \App\Models\BusinessClient(['client_type' => 'Client', 'country' => 'South Africa']), 'heading' => 'Add a client', 'action' => route('crm.clients.store'), 'save' => 'Add client', 'back' => route('crm.clients.index'), 'backLabel' => 'Back to clients'])
</x-crm::layout>
