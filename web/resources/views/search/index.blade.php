@extends('layouts.app')

@section('title', 'Explore')

@section('content')
@php
    $activeCount = count($chips) - ($term !== '' ? 1 : 0);
@endphp
<p class="page-kicker">Made for your next meal</p>
<h1 class="h3 mb-3">Explore restaurants</h1>

@if ($savedPreferenceFilters)
    <div class="preference-shortcut d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div>
            <h2 class="h6 mb-1">Start with what you already like</h2>
            <p class="small text-muted mb-0">Apply your saved cuisine, budget, location, and dietary choices together.</p>
        </div>
        <a class="btn btn-outline-primary btn-sm" href="{{ route('search', $savedPreferenceFilters) }}">
            <i class="bi bi-stars me-1" aria-hidden="true"></i>Use my food preferences
        </a>
    </div>
@endif

<form method="GET" action="{{ route('search') }}" id="search-form">
    <div class="d-flex gap-2 mb-3">
        <div class="flex-grow-1">
            <label for="q" class="visually-hidden">Name or city</label>
            <input type="search" id="q" name="q" value="{{ $term }}" maxlength="100"
                   class="form-control form-control-lg" placeholder="Search by name or city">
        </div>
        <button class="btn btn-brand" type="submit" aria-label="Search"><i class="bi bi-search" aria-hidden="true"></i></button>
        <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas"
                data-bs-target="#filterSheet" aria-controls="filterSheet">
            <i class="bi bi-sliders" aria-hidden="true"></i>
            <span class="ms-1">Filters
                @if ($activeCount > 0)
                    ({{ $activeCount }})
                @endif
            </span>
        </button>
    </div>

    <div class="row g-4">
        <div class="col-lg-3">
            <div class="offcanvas-lg offcanvas-bottom filter-sheet" tabindex="-1" id="filterSheet" aria-labelledby="filterSheetLabel">
                <div class="offcanvas-header">
                    <h2 class="offcanvas-title h5" id="filterSheetLabel">Filters</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#filterSheet" aria-label="Close filters"></button>
                </div>
                <div class="offcanvas-body">
                    <div class="filter-card w-100">

                        <fieldset class="mb-3">
                            <legend class="fs-6 fw-semibold">Cuisine</legend>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ($cuisines as $cuisine)
                                    @php $cid = 'f-cuisine-'.\Illuminate\Support\Str::slug($cuisine); @endphp
                                    <div>
                                        <input type="checkbox" class="btn-check" name="cuisine[]" id="{{ $cid }}" value="{{ $cuisine }}"
                                               autocomplete="off" @checked(in_array($cuisine, (array) request('cuisine', []), true))>
                                        <label class="choice-chip" for="{{ $cid }}">{{ $cuisine }}</label>
                                    </div>
                                @endforeach
                            </div>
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
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ($priceOptions as $value => $label)
                                    <div>
                                        <input type="checkbox" class="btn-check" name="price[]" id="f-price-{{ $value }}" value="{{ $value }}"
                                               autocomplete="off" @checked(in_array($value, (array) request('price', []), true))>
                                        <label class="choice-chip" for="f-price-{{ $value }}">{{ $label }}</label>
                                    </div>
                                @endforeach
                            </div>
                            <div class="form-text">Budget is up to about RM15, moderate RM15 to RM40, expensive over RM40.</div>
                        </fieldset>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="max_price" class="form-label fw-semibold">Max price (RM)</label>
                                <input type="number" id="max_price" name="max_price" min="1" max="1000" step="1"
                                       value="{{ request('max_price') }}" class="form-control">
                            </div>
                            <div class="col-6">
                                <label for="min_rating" class="form-label fw-semibold">Min rating</label>
                                <select id="min_rating" name="min_rating" class="form-select">
                                    <option value="">Any</option>
                                    @foreach ([3, 4, 5] as $stars)
                                        <option value="{{ $stars }}" @selected((int) request('min_rating') === $stars)>{{ $stars }}+ stars</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="halal" class="form-label fw-semibold">Halal</label>
                            <select id="halal" name="halal" class="form-select" aria-describedby="halalHelp">
                                <option value="">No preference</option>
                                @foreach ($halalOptions as $value => $label)
                                    <option value="{{ $value }}" @selected($sel['halal'] === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div id="halalHelp" class="form-text">
                                Muslim-friendly includes places Saji.my lists as halal or Muslim-operated. That is not a certificate.
                                {{ $certifiedCount }} restaurants have a verified certificate so far.
                            </div>
                        </div>

                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="vegetarian" name="vegetarian" value="1" @checked($sel['vegetarian'])>
                            <label class="form-check-label" for="vegetarian">Vegetarian only</label>
                        </div>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="michelin" name="michelin" value="1" @checked($sel['michelin'])>
                            <label class="form-check-label" for="michelin">MICHELIN-recognised</label>
                        </div>
                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input" type="checkbox" role="switch" id="open24" name="open24" value="1" @checked($sel['open24'])>
                            <label class="form-check-label" for="open24">Open 24 hours</label>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-brand flex-grow-1">Apply filters</button>
                            <a href="{{ route('search') }}" class="btn btn-outline-secondary">Clear all</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <p role="status" class="text-muted mb-0">
                    @if ($results->total() > 0)
                        {{ $results->firstItem() }}&ndash;{{ $results->lastItem() }} of {{ $results->total() }} restaurants
                    @else
                        No restaurants found
                    @endif
                </p>
                <div class="d-flex align-items-center gap-2">
                    <label for="sort" class="small text-muted mb-0">Sort</label>
                    <select id="sort" name="sort" class="form-select form-select-sm w-auto" onchange="this.form.requestSubmit()">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected($sel['sort'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if (count($chips))
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    @foreach ($chips as $chip)
                        <a class="filter-chip" href="{{ $chip['url'] }}" aria-label="Remove filter: {{ $chip['label'] }}">
                            {{ $chip['label'] }} <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </a>
                    @endforeach
                    <a class="small ms-1" href="{{ route('search') }}">Clear all</a>
                </div>
            @endif

            @if ($term === '' && $recentSearches->count())
                <section class="mb-3" aria-labelledby="recent-searches-title">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h2 id="recent-searches-title" class="h6 text-muted mb-0">Recent searches</h2>
                        <button type="submit" form="clear-searches" class="btn btn-link btn-sm text-muted p-0">Clear</button>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($recentSearches as $s)
                            <a class="filter-chip" href="{{ $s['url'] }}"><i class="bi bi-clock-history" aria-hidden="true"></i> {{ $s['label'] }}</a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($ignoredSomething)
                <div class="alert alert-warning py-2" role="alert">Some filter values were not valid and were ignored.</div>
            @endif
            @if ($errors->has('restaurants'))
                <div class="alert alert-danger py-2" role="alert">{{ $errors->first('restaurants') }}</div>
            @endif

            @if ($results->count() === 0)
                <div class="empty-state">
                    <div class="empty-state__icon"><i class="bi bi-search" aria-hidden="true"></i></div>
                    <h2 class="h5">No restaurants match</h2>
                    <p class="text-muted">Try removing a filter above, or start again.</p>
                    @if (($sel['halal'] === 'certified') && $certifiedCount === 0)
                        <p class="text-muted small">No restaurant has a verified halal certificate yet, so "Halal-certified only" cannot show anything. Try "Muslim-friendly".</p>
                    @endif
                    <a class="btn btn-brand" href="{{ route('search') }}">Clear all filters</a>
                </div>
            @else
                <div class="compare-toolbar d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <p class="small text-muted mb-0">Select two or three restaurants to compare them side by side.</p>
                    <button class="btn btn-brand btn-sm" type="submit" formaction="{{ route('restaurants.compare') }}" formmethod="GET">
                        <i class="bi bi-layout-three-columns me-1" aria-hidden="true"></i>Compare selected
                    </button>
                </div>
                <div class="row row-cols-1 row-cols-md-2 g-3">
                    @foreach ($results as $r)
                        <div class="col">
                            <div class="card h-100 shadow-sm">
                                @include('partials.restaurant-image', ['r' => $r])
                                <div class="card-body">
                                    <div class="form-check compare-checkbox mb-2">
                                        <input class="form-check-input" type="checkbox" name="restaurants[]" id="compare-{{ $r->id }}"
                                               value="{{ $r->id }}" @checked(in_array((int) $r->id, $selectedRestaurants, true))
                                               aria-label="Compare {{ $r->name }}">
                                        <label class="form-check-label small" for="compare-{{ $r->id }}">Add to comparison</label>
                                    </div>
                                    <h2 class="h5 mb-1">
                                        <a class="text-decoration-none" href="{{ route('restaurants.show', $r->id) }}">{{ $r->name }}</a>
                                    </h2>
                                    <p class="text-muted mb-2">{{ $r->city }}, {{ $r->state }}</p>

                                    <div class="mb-2">
                                        <span class="badge text-bg-secondary">{{ $r->cuisine_type }}</span>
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

@auth
    <form id="clear-searches" method="POST" action="{{ route('search-history.clear') }}" data-no-loading>
        @csrf
    </form>
@endauth
@endsection
