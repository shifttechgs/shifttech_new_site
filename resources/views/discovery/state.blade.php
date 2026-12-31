@extends('discovery.layout')
@php
    [$h, $p] = match ($state) {
        'expired' => ['This link has expired.', 'Links work for ' . config('discovery.expires_days') . ' days. Send us a message and we’ll give you a new one. Anything you already filled in is still there.'],
        'revoked' => ['This link is no longer in use.', 'We may have sent you a newer one, so check your inbox. If not, send us a message.'],
        'session' => ['Please open your link again.', 'Use the button in the email or message we sent you. Anything you already filled in is still there.'],
        'completed' => [null, null],
        default => ['We can’t find this link.', 'Part of it may be missing. Try the button in the email we sent you, or send us a message.'],
    };
@endphp
@section('title', $h ? rtrim($h, '.') : 'Thank you')
@section('body_class', 'night')
@section('body')
<header class="top"><a href="{{ url('/') }}" class="top__logo"><img src="/assets/images/logo/shifttech-white.png" alt="ShiftTech" height="26"></a></header>
<main class="hello">
    <div class="hello__in">
        @if ($state === 'completed')
            @include('discovery.done')
        @else
            <p class="k">Business discovery</p>
            <h1 class="big">{{ $h }}</h1>
            <p class="lead">{{ $p }}</p>
            @include('discovery.ways')
        @endif
    </div>
</main>
@endsection
