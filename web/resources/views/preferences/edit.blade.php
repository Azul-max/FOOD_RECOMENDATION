@extends('layouts.app')

@section('title', 'Preferences')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4">Your food preferences</h1>
                <p class="text-muted">These settings decide which restaurants we recommend. You can change them at any time.</p>

                @if ($options === null)
                    <div class="alert alert-warning" role="alert">
                        The recommendation service is not running, so this form is unavailable.
                        Start it in a separate terminal with <code>python engine\api.py</code>.
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('preferences.update') }}">
                    @csrf
                    <fieldset @disabled($options === null)>

                        <div class="mb-4">
                            <legend class="fs-6 fw-semibold">Favourite cuisines</legend>
                            @if ($options !== null)
                                @php $selected = old('cuisines', $prefs['cuisines']); @endphp
                                <div class="row row-cols-2 row-cols-md-3 g-2">
                                    @foreach ($options['cuisines'] as $cuisine)
                                        @continue($cuisine === 'Other')
                                        <div class="col">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="cuisines[]"
                                                       id="cuisine-{{ Str::slug($cuisine) }}" value="{{ $cuisine }}"
                                                       @checked(in_array($cuisine, $selected, true))>
                                                <label class="form-check-label" for="cuisine-{{ Str::slug($cuisine) }}">{{ $cuisine }}</label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="mb-4">
                            <legend class="fs-6 fw-semibold">Dietary needs</legend>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="requires_halal" name="requires_halal" value="1"
                                       aria-describedby="halalHelp" @checked(old('requires_halal', $prefs['requires_halal']))>
                                <label class="form-check-label" for="requires_halal">Halal-certified restaurants only</label>
                            </div>
                            <div id="halalHelp" class="form-text">
                                We only call a restaurant halal-certified after its certificate has been checked.
                                Right now {{ $certifiedCount }} restaurants are verified, so a halal-only list may be short or empty.
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="budget_max" class="form-label fw-semibold">Budget</label>
                            <select id="budget_max" name="budget_max" class="form-select">
                                @foreach ($budgets as $budget)
                                    <option value="{{ $budget }}" @selected((int) old('budget_max', (int) $prefs['budget_max']) === $budget)>
                                        Up to RM{{ $budget }} per person
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-4">
                            <label for="preferred_state" class="form-label fw-semibold">Where are you eating?</label>
                            <select id="preferred_state" name="preferred_state" class="form-select">
                                <option value="">Anywhere in Malaysia</option>
                                @if ($options !== null)
                                    @foreach ($options['states'] as $state)
                                        <option value="{{ $state }}" @selected(old('preferred_state', $prefs['preferred_state']) === $state)>{{ $state }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="mb-4">
                            <label for="spice_tolerance" class="form-label fw-semibold">Spice tolerance</label>
                            <select id="spice_tolerance" name="spice_tolerance" class="form-select" aria-describedby="spiceHelp">
                                @foreach ($spiceLevels as $level)
                                    <option value="{{ $level }}" @selected(old('spice_tolerance', $prefs['spice_tolerance']) === $level)>{{ ucfirst($level) }}</option>
                                @endforeach
                            </select>
                            <div id="spiceHelp" class="form-text">Saved for the future. The restaurant data has no spice levels yet, so this does not change your recommendations.</div>
                        </div>

                        <button type="submit" class="btn btn-brand">Save and see my recommendations</button>
                    </fieldset>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection