@extends('layouts.app')

@section('title', 'Manage users')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Manage users</h1>
    <a class="btn btn-outline-secondary" href="{{ route('admin.dashboard') }}">Dashboard</a>
</div>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif

<form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end mb-3">
    <div class="col-sm-6 col-md-5">
        <label for="q" class="form-label small mb-0">Name, username or email</label>
        <input type="search" id="q" name="q" value="{{ $q }}" maxlength="100" class="form-control">
    </div>
    <div class="col-sm-4 col-md-3">
        <label for="filter" class="form-label small mb-0">Show</label>
        <select id="filter" name="filter" class="form-select">
            @foreach ($filters as $value => $label)
                <option value="{{ $value }}" @selected($filter === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-brand" type="submit">Filter</button></div>
</form>

<p role="status" class="text-muted">{{ $users->total() }} accounts</p>

<div class="table-responsive">
    <table class="table table-hover align-middle bg-white shadow-sm">
        <thead>
            <tr>
                <th scope="col">Name</th>
                <th scope="col">Email</th>
                <th scope="col">Role</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-end">Ratings</th>
                <th scope="col">Joined</th>
                <th scope="col">Last login</th>
                <th scope="col"><span class="visually-hidden">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($users as $u)
                @php
                    $locked = $u->locked_until && \Carbon\Carbon::parse($u->locked_until)->isFuture();
                    $isSelf = $u->id === auth()->id();
                    $canAct = ! $isSelf && $u->role !== 'admin' && ! $u->is_simulated;
                @endphp
                <tr>
                    <td>
                        {{ $u->name }}
                        <div class="small text-muted">{{ $u->username }}</div>
                    </td>
                    <td>{{ $u->email }}</td>
                    <td>
                        @if ($u->role === 'admin')
                            <span class="badge text-bg-dark">Administrator</span>
                        @else
                            <span class="badge text-bg-light border">Tourist</span>
                        @endif
                    </td>
                    <td>
                        @if ($u->is_simulated)
                            <span class="badge text-bg-secondary">Simulated</span>
                        @elseif (! $u->is_active)
                            <span class="badge text-bg-danger">Suspended</span>
                        @elseif ($locked)
                            <span class="badge text-bg-warning">Locked</span>
                        @else
                            <span class="badge text-bg-success">Active</span>
                        @endif
                    </td>
                    <td class="text-end">{{ $u->ratings_count }}</td>
                    <td>{{ $u->created_at ? \Carbon\Carbon::parse($u->created_at)->format('d M Y') : '-' }}</td>
                    <td>{{ $u->last_login ? \Carbon\Carbon::parse($u->last_login)->format('d M Y, H:i') : 'Never' }}</td>
                    <td class="text-nowrap">
                        @if ($canAct)
                            <form method="POST" action="{{ route('admin.users.toggle', $u->id) }}" class="d-inline"
                                  onsubmit="return confirm('{{ $u->is_active ? 'Suspend this account? The user will be logged out on their next click.' : 'Reactivate this account?' }}');">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $u->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                    {{ $u->is_active ? 'Suspend' : 'Reactivate' }}
                                </button>
                            </form>
                            @if ($locked)
                                <form method="POST" action="{{ route('admin.users.unlock', $u->id) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Unlock</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.users.destroy', $u->id) }}" class="d-inline"
                                  onsubmit='return confirm(@json("Permanently delete ".$u->name."? Their ratings, favourites, history and feedback will be deleted too. This cannot be undone."));'>
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        @elseif ($isSelf)
                            <span class="text-muted small">This is you</span>
                        @elseif ($u->is_simulated)
                            <span class="text-muted small">Managed by script</span>
                        @else
                            <span class="text-muted small">Administrator</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No accounts match.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<nav class="mt-3" aria-label="User pages">
    {{ $users->links('pagination::bootstrap-5') }}
</nav>
@endsection