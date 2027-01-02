@extends('layouts.app')

@section('title', 'My favourites')

@section('content')
<p class="page-kicker">Your saved places</p>
<h1 class="h3 mb-1">My favourites</h1>
<p class="text-muted">Restaurants you saved.</p>

@if ($favourites->count() === 0)
    <div class="alert alert-info" role="status">
        You have not saved any restaurants yet.
        <a href="{{ route('search') }}">Search for restaurants</a> or look at
        <a href="{{ route('recommendations') }}">your recommendations</a>, then use "Save to favourites" on a restaurant page.
    </div>
@else
    <div class="row row-cols-1 row-cols-md-2 g-3">
        @foreach ($favourites as $r)
            <div class="col">
                <div class="card h-100 shadow-sm">
                    <div class="card-body d-flex flex-column">
                        <h2 class="h5 mb-1">
                            <a class="text-decoration-none" href="{{ route('restaurants.show', $r->id) }}">{{ $r->name }}</a>
                        </h2>
                        <p class="text-muted mb-2">{{ $r->city }}, {{ $r->state }}</p>

                        <div class="mb-2">
                            <span class="badge text-bg-secondary">{{ $r->cuisine_type }}</span>
                            <span class="badge text-bg-light border">@if ($r->avg_price) {{ ucfirst($r->price_range) }} &middot; about RM{{ number_format($r->avg_price, 0) }} @else Price not available @endif</span>
                            @if ($r->halal_status === 'halal_certified')
                                <span class="badge badge-halal">Halal-certified</span>
                            @elseif ($r->halal_status === 'not_halal')
                                <span class="badge text-bg-light border">Not halal</span>
                            @else
                                <span class="badge text-bg-light border text-muted">Halal status not verified</span>
                            @endif
                        </div>

                        <p class="small text-muted mb-3">Saved {{ \Carbon\Carbon::parse($r->saved_at)->diffForHumans() }}</p>

                        <div class="d-flex gap-2 mt-auto">
                            <a class="btn btn-outline-primary btn-sm" href="{{ route('restaurants.show', $r->id) }}">View details</a>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-offline-save
                                    data-offline-id="{{ $r->id }}" data-offline-name="{{ $r->name }}"
                                    data-offline-cuisine="{{ $r->cuisine_type }}" data-offline-city="{{ $r->city }}"
                                    data-offline-state="{{ $r->state }}" data-offline-price-range="{{ $r->price_range }}"
                                    data-offline-avg-price="{{ $r->avg_price }}" data-offline-halal="{{ $r->halal_status }}"
                                    data-offline-url="{{ route('restaurants.show', $r->id) }}" aria-pressed="false">
                                <i class="bi bi-download me-1" aria-hidden="true"></i>Save offline
                            </button>
                            <form method="POST" action="{{ route('favourite.toggle', $r->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-sm">Remove</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
