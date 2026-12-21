@extends('layouts.app')

@section('title', 'Access denied')

@section('content')
<div class="empty-state">
    <div class="empty-state__icon"><i class="bi bi-shield-lock" aria-hidden="true"></i></div>
    <h1 class="h4">You do not have permission to open this page.</h1>
    <p class="text-muted">If you think this is a mistake, log in with a different account.</p>
    <div class="d-flex flex-wrap gap-2 justify-content-center">
        <a class="btn btn-brand" href="{{ route('home') }}">Go home</a>
        <a class="btn btn-outline-secondary" href="{{ route('search') }}">Search restaurants</a>
    </div>
</div>
@endsection