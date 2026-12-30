<x-crm::layout title="Edit client">
{{-- The form itself: form.blade.php --}}
@push('head')
@foreach (['crm-dashboard', 'crm-list'] as $css)
<link rel="stylesheet" href="{{ asset("css/$css.css") }}?v={{ filemtime(public_path("css/$css.css")) }}">
@endforeach
@endpush

<x-slot:heading>
    <span class="lx-hello"><small><a href="{{ route('crm.clients.show', $client) }}">Back to their page</a></small><b>Edit client</b></span>
</x-slot:heading>

@include('crm.clients.form', ['client' => $client, 'heading' => 'Edit client', 'action' => route('crm.clients.update', $client), 'save' => 'Save changes', 'back' => route('crm.clients.show', $client), 'backLabel' => 'Back to their page'])
</x-crm::layout>
