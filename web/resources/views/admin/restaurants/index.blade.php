@extends('layouts.app')

@section('title', 'Manage restaurants')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Manage restaurants</h1>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="{{ route('admin.dashboard') }}">Dashboard</a>
        <a class="btn btn-brand" href="{{ route('admin.restaurants.create') }}">Add a restaurant</a>
    </div>
</div>

<form method="GET" action="{{ route('admin.restaurants.index') }}" class="row g-2 align-items-end mb-3">
    <div class="col-sm-6 col-md-5">
        <label for="q" class="form-label small mb-0">Name or city</label>
        <input type="search" id="q" name="q" value="{{ $q }}" maxlength="100" class="form-control">
    </div>
    <div class="col-sm-4 col-md-3">
        <label for="status" class="form-label small mb-0">Status</label>
        <select id="status" name="status" class="form-select">
            <option value="all" @selected($status === 'all')>All</option>
            <option value="active" @selected($status === 'active')>Active</option>
            <option value="inactive" @selected($status === 'inactive')>Deactivated</option>
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-brand" type="submit">Filter</button></div>
</form>

<p role="status" class="text-muted">{{ $restaurants->total() }} restaurants</p>

<div class="table-responsive">
    <table class="table table-hover align-middle bg-white shadow-sm">
        <thead>
            <tr>
                <th scope="col">Name</th>
                <th scope="col">Location</th>
                <th scope="col">Cuisine</th>
                <th scope="col" class="text-end">Avg price</th>
                <th scope="col">Halal</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-end">Ratings</th>
                <th scope="col"><span class="visually-hidden">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($restaurants as $r)
                <tr class="{{ $r->is_active ? '' : 'text-muted' }}">
                    <td>
                        @if ($r->is_active)
                            <a href="{{ route('restaurants.show', $r->id) }}">{{ $r->name }}</a>
                        @else
                            {{ $r->name }}
                        @endif
                    </td>
                    <td>{{ $r->city }}, {{ $r->state }}</td>
                    <td>{{ $r->cuisine_type }}</td>
                    <td class="text-end">RM{{ number_format($r->avg_price, 0) }}</td>
                    <td>
                        @if ($r->halal_status === 'halal_certified')
                            <span class="badge badge-halal">Certified</span>
                        @elseif ($r->halal_status === 'not_halal')
                            <span class="badge text-bg-light border">Not halal</span>
                        @else
                            <span class="badge text-bg-light border text-muted">Not verified</span>
                        @endif
                    </td>
                    <td>
                        @if ($r->is_active)
                            <span class="badge text-bg-success">Active</span>
                        @else
                            <span class="badge text-bg-secondary">Deactivated</span>
                        @endif
                    </td>
                    <td class="text-end">{{ $r->total_ratings }}</td>
                    <td class="text-nowrap">
                        <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.restaurants.edit', $r->id) }}">Edit</a>
                        <form method="POST" action="{{ route('admin.restaurants.toggle', $r->id) }}" class="d-inline"
                              onsubmit="return confirm('{{ $r->is_active ? 'Deactivate this restaurant? It will be hidden from search and recommendations.' : 'Reactivate this restaurant?' }}');">
                            @csrf
                            <button type="submit" class="btn btn-sm {{ $r->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                {{ $r->is_active ? 'Deactivate' : 'Reactivate' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No restaurants match.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<nav class="mt-3" aria-label="Restaurant pages">
    {{ $restaurants->links('pagination::bootstrap-5') }}
</nav>
@endsection