@extends('layouts.app')

@section('title', 'Search restaurants')

@section('content')
<h1 class="h3 mb-3">Find a restaurant</h1>

<form method="GET" action="{{ route('search') }}">
<div class="row g-4">

    <div class="col-lg-3">
        <div class="card shadow-sm">
            <div class="card-body">

                <div class="mb-3">
                    <label for="q" class="form-label fw-semibold">Name or city</label>
                    <input type="search" id="q" name="q" value="{{ request('q') }}" maxlength="100"
                           class="form-control" placeholder="e.g. nasi kerabu">
                </div>

                <fieldset class="mb-3">
                    <legend class="fs-6 fw-semibold">Cuisine</legend>
                    @foreach ($cuisines as $cuisine)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="cuisine[]"
                                   id="cuisine-{{ Str::slug($cuisine) }}" value="{{ $cuisine }}"
                                   @checked(in_array($cuisine, (array) request('cuisine', []), true))>
                            <label class="form-check-label" for="cuisine-{{ Str::slug($cuisine) }}">{{ $cuisine }}</label>
                        </div>
                    @endforeach
                </fieldset>

                <div class="mb-3">
                    <label for="state" class="form-label fw-semibold">State</label>
                    <select id="state" name="state" class="form-select">
                        <option value="">Any state</option>
                        @foreach ($states as $state)
                            <option value="{{ $state }}" @selected(request('state') === $state)>{{ $state }}</option>
                        @endforeach
                    </select>
                </div>

                <fieldset class="mb-3">
                    <legend class="fs-6 fw-semibold">Price</legend>
                    @foreach (['budget' => 'Budget (up to about RM15)', 'moderate' => 'Moderate (RM15 to RM40)', 'expensive' => 'Expensive (over RM40)'] as $value => $label)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="price[]" id="price-{{ $value }}"
                                   value="{{ $value }}" @checked(in_array($value, (array) request('price', []), true))>
                            <label class="form-check-label" for="price-{{ $value }}">{{ $label }}</label>
                        </div>
                    @endforeach
                </fieldset>

                <div class="mb-3">
                    <label for="max_price" class="form-label fw-semibold">Max price per person (RM)</label>
                    <input type="number" id="max_price" name="max_price" min="1" max="1000" step="1"
                           value="{{ request('max_price') }}" class="form-control">
                </div>

                <div class="mb-3">
                    <label for="min_rating" class="form-label fw-semibold">Minimum rating</label>
                    <select id="min_rating" name="min_rating" class="form-select">
                        <option value="">Any</option>
                        @foreach ([3, 4, 5] as $stars)
                            <option value="{{ $stars }}" @selected((int) request('min_rating') === $stars)>{{ $stars }} stars and up</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-check mb-1">
                    <input class="form-check-input" type="checkbox" id="halal" name="halal" value="1"
                           aria-describedby="halalHelp" @checked(request()->boolean('halal'))>
                    <label class="form-check-label" for="halal">Halal-certified only</label>
                </div>
                <div id="halalHelp" class="form-text mb-3">
                    Only restaurants whose certificate we have checked. Right now {{ $certifiedCount }} are verified.
                </div>

                <div class="mb-3">
                    <label for="sort" class="form-label fw-semibold">Sort by</label>
                    <select id="sort" name="sort" class="form-select">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected(request('sort', 'relevance') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-brand">Apply filters</button>
                    <a href="{{ route('search') }}" class="btn btn-outline-secondary">Clear all</a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <p role="status" class="text-muted">
            @if ($results->total() > 0)
                Showing {{ $results->firstItem() }}&ndash;{{ $results->lastItem() }} of {{ $results->total() }} restaurants
            @else
                No restaurants found
            @endif
        </p>

        @if ($ignoredSomething)
            <div class="alert alert-warning py-2" role="alert">Some filter values were not valid and were ignored.</div>
        @endif

        @if ($results->count() === 0)
            <div class="alert alert-info" role="status">
                No restaurants match your search. Try removing a filter, or
                <a href="{{ route('search') }}">clear all filters</a>.
                @if (request()->boolean('halal') && $certifiedCount === 0)
                    <br>No restaurant has a verified halal certificate yet, so the halal-only filter cannot show anything.
                @endif
            </div>
        @else
            <div class="row row-cols-1 row-cols-md-2 g-3">
                @foreach ($results as $r)
                    <div class="col">
                        <div class="card h-100 shadow-sm">
                            <div class="card-body">
                                <h2 class="h5 mb-1">
                                    <a class="text-decoration-none" href="{{ route('restaurants.show', $r->id) }}">{{ $r->name }}</a>
                                </h2>
                                <p class="text-muted mb-2">{{ $r->city }}, {{ $r->state }}</p>

                                <div class="mb-2">
                                    <span class="badge text-bg-secondary">{{ $r->cuisine_type }}</span>
                                    <span class="badge text-bg-light border">{{ ucfirst($r->price_range) }} &middot; about RM{{ number_format($r->avg_price, 0) }}</span>
                                    @if ($r->halal_status === 'halal_certified')
                                        <span class="badge badge-halal">Halal-certified</span>
                                    @elseif ($r->halal_status === 'not_halal')
                                        <span class="badge text-bg-light border">Not halal</span>
                                    @else
                                        <span class="badge text-bg-light border text-muted">Halal status not verified</span>
                                    @endif
                                    @if ($r->michelin)
                                        <span class="badge text-bg-warning">{{ $r->michelin }}</span>
                                    @endif
                                </div>

                                <p class="mb-0 small">
                                    @if ($r->total_ratings > 0)
                                        <span class="text-warning" aria-hidden="true">&#9733;</span>
                                        {{ number_format($r->average_rating, 1) }}
                                        <span class="text-muted">({{ $r->total_ratings }} {{ $r->total_ratings === 1 ? 'rating' : 'ratings' }})</span>
                                    @else
                                        <span class="text-muted">No ratings yet</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <nav class="mt-4" aria-label="Search result pages">
                {{ $results->links('pagination::bootstrap-5') }}
            </nav>
        @endif
    </div>

</div>
</form>
@endsection