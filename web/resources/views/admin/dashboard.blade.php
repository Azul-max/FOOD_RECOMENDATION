@extends('layouts.app')

@section('title', 'Admin dashboard')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <h1 class="h3 mb-0">Admin dashboard</h1>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="{{ route('admin.users.index') }}">Manage users</a>
        <a class="btn btn-brand" href="{{ route('admin.restaurants.index') }}">Manage restaurants</a>
    </div>
</div>
<p class="text-muted">Figures are for real users unless a label says otherwise. Simulated development users are counted separately.</p>

<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="card shadow-sm h-100"><div class="card-body">
            <h2 class="h6 text-muted">Users</h2>
            <p class="display-6 mb-1">{{ $stats['users_real'] }}</p>
            <ul class="list-unstyled small mb-0">
                <li>{{ $stats['users_new_week'] }} joined in the last 7 days</li>
                <li>{{ $stats['users_suspended'] }} suspended</li>
                <li>{{ $stats['users_simulated'] }} simulated (development only)</li>
            </ul>
        </div></div>
    </div>

    <div class="col-md-6 col-xl-3">
        <div class="card shadow-sm h-100"><div class="card-body">
            <h2 class="h6 text-muted">Restaurants</h2>
            <p class="display-6 mb-1">{{ $stats['rest_active'] }}</p>
            <ul class="list-unstyled small mb-0">
                <li>{{ $stats['rest_inactive'] }} deactivated</li>
                <li><a href="{{ route('admin.restaurants.index') }}">Open the list</a></li>
            </ul>
        </div></div>
    </div>

    <div class="col-md-6 col-xl-3">
        <div class="card shadow-sm h-100"><div class="card-body">
            <h2 class="h6 text-muted">Halal verification</h2>
            <p class="display-6 mb-1">{{ $stats['halal_certified'] }}</p>
            <ul class="list-unstyled small mb-0">
                <li>verified halal-certified</li>
                <li>{{ $stats['halal_not'] }} marked not halal</li>
                <li>{{ $stats['halal_unknown'] }} not verified</li>
            </ul>
        </div></div>
    </div>

    <div class="col-md-6 col-xl-3">
        <div class="card shadow-sm h-100"><div class="card-body">
            <h2 class="h6 text-muted">Activity</h2>
            <ul class="list-unstyled small mb-0">
                <li>{{ $stats['ratings_real'] }} ratings by real users</li>
                <li>{{ $stats['ratings_sim'] }} simulated ratings</li>
                <li>{{ $stats['lists_seen'] }} recommendation lists shown</li>
                <li>{{ $stats['likes'] }} helpful / {{ $stats['dislikes'] }} not-for-me votes</li>
                <li>{{ $stats['favourites'] }} favourites saved</li>
            </ul>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Most recommended</h2>
            @forelse ($topRecommended as $r)
                <div class="d-flex justify-content-between border-bottom py-1">
                    <a href="{{ route('restaurants.show', $r->id) }}">{{ $r->name }}</a>
                    <span class="text-muted">{{ $r->total }}</span>
                </div>
            @empty
                <p class="text-muted mb-0">No data yet.</p>
            @endforelse
        </div></div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Most favourited</h2>
            @forelse ($topFavourited as $r)
                <div class="d-flex justify-content-between border-bottom py-1">
                    <a href="{{ route('restaurants.show', $r->id) }}">{{ $r->name }}</a>
                    <span class="text-muted">{{ $r->total }}</span>
                </div>
            @empty
                <p class="text-muted mb-0">No data yet.</p>
            @endforelse
        </div></div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Highest rated <span class="text-muted fw-normal">(3+ ratings, includes simulated)</span></h2>
            @forelse ($topRated as $r)
                <div class="d-flex justify-content-between border-bottom py-1">
                    <a href="{{ route('restaurants.show', $r->id) }}">{{ $r->name }}</a>
                    <span class="text-muted">{{ number_format($r->average_rating, 1) }} ({{ $r->total_ratings }})</span>
                </div>
            @empty
                <p class="text-muted mb-0">No data yet.</p>
            @endforelse
        </div></div>
    </div>
</div>
@endsection