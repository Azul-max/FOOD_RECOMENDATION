@extends('layouts.app')

@section('title', 'Home')

@section('content')
<div class="p-4 p-md-5 mb-4 rounded-3 text-white bg-brand">
    <h1 class="display-6 fw-bold">Discover your next favourite meal</h1>
    <p class="lead mb-4">
        Personalised restaurant recommendations for tourists in Malaysia, based on your cuisine,
        budget and dietary needs.
    </p>
    @guest
        <a href="{{ route('register') }}" class="btn btn-light btn-lg me-2">Get started</a>
        <a href="{{ route('login') }}" class="btn btn-outline-light btn-lg">Log in</a>
    @else
        <a href="{{ route('recommendations') }}" class="btn btn-light btn-lg me-2">See my recommendations</a>
        <a href="{{ route('preferences.edit') }}" class="btn btn-outline-light btn-lg">Update preferences</a>
    @endguest
</div>
@endsection