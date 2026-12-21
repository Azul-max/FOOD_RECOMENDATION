@extends('layouts.app')

@section('title', 'Welcome')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">

        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
            <div>
                <h1 class="h4 mb-1">Welcome, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}!</h1>
                <p class="text-muted mb-0">A few quick questions so we can recommend food you will like.</p>
            </div>
            <form method="POST" action="{{ route('onboarding.skip') }}" data-no-loading>
                @csrf
                <button type="submit" class="btn btn-link text-muted text-nowrap">Skip for now</button>
            </form>
        </div>

        <div class="mb-3">
            <div class="small text-muted mb-1"><span id="wizard-step-label" aria-live="polite">Four short steps</span></div>
            <div class="progress" id="wizard-progress" role="progressbar" aria-label="Questionnaire progress"
                 aria-valuemin="0" aria-valuemax="4" aria-valuenow="1">
                <div class="progress-bar" id="wizard-progress-bar" style="width: 25%"></div>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="onboarding-form" method="POST" action="{{ route('onboarding.store') }}"
              data-wizard data-max-cuisines="{{ $maxCuisines }}" @if ($errors->any()) data-show-all @endif>
            @csrf
            <div class="card">
                <div class="card-body p-4">
                    @include('preferences._fields')
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center gap-2 mt-3">
                <button type="button" class="btn btn-outline-secondary" id="wizard-back" hidden>Back</button>
                <span class="flex-grow-1"></span>
                <button type="button" class="btn btn-brand" id="wizard-next" hidden>Next</button>
                <button type="submit" class="btn btn-brand" id="wizard-finish">Finish and see my recommendations</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/onboarding.js') }}?v={{ @filemtime(public_path('js/onboarding.js')) }}"></script>
@endpush