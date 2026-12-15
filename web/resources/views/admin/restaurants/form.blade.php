@extends('layouts.app')

@section('title', $restaurant ? 'Edit restaurant' : 'Add a restaurant')

@section('content')
@php
    $isEdit = $restaurant !== null;
    $v = fn ($key, $default = '') => old($key, $restaurant->{$key} ?? $default);
@endphp

<p><a href="{{ route('admin.restaurants.index') }}">&larr; Back to the list</a></p>
<h1 class="h3 mb-3">{{ $isEdit ? 'Edit restaurant' : 'Add a restaurant' }}</h1>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ $isEdit ? route('admin.restaurants.update', $restaurant->id) : route('admin.restaurants.store') }}">
    @csrf

    <div class="card shadow-sm mb-4"><div class="card-body p-4">
        <h2 class="h5">Basic details</h2>
        <div class="mb-3">
            <label for="name" class="form-label">Name</label>
            <input type="text" id="name" name="name" value="{{ $v('name') }}" maxlength="150" required class="form-control">
        </div>
        <div class="mb-3">
            <label for="cuisine_type" class="form-label">Cuisine</label>
            <select id="cuisine_type" name="cuisine_type" class="form-select" required>
                <option value="">Choose...</option>
                @foreach ($cuisines as $cuisine)
                    <option value="{{ $cuisine }}" @selected($v('cuisine_type') === $cuisine)>{{ $cuisine }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-0">
            <label for="description" class="form-label">Description <span class="text-muted">(optional, your own words)</span></label>
            <textarea id="description" name="description" rows="2" maxlength="1000" class="form-control">{{ $v('description') }}</textarea>
        </div>
    </div></div>

    <div class="card shadow-sm mb-4"><div class="card-body p-4">
        <h2 class="h5">Location</h2>
        <div class="mb-3">
            <label for="address" class="form-label">Address</label>
            <input type="text" id="address" name="address" value="{{ $v('address') }}" maxlength="255" required class="form-control">
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="city" class="form-label">City or town</label>
                <input type="text" id="city" name="city" value="{{ $v('city') }}" maxlength="60" required class="form-control">
            </div>
            <div class="col-md-6">
                <label for="state" class="form-label">State</label>
                <select id="state" name="state" class="form-select" required>
                    <option value="">Choose...</option>
                    @foreach ($states as $state)
                        <option value="{{ $state }}" @selected($v('state') === $state)>{{ $state }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="latitude" class="form-label">Latitude <span class="text-muted">(optional)</span></label>
                <input type="number" id="latitude" name="latitude" value="{{ $v('latitude') }}" step="any" min="-90" max="90" class="form-control">
            </div>
            <div class="col-md-6">
                <label for="longitude" class="form-label">Longitude <span class="text-muted">(optional)</span></label>
                <input type="number" id="longitude" name="longitude" value="{{ $v('longitude') }}" step="any" min="-180" max="180" class="form-control">
            </div>
        </div>
        <div class="form-text">The map link on the restaurant page uses these two numbers.</div>
    </div></div>

    <div class="card shadow-sm mb-4"><div class="card-body p-4">
        <h2 class="h5">Price and opening hours</h2>
        <div class="mb-3">
            <label for="avg_price" class="form-label">Average price per person (RM)</label>
            <input type="number" id="avg_price" name="avg_price" value="{{ $v('avg_price') }}" step="0.01" min="1" max="5000"
                   required aria-describedby="priceHelp" class="form-control">
            <div id="priceHelp" class="form-text">The price band is worked out for you: budget up to RM15, moderate RM15 to RM40, expensive over RM40.</div>
        </div>
        <div class="mb-0">
            <label for="operating_hours" class="form-label">Opening hours <span class="text-muted">(optional)</span></label>
            <input type="text" id="operating_hours" name="operating_hours" value="{{ $v('operating_hours') }}" maxlength="255"
                   placeholder="e.g. Daily: 09:00-21:00; Fri: Closed" class="form-control">
        </div>
    </div></div>

    <div class="card shadow-sm mb-4"><div class="card-body p-4">
        <h2 class="h5">Halal information</h2>
        <div class="mb-3">
            <label for="halal_status" class="form-label">Halal status</label>
            <select id="halal_status" name="halal_status" class="form-select" required>
                @foreach (['unknown' => 'Not verified', 'halal_certified' => 'Halal-certified (checked)', 'not_halal' => 'Not halal'] as $value => $label)
                    <option value="{{ $value }}" @selected($v('halal_status', 'unknown') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-0">
            <label for="halal_source" class="form-label">Where and when you checked it</label>
            <input type="text" id="halal_source" name="halal_source" value="{{ $v('halal_source') }}" maxlength="255"
                   aria-describedby="halalHelp" class="form-control">
            <div id="halalHelp" class="form-text">
                Required for "Halal-certified". Include the source, the certificate expiry date and the date you checked,
                for example: MYeHALAL, valid until 2027-03-31, checked 2026-12-15. A name, a Muslim owner or a pork-free sign is not a certificate.
            </div>
        </div>
    </div></div>

    <button type="submit" class="btn btn-brand">{{ $isEdit ? 'Save changes' : 'Add restaurant' }}</button>
    <a href="{{ route('admin.restaurants.index') }}" class="btn btn-outline-secondary ms-2">Cancel</a>
</form>
@endsection