@extends('layouts.app')

@section('title', 'Page not found')

@section('content')
<div class="empty-state">
    <div class="empty-state__icon"><i class="bi bi-compass" aria-hidden="true"></i></div>
    <h1 class="h4">We cannot find that page.</h1>
    <p class="text-muted">The link may be old, or the restaurant may have been removed.</p>
    <div class="d-flex flex-wrap gap-2 justify-content-center">
        <a class="btn btn-brand" href="{{ route('home') }}">Go home</a>
        <a class="btn btn-outline-secondary" href="{{ route('search') }}">Search restaurants</a>
    </div>
</div>
@endsection