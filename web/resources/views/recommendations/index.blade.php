@extends('layouts.app')

@section('title', 'For You')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div>
        <p class="page-kicker">Your personal shortlist</p>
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

@if ($plain)
    @include('fragments.recommendation-list', $data + ['prefs' => $prefs, 'maxPrice' => $maxPrice])
@else
    <div id="rec-list" data-fragment-src="{{ $fragmentUrl }}" aria-live="polite">
        @include('partials.skeleton-grid', ['count' => 6])
    </div>
    <noscript>
        <div class="alert alert-info">
            This list needs JavaScript.
            <a href="{{ route('recommendations', array_filter(['plain' => 1, 'max_price' => $maxPrice])) }}">Open the plain version</a>.
        </div>
    </noscript>
@endif
@endsection
