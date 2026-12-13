@extends('layouts.app')

@section('title', 'Register')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Create your account</h1>

                <form method="POST" action="{{ route('register') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="name" class="form-label">Full name</label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" autocomplete="name" required
                               class="form-control @error('name') is-invalid @enderror">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="nationality" class="form-label">Nationality <span class="text-muted">(optional)</span></label>
                        <input type="text" id="nationality" name="nationality" value="{{ old('nationality') }}"
                               class="form-control @error('nationality') is-invalid @enderror">
                        @error('nationality')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" id="username" name="username" value="{{ old('username') }}" autocomplete="username"
                               required aria-describedby="usernameHelp"
                               class="form-control @error('username') is-invalid @enderror">
                        <div id="usernameHelp" class="form-text">Letters, numbers, dashes and underscores only.</div>
                        @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required
                               class="form-control @error('email') is-invalid @enderror">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" autocomplete="new-password" required
                               aria-describedby="passwordHelp"
                               class="form-control @error('password') is-invalid @enderror">
                        <div id="passwordHelp" class="form-text">At least 8 characters, with letters and numbers.</div>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">Confirm password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                               autocomplete="new-password" required class="form-control">
                    </div>

                    <button type="submit" class="btn btn-brand w-100">Register</button>
                </form>

                <p class="mt-3 mb-0 text-center">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
            </div>
        </div>
    </div>
</div>
@endsection