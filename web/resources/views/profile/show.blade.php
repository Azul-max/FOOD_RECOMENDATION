@extends('layouts.app')

@section('title', 'My profile')

@section('content')
<h1 class="h3 mb-4">My profile</h1>

<div class="row g-4">
    <div class="col-lg-7">

        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                <h2 class="h5">Account details</h2>

                @if ($errors->getBag('profile')->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            @foreach ($errors->getBag('profile')->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" value="{{ auth()->user()->email }}" class="form-control"
                               disabled aria-describedby="emailHelp">
                        <div id="emailHelp" class="form-text">Your email is your login, so it cannot be changed here.</div>
                    </div>
                    <div class="mb-3">
                        <label for="name" class="form-label">Full name</label>
                        <input type="text" id="name" name="name" value="{{ old('name', auth()->user()->name) }}"
                               autocomplete="name" required class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" id="username" name="username" value="{{ old('username', auth()->user()->username) }}"
                               autocomplete="username" required class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="nationality" class="form-label">Nationality <span class="text-muted">(optional)</span></label>
                        <input type="text" id="nationality" name="nationality"
                               value="{{ old('nationality', auth()->user()->nationality) }}" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-brand">Save changes</button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h2 class="h5">Change password</h2>

                @if ($errors->getBag('password')->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            @foreach ($errors->getBag('password')->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('profile.password') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current password</label>
                        <input type="password" id="current_password" name="current_password"
                               autocomplete="current-password" required class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">New password</label>
                        <input type="password" id="password" name="password" autocomplete="new-password" required
                               aria-describedby="newPasswordHelp" class="form-control">
                        <div id="newPasswordHelp" class="form-text">At least 8 characters, with letters and numbers.</div>
                    </div>
                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">Confirm new password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                               autocomplete="new-password" required class="form-control">
                    </div>
                    <button type="submit" class="btn btn-brand">Change password</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h2 class="h5">Your activity</h2>
                <ul class="list-unstyled mb-3">
                    <li>Restaurants rated: <strong>{{ $stats['ratings'] }}</strong></li>
                    <li>Favourites: <strong>{{ $stats['favourites'] }}</strong></li>
                    <li>Recommendation lists seen: <strong>{{ $stats['sessions'] }}</strong></li>
                </ul>
                <p class="text-muted small mb-3">
                    Member since {{ auth()->user()->created_at ? \Carbon\Carbon::parse(auth()->user()->created_at)->format('d M Y') : 'unknown' }}.
                    @if (auth()->user()->last_login)
                        Last login: {{ \Carbon\Carbon::parse(auth()->user()->last_login)->format('d M Y, H:i') }}.
                    @endif
                </p>
                <div class="d-grid gap-2">
                    <a class="btn btn-outline-primary" href="{{ route('preferences.edit') }}">Food preferences</a>
                    <a class="btn btn-outline-primary" href="{{ route('favourites') }}">My favourites</a>
                    <a class="btn btn-outline-primary" href="{{ route('history') }}">Recommendation history</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection