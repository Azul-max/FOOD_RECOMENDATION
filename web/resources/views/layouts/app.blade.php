<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Home') | FoodieFind</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --brand-navy: #1f3a68; --brand-green: #1e7e34; }
        .bg-brand { background-color: var(--brand-navy); }
        .btn-brand { background-color: var(--brand-navy); border-color: var(--brand-navy); color: #fff; }
        .btn-brand:hover, .btn-brand:focus { background-color: #162b4f; border-color: #162b4f; color: #fff; }
        .badge-halal { background-color: var(--brand-green); color: #fff; }
    </style>
</head>
<body class="bg-light">
    <a class="visually-hidden-focusable" href="#main">Skip to main content</a>

    <nav class="navbar navbar-expand-md navbar-dark bg-brand">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="{{ route('home') }}">FoodieFind</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('search') ? 'active' : '' }}" href="{{ route('search') }}">Search</a>
                    </li>
                    @auth
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('recommendations') ? 'active' : '' }}" href="{{ route('recommendations') }}">For You</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('preferences.*') ? 'active' : '' }}" href="{{ route('preferences.edit') }}">Preferences</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('favourites') ? 'active' : '' }}" href="{{ route('favourites') }}">Favourites</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('history') ? 'active' : '' }}" href="{{ route('history') }}">History</a>
                        </li>
                    @endauth
                    @auth
                        @if (auth()->user()->role === 'admin')
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">Admin</a>
                            </li>
                        @endif
                    @endauth
                </ul>
                <ul class="navbar-nav ms-auto align-items-md-center">
                    @auth
                        <li class="nav-item"><a class="nav-link me-md-2 {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.show') }}">Hi, {{ auth()->user()->name }}</a></li>
                        <li class="nav-item">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-light btn-sm">Log out</button>
                            </form>
                        </li>
                    @else
                        <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Log in</a></li>
                        <li class="nav-item"><a class="btn btn-light btn-sm ms-md-2" href="{{ route('register') }}">Register</a></li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <main id="main" class="container py-4">
        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>

    <footer class="container py-3 text-muted small">FoodieFind &middot; Final Year Project prototype</footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>