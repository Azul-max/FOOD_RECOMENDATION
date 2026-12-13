@extends('layouts.app')

@section('title', 'For You')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div>
        <h1 class="h3 mb-1">Recommended for you</h1>
        <p class="text-muted mb-0">
            @if (count($prefs['cuisines']))
                Based on your favourites ({{ implode(', ', $prefs['cuisines']) }}) and a budget of up to RM{{ number_format($prefs['budget_max'], 0) }}.
            @else
                You have not chosen any favourite cuisines yet, so these are general suggestions.
            @endif
            <a href="{{ route('preferences.edit') }}">Change preferences</a>
        </p>
    </div>

    <form method="GET" action="{{ route('recommendations') }}" class="d-flex align-items-end gap-2">
        <div>
            <label for="max_price" class="form-label small mb-0">Max price per person (RM)</label>
            <input type="number" step="1" min="1" max="1000" id="max_price" name="max_price"
                   value="{{ $maxPrice ? (int) $maxPrice : '' }}" class="form-control form-control-sm">
        </div>
        <button class="btn btn-brand btn-sm" type="submit">Apply</button>
        @if ($maxPrice)
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('recommendations') }}">Clear</a>
        @endif
    </form>
</div>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif

@if ($engineDown)
    <div class="alert alert-warning" role="alert">
        The recommendation service is not running right now. Start it in a separate terminal with
        <code>python engine\api.py</code>, then reload this page.
    </div>
@elseif (count($results) === 0)
    <div class="alert alert-info" role="status">
        {{ $note ?: 'No restaurants match your current settings. Try changing your preferences or the price limit.' }}
    </div>
@else
    <div class="row g-3">
        @foreach ($results as $r)
            <div class="col-md-6">
                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <h2 class="h5 mb-1">{{ $r['rank'] }}. {{ $r['name'] }}</h2>
                            <span class="badge text-bg-primary" title="How well this matches your preferences">
                                {{ min(100, (int) round($r['score'] * 100)) }}% match
                            </span>
                        </div>
                        <p class="text-muted mb-2">{{ $r['city'] }}, {{ $r['state'] }}</p>

                        <div class="mb-2">
                            <span class="badge text-bg-secondary">{{ $r['cuisine'] }}</span>
                            <span class="badge text-bg-light border">{{ ucfirst($r['price_range']) }} &middot; about RM{{ number_format($r['avg_price'], 0) }}</span>
                            @if ($r['halal_status'] === 'halal_certified')
                                <span class="badge badge-halal">Halal-certified</span>
                            @elseif ($r['halal_status'] === 'not_halal')
                                <span class="badge text-bg-light border">Not halal</span>
                            @else
                                <span class="badge text-bg-light border text-muted">Halal status not verified</span>
                            @endif
                        </div>

                        <p class="mb-0"><strong>Why:</strong> {{ $r['reason'] }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <p class="text-muted small mt-3">
        Restaurant details come from Saji.my. In this prototype, other users' ratings are simulated for development.
        The match percentage compares restaurants for you; it is not a probability.
    </p>
@endif
@endsection