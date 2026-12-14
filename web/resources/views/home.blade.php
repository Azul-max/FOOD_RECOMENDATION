@extends('layouts.app')

@section('title', 'Home')

@section('content')
<div class="p-4 p-md-5 mb-4 rounded-3 text-white bg-brand">
    <h1 class="display-6 fw-bold">Discover your next favourite meal</h1>
    <p class="lead mb-4">
        Personalised restaurant recommendations for tourists in Malaysia, based on your cuisine,
        budget and dietary needs.
    </p>

    <form method="GET" action="{{ route('search') }}" class="row g-2 mb-4" role="search">
        <div class="col-sm">
            <label for="home-q" class="visually-hidden">Search restaurants</label>
            <input type="search" id="home-q" name="q" maxlength="100" class="form-control form-control-lg"
                   placeholder="Search by restaurant or city">
        </div>
        <div class="col-sm-auto">
            <button class="btn btn-light btn-lg" type="submit">Search</button>
        </div>
    </form>

    @guest
        <a href="{{ route('register') }}" class="btn btn-light btn-lg me-2">Get started</a>
        <a href="{{ route('login') }}" class="btn btn-outline-light btn-lg">Log in</a>
    @else
        <a href="{{ route('recommendations') }}" class="btn btn-light btn-lg me-2">See my recommendations</a>
        <a href="{{ route('preferences.edit') }}" class="btn btn-outline-light btn-lg">Update preferences</a>
    @endguest
</div>
@endsection