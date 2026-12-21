@extends('layouts.app')

@section('title', 'Food preferences')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">
        <h1 class="h4 mb-1">Food preferences</h1>
        <p class="text-muted">These settings decide which restaurants we recommend. You can change them at any time.</p>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('preferences.update') }}" data-max-cuisines="{{ $maxCuisines }}">
            @csrf
            <div class="card mb-3">
                <div class="card-body p-4">
                    @include('preferences._fields')
                </div>
            </div>
            <button type="submit" class="btn btn-brand">Save preferences</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/onboarding.js') }}?v={{ @filemtime(public_path('js/onboarding.js')) }}"></script>
@endpush