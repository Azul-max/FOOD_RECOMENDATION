<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1f3a68">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="FoodieFind">
    <title>@yield('title', 'Home') | FoodieFind</title>

    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">

    <script>if (!('CSSViewTransitionRule' in window)) { document.documentElement.classList.add('no-vt'); }</script>
    <script>
        (function () {
            try {
                var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (!reduce && !sessionStorage.getItem('ff-splash')) { document.documentElement.classList.add('show-splash'); }
            } catch (e) { /* no splash */ }
        })();
    </script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}" rel="stylesheet">
</head>
<body>
<div id="nav-progress" class="nav-progress" aria-hidden="true"></div>
<div id="splash" class="splash" aria-hidden="true">
    <img src="{{ asset('images/logo.svg') }}" alt="" width="84" height="84">
    <div class="splash__name">FoodieFind</div>
    <div class="splash__tag">Smart food recommendations</div>
    <div class="splash__dots"><span></span><span></span><span></span></div>
</div>
@php
    $isAdmin = auth()->check() && auth()->user()->role === 'admin';

    // The five tabs of the phone navigation bar. Guests get a shorter bar.
    $tabs = auth()->check()
        ? [
            ['home',            'bi-house-door',  'Home',    ['home']],
            ['search',          'bi-search',      'Explore', ['search', 'restaurants.*']],
            ['recommendations', 'bi-stars',       'For You', ['recommendations']],
            ['favourites',      'bi-heart',       'Saved',   ['favourites']],
            ['profile.show',    'bi-person',      'Profile', ['profile.*', 'history', 'preferences.*', 'admin.*']],
        ]
        : [
            ['home',     'bi-house-door',          'Home',     ['home']],
            ['search',   'bi-search',              'Explore',  ['search', 'restaurants.*']],
            ['login',    'bi-box-arrow-in-right',  'Log in',   ['login']],
            ['register', 'bi-person-plus',         'Register', ['register']],
        ];

    // Messages for the pop-up toasts
    $flash = [];
    if (session('status')) {
        $flash[] = ['type' => 'success', 'text' => session('status')];
    }
@endphp

<a class="visually-hidden-focusable" href="#main">Skip to main content</a>

{{-- Phones: a simple top bar --}}
<header class="app-header app-header--mobile d-md-none">
    <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none" href="{{ route('home') }}">
        <img src="{{ asset('images/logo.svg') }}" alt="" width="28" height="28">
        <span>FoodieFind</span>
    </a>
    <div class="d-flex align-items-center">
        @if ($isAdmin)
            <a class="icon-btn" href="{{ route('admin.dashboard') }}" aria-label="Admin area"><i class="bi bi-shield-lock" aria-hidden="true"></i></a>
        @endif
        @auth
            <a class="icon-btn" href="{{ route('profile.show') }}" aria-label="My profile"><i class="bi bi-person-circle" aria-hidden="true"></i></a>
        @endauth
    </div>
</header>

{{-- Tablets and computers: the full navigation bar --}}
<header class="app-header d-none d-md-block">
    <nav class="navbar navbar-expand" aria-label="Main">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}">
                <img src="{{ asset('images/logo.svg') }}" alt="" width="30" height="30">
                <span>FoodieFind</span>
            </a>

            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Home</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('search', 'restaurants.*') ? 'active' : '' }}" href="{{ route('search') }}" @if (request()->routeIs('search', 'restaurants.*')) aria-current="page" @endif>Explore</a></li>
                @auth
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('recommendations') ? 'active' : '' }}" href="{{ route('recommendations') }}" @if (request()->routeIs('recommendations')) aria-current="page" @endif>For You</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('favourites') ? 'active' : '' }}" href="{{ route('favourites') }}" @if (request()->routeIs('favourites')) aria-current="page" @endif>Saved</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('history') ? 'active' : '' }}" href="{{ route('history') }}" @if (request()->routeIs('history')) aria-current="page" @endif>History</a></li>
                @endauth
            </ul>

            <ul class="navbar-nav ms-auto align-items-center">
                @auth
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1" aria-hidden="true"></i>{{ auth()->user()->name }}
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow">
                            <li><a class="dropdown-item" href="{{ route('profile.show') }}">My profile</a></li>
                            <li><a class="dropdown-item" href="{{ route('preferences.edit') }}">Food preferences</a></li>
                            @if ($isAdmin)
                                <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}">Admin area</a></li>
                            @endif
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item">Log out</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                @else
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Log in</a></li>
                    <li class="nav-item ms-2"><a class="btn btn-light btn-sm" href="{{ route('register') }}">Register</a></li>
                @endauth
            </ul>
        </div>
    </nav>
</header>

<main id="main" class="app-main container py-3 py-md-4">
    @yield('content')
</main>

<footer class="container py-3 text-muted small d-none d-md-block">FoodieFind &middot; Final Year Project prototype</footer>

{{-- Phones: the bottom tab bar --}}
<nav class="bottom-nav d-md-none" aria-label="Main">
    @foreach ($tabs as [$route, $icon, $label, $patterns])
        @php $active = request()->routeIs(...$patterns); @endphp
        <a class="bottom-nav__item {{ $active ? 'is-active' : '' }}" href="{{ route($route) }}" @if ($active) aria-current="page" @endif>
            <i class="bi {{ $icon }}" aria-hidden="true"></i>
            <span>{{ $label }}</span>
        </a>
    @endforeach
</nav>

<div id="toast-stack" class="toast-stack" aria-live="polite" data-flash="{{ json_encode($flash) }}"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/app.js') }}?v={{ @filemtime(public_path('js/app.js')) }}"></script>
@stack('scripts')
</body>
</html>