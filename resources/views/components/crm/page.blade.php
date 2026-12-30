{{--
    A CRM page in the dashboard's style. Styles: public/css/crm-dashboard.css (cards, circle) and crm-list.css (lists, details, forms).
    heading and small: the top bar, and the top of the page on phones. back: where the small link goes.
    data: Alpine state. action: makes the whole page one form (method PUT to update, files for uploads).
    Slot "after": boxes that hold their own form, so can't sit inside the page's.
--}}
@props(['title', 'heading' => null, 'small' => null, 'back' => null, 'data' => '{}', 'action' => null, 'method' => 'POST', 'files' => false, 'after' => null])
@php $heading ??= $title; @endphp
<x-crm::layout :title="$title">
@push('head')
@foreach (['crm-dashboard', 'crm-list'] as $css)
<link rel="stylesheet" href="{{ asset("css/$css.css") }}?v={{ filemtime(public_path("css/$css.css")) }}">
@endforeach
@endpush

<x-slot:heading>
    <span class="lx-hello"><small>@if ($back)<a href="{{ $back }}">{{ $small }}</a>@else{{ $small }}@endif</small><b>{{ $heading }}</b></span>
</x-slot:heading>

@if ($action)<form method="POST" action="{{ $action }}" @if ($files) enctype="multipart/form-data" @endif class="dsh is-page" x-data="{{ $data }}">@csrf @if ($method !== 'POST') @method($method) @endif
@else<div class="dsh is-page" x-data="{{ $data }}">@endif
    <p class="dsh-hello"><small>@if ($back)<a href="{{ $back }}">{{ $small }}</a>@else{{ $small }}@endif</small>{{ $heading }}</p>
    {{ $slot }}
@if ($action)</form>@else</div>@endif
@if ($after)<div class="dsh is-after">{{ $after }}</div>@endif
@include('crm.dashboard.donut-script')
</x-crm::layout>
