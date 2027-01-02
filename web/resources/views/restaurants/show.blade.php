@extends('layouts.app')

@section('title', $restaurant->name)

@section('content')
@php
    // What Saji.my's own label means, in plain words. None of these is a halal certificate.
    $sajiLabels = [
        'halal'            => 'Listed as halal by Saji.my (not verified by us)',
        'pengusaha-muslim' => 'Muslim-operated (this is not a halal certificate)',
        'tiada-babi'       => 'Pork-free (this is not a halal certificate)',
        'bukan-halal'      => 'Not halal',
        'vegetarian'       => 'Vegetarian (this is not a halal certificate)',
        'tidak-pasti'      => 'Halal status unclear',
        'pelbagai'         => 'Mixed menu',
    ];
    $sajiText = $sajiLabels[$restaurant->saji_halal_label] ?? null;
@endphp

<p><a href="{{ auth()->check() ? route('recommendations') : route('home') }}">&larr; Back</a></p>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm mb-4">
            @include('partials.restaurant-image', ['r' => $restaurant])
            <div class="card-body p-4">
                <h1 class="h3">{{ $restaurant->name }}</h1>
                <button type="button" class="btn btn-outline-secondary btn-sm mb-2" data-offline-save
                        data-offline-id="{{ $restaurant->id }}" data-offline-name="{{ $restaurant->name }}"
                        data-offline-cuisine="{{ $restaurant->cuisine_type }}" data-offline-city="{{ $restaurant->city }}"
                        data-offline-state="{{ $restaurant->state }}" data-offline-price-range="{{ $restaurant->price_range }}"
                        data-offline-avg-price="{{ $restaurant->avg_price }}" data-offline-halal="{{ $restaurant->halal_status }}"
                        data-offline-url="{{ route('restaurants.show', $restaurant->id) }}"
                        data-offline-menu="{{ $menu->map(fn ($item) => ['name' => $item->food_name, 'price' => number_format($item->food_price, 2, '.', '')])->toJson() }}"
                        aria-pressed="false">
                    <i class="bi bi-download me-1" aria-hidden="true"></i>Save details offline
                </button>
                @auth
                    <form method="POST" action="{{ route('favourite.toggle', $restaurant->id) }}" class="mb-2">
                        @csrf
                        <button type="submit" class="btn btn-sm {{ $isFavourite ? 'btn-warning' : 'btn-outline-warning' }}">
                            @if ($isFavourite) &#9733; Saved to favourites (click to remove) @else &#9734; Save to favourites @endif
                        </button>
                    </form>
                @endauth
                <p class="text-muted mb-2">{{ $restaurant->address }}</p>

                <div class="mb-3">
                    <span class="badge text-bg-secondary">{{ $restaurant->cuisine_type }}</span>
                    <span class="badge text-bg-light border">@if ($restaurant->avg_price) {{ ucfirst($restaurant->price_range) }} &middot; about RM{{ number_format($restaurant->avg_price, 0) }} per person @else Price not available @endif</span>
                    @if ($restaurant->halal_status === 'halal_certified')
                        <span class="badge badge-halal">Halal-certified</span>
                    @elseif ($restaurant->halal_status === 'not_halal')
                        <span class="badge text-bg-light border">Not halal</span>
                    @else
                        <span class="badge text-bg-light border text-muted">Halal status not verified</span>
                    @endif
                    @if ($restaurant->michelin)
                        <span class="badge text-bg-warning">{{ $restaurant->michelin }}</span>
                    @endif
                    @if ($restaurant->is_24h)
                        <span class="badge text-bg-info">Open 24 hours</span>
                    @endif
                </div>

                <h2 class="h6">Halal information</h2>
                <ul class="mb-3">
                    @if ($restaurant->halal_status === 'halal_certified')
                        <li>Verified halal-certified. Source: {{ $restaurant->halal_source }}</li>
                    @else
                        <li>We have not verified a halal certificate for this restaurant.</li>
                    @endif
                    @if ($sajiText)
                        <li>Saji.my label: {{ $sajiText }}</li>
                    @endif
                </ul>

                @if ($restaurant->operating_hours)
                    <h2 class="h6">Opening hours</h2>
                    <div class="mb-3">
                        @foreach (explode('; ', $restaurant->operating_hours) as $line)
                            <div>{{ $line }}</div>
                        @endforeach
                    </div>
                @endif

                @if ($restaurant->latitude && $restaurant->longitude)
                    <a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener noreferrer"
                       href="https://www.google.com/maps/search/?api=1&amp;query={{ $restaurant->latitude }},{{ $restaurant->longitude }}">
                        View on map
                    </a>
                @endif
            </div>
        </div>

        @if ($menu->count())
            <div class="card shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 class="h5">Popular dishes</h2>
                    <ul class="list-unstyled mb-0">
                        @foreach ($menu as $item)
                            <li class="d-flex justify-content-between border-bottom py-1">
                                <span>{{ $item->food_name }}</span>
                                <span class="text-muted">RM{{ number_format($item->food_price, 2) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                <h2 class="h5">Ratings</h2>
                @if ($restaurant->total_ratings > 0)
                    <p class="mb-1">
                        <strong>{{ number_format($restaurant->average_rating, 1) }} / 5</strong>
                        from {{ $restaurant->total_ratings }} {{ $restaurant->total_ratings === 1 ? 'rating' : 'ratings' }}
                    </p>
                    <p class="text-muted small">In this prototype many ratings are simulated for development.</p>
                @else
                    <p class="text-muted">No ratings yet.</p>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @auth
                    <form method="POST" action="{{ route('rating.store', $restaurant->id) }}">
                        @csrf
                        <fieldset>
                            <legend class="fs-6 fw-semibold">{{ $myRating ? 'Your rating' : 'Rate this restaurant' }}</legend>
                            @php $current = (int) old('rating_score', $myRating->rating_score ?? 0); @endphp
                            @foreach ([1 => '1 - Poor', 2 => '2 - Fair', 3 => '3 - Good', 4 => '4 - Very good', 5 => '5 - Excellent'] as $value => $text)
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="rating_score" id="rating-{{ $value }}"
                                           value="{{ $value }}" @checked($current === $value) required>
                                    <label class="form-check-label" for="rating-{{ $value }}">{{ $text }}</label>
                                </div>
                            @endforeach
                        </fieldset>

                        <div class="mt-3">
                            <label for="review_text" class="form-label">Review <span class="text-muted">(optional)</span></label>
                            <textarea id="review_text" name="review_text" rows="3" maxlength="500"
                                      class="form-control @error('review_text') is-invalid @enderror">{{ old('review_text', $myRating->review_text ?? '') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-brand mt-3">{{ $myRating ? 'Update rating' : 'Submit rating' }}</button>
                    </form>
                @else
                    <p class="mb-0"><a href="{{ route('login') }}">Log in</a> to rate this restaurant.</p>
                @endauth
            </div>
        </div>

        @if ($reviews->count())
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5">Reviews</h2>
                    @foreach ($reviews as $review)
                        <div class="border-bottom py-2">
                            <div>
                                <span class="text-warning" aria-label="{{ $review->rating_score }} out of 5">
                                    {!! str_repeat('&#9733;', $review->rating_score) . str_repeat('&#9734;', 5 - $review->rating_score) !!}
                                </span>
                                <span class="text-muted small">{{ $review->username }} &middot; {{ \Carbon\Carbon::parse($review->updated_at)->diffForHumans() }}</span>
                            </div>
                            <div>{{ $review->review_text }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@if (count($similar))
    <section class="mt-4" aria-labelledby="similar-title">
        <h2 id="similar-title" class="h5 mb-3">More like this</h2>
        <div class="restaurant-rail" data-carousel>
            <button class="restaurant-rail__arrow restaurant-rail__arrow--previous" type="button" data-carousel-previous aria-label="Scroll similar restaurants left" hidden>
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            <div class="h-scroll" data-carousel-track tabindex="0" aria-label="More restaurants like this">
            @foreach ($similar as $s)
                @include('partials.restaurant-mini', ['r' => $s])
            @endforeach
            </div>
            <button class="restaurant-rail__arrow restaurant-rail__arrow--next" type="button" data-carousel-next aria-label="Scroll similar restaurants right" hidden>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
        </div>
    </section>
@endif
@endsection
