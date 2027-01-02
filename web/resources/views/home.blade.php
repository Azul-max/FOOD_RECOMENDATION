@extends('layouts.app')

@section('title', 'Home')

@section('content')
@php
    $first = auth()->check() ? \Illuminate\Support\Str::before(auth()->user()->name, ' ') : null;
    $emoji = [
        'Malay' => '&#x1F35B;', 'Chinese' => '&#x1F961;', 'Indian' => '&#x1F372;', 'Western' => '&#x1F354;',
        'Japanese' => '&#x1F363;', 'Thai' => '&#x1F35C;', 'Korean' => '&#x1F958;', 'Cafe' => '&#x2615;',
        'Seafood' => '&#x1F990;', 'Vegetarian' => '&#x1F957;',
    ];
@endphp

<section class="home-hero bg-brand text-white mb-4">
    <p class="page-kicker">Good food, found well</p>
    @auth
        <p class="mb-1 opacity-75">Hello, {{ $first }}</p>
        <h1 class="h3 fw-bold mb-3">What would you like to eat today?</h1>
    @else
        <h1 class="display-6 fw-bold">Discover your next favourite meal</h1>
        <p class="lead mb-3">Personalised restaurant recommendations for tourists in Malaysia, based on your cuisine, budget and dietary needs.</p>
    @endauth

    <form method="GET" action="{{ route('search') }}" class="d-flex gap-2" role="search">
        <label for="home-q" class="visually-hidden">Search restaurants</label>
        <input type="search" id="home-q" name="q" maxlength="100" class="form-control form-control-lg"
               placeholder="Search by restaurant or city">
        <button class="btn btn-light btn-lg" type="submit" aria-label="Search"><i class="bi bi-search" aria-hidden="true"></i></button>
    </form>

    @guest
        <div class="d-flex flex-wrap gap-2 mt-3">
            <a href="{{ route('register') }}" class="btn btn-light">Get started</a>
            <a href="{{ route('login') }}" class="btn btn-outline-light">Log in</a>
        </div>
    @endguest
</section>

@auth
    @if ($needsProfile)
        <section class="card mb-4">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <h2 class="h6 mb-1">Make your picks personal</h2>
                    <p class="text-muted mb-0">Tell us what you like to eat and we will tailor your recommendations.</p>
                </div>
                <a class="btn btn-brand" href="{{ route('preferences.edit') }}">Set my preferences</a>
            </div>
        </section>
    @endif
@endauth

<section class="mb-4" aria-labelledby="cuisines-title">
    <h2 id="cuisines-title" class="h6 text-muted mb-2">Browse by cuisine</h2>
    <div class="h-scroll">
        @foreach ($cuisineChips as $chip)
            <a class="choice-chip text-decoration-none" href="{{ route('search', ['cuisine' => [$chip->cuisine_type]]) }}">
                <span class="me-1" aria-hidden="true">{!! $emoji[$chip->cuisine_type] ?? '&#x1F37D;&#xFE0F;' !!}</span>{{ $chip->cuisine_type }}
            </a>
        @endforeach
    </div>
</section>

@if ($plain)
    @include('fragments.home-recs', $recs)
@else
    <div id="home-recs" data-fragment-src="{{ route('fragments.home') }}" aria-live="polite">
        @include('partials.skeleton-row', ['count' => 4])
    </div>
    <noscript>
        <div class="alert alert-info">
            Recommendations need JavaScript. <a href="{{ route('home', ['plain' => 1]) }}">Open the plain version</a>.
        </div>
    </noscript>
@endif

@auth
    @if ($recent->count())
        <section class="mb-4" aria-labelledby="recent-title">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 id="recent-title" class="h5 mb-0">Recently viewed</h2>
                <form method="POST" action="{{ route('recently-viewed.clear') }}">
                    @csrf
                    <button type="submit" class="btn btn-link btn-sm text-muted p-0">Clear</button>
                </form>
            </div>
            <div class="restaurant-rail" data-carousel>
                <button class="restaurant-rail__arrow restaurant-rail__arrow--previous" type="button" data-carousel-previous aria-label="Scroll recently viewed left" hidden>
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </button>
                <div class="h-scroll" data-carousel-track tabindex="0" aria-label="Recently viewed restaurants">
                @foreach ($recent as $r)
                    @include('partials.restaurant-mini', ['r' => $r, 'showReason' => false, 'compact' => true])
                @endforeach
                </div>
                <button class="restaurant-rail__arrow restaurant-rail__arrow--next" type="button" data-carousel-next aria-label="Scroll recently viewed right" hidden>
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </button>
            </div>
        </section>
    @endif
@endauth
@endsection
