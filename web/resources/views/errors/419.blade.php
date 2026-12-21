@extends('layouts.app')

@section('title', 'Session expired')

@section('content')
<div class="empty-state">
    <div class="empty-state__icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></div>
    <h1 class="h4">Your session expired.</h1>
    <p class="text-muted">This keeps your account safe. Go back, reload the page and try again.</p>
    <div class="d-flex flex-wrap gap-2 justify-content-center">
        <a class="btn btn-brand" href="{{ route('home') }}">Go home</a>
        <a class="btn btn-outline-secondary" href="{{ route('search') }}">Search restaurants</a>
    </div>
</div>
@endsection