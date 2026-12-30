@extends('layouts.app')

@section('title', 'My profile')

@section('content')
<h1 class="h3 mb-4">My profile</h1>

<div class="row g-4">
    <div class="col-lg-7">

        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                <h2 class="h5">Account details</h2>

                <section class="theme-preference mb-4" aria-labelledby="theme-preference-heading">
                    <label id="theme-preference-heading" for="theme-preference" class="form-label fw-semibold">Appearance</label>
                    <p class="form-text mt-0 mb-2">Choose how FoodieFind looks on this device.</p>
                    <select id="theme-preference" class="form-select" data-theme-select>
                        <option value="light">Light</option>
                        <option value="dark">Dark</option>
                        <option value="system">System</option>
                    </select>
                </section>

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
<div class="row g-4 mt-1" id="privacy">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body p-4">
                <h2 class="h5">Privacy and data</h2>
                <p class="text-muted small">
                    FoodieFind keeps your preferences, ratings, favourites, what you viewed and searched, and the
                    recommendations it showed you, so it can personalise your list. You are in control of all of it.
                </p>

                <div class="d-flex flex-wrap gap-2 mb-2">
                    <a class="btn btn-outline-primary" href="{{ route('profile.export') }}" download="foodiefind-my-data.json">
                        <i class="bi bi-download me-1" aria-hidden="true"></i>Download my data
                    </a>
                    <form method="POST" action="{{ route('search-history.clear') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary">Clear search history</button>
                    </form>
                    <form method="POST" action="{{ route('recently-viewed.clear') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary">Clear recently viewed</button>
                    </form>
                    <form method="POST" action="{{ route('history.clear') }}"
                          onsubmit="return confirm('Clear your recommendation history? This also forgets your Helpful and Not for me votes.');">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary">Clear recommendation history</button>
                    </form>
                </div>
                <p class="text-muted small mb-4">Clearing the recommendation history also forgets your Helpful and Not for me votes.</p>

                <h3 class="h6">Sign out of other devices</h3>
                @if ($errors->getBag('sessions')->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->getBag('sessions')->first() }}</div>
                @endif
                <form method="POST" action="{{ route('profile.sessions.logout-others') }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-sm-8">
                        <label for="sessions_password" class="form-label">Your password</label>
                        <input type="password" id="sessions_password" name="current_password" autocomplete="current-password" required class="form-control">
                    </div>
                    <div class="col-sm-4">
                        <button type="submit" class="btn btn-outline-dark w-100">Sign out others</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border border-danger">
            <div class="card-body p-4">
                <h2 class="h5 text-danger">Delete my account</h2>
                <p class="small">This permanently deletes your account, preferences, ratings, favourites, history and feedback. It cannot be undone.</p>
                @if ($errors->getBag('delete')->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->getBag('delete')->first() }}</div>
                @endif
                <form method="POST" action="{{ route('profile.destroy') }}"
                      onsubmit="return confirm('Delete your account permanently? This cannot be undone.');">
                    @csrf
                    <div class="mb-3">
                        <label for="delete_password" class="form-label">Your password</label>
                        <input type="password" id="delete_password" name="current_password" autocomplete="current-password" required class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="delete_confirm" class="form-label">Type DELETE to confirm</label>
                        <input type="text" id="delete_confirm" name="confirm" autocomplete="off" required class="form-control">
                    </div>
                    <button type="submit" class="btn btn-danger w-100">Delete my account</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
