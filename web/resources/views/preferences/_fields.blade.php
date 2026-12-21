@php
    $emoji = [
        'Malay' => '&#x1F35B;', 'Chinese' => '&#x1F961;', 'Indian' => '&#x1F372;', 'Western' => '&#x1F354;',
        'Japanese' => '&#x1F363;', 'Thai' => '&#x1F35C;', 'Korean' => '&#x1F958;', 'Cafe' => '&#x2615;',
        'Seafood' => '&#x1F990;',
    ];

    // After a validation error show what the user typed; otherwise show what is saved
    $hadInput = session()->hasOldInput();
    $selectedCuisines = $hadInput ? (array) old('cuisines', []) : $prefs['cuisines'];
    $level    = old('halal_level', $prefs['halal_level']);
    $veg      = $hadInput ? (bool) old('vegetarian') : $prefs['vegetarian'];
    $michelin = $hadInput ? (bool) old('prefer_michelin') : $prefs['prefer_michelin'];
    $budget   = (int) old('budget_max', (int) $prefs['budget_max']);
    $state    = old('preferred_state', $prefs['preferred_state']);
    $spice    = old('spice_tolerance', $prefs['spice_tolerance']);

    $halalOptions = [
        'any'             => ['No preference', 'Show me everything.'],
        'muslim_friendly' => ['Muslim-friendly', 'Halal-certified, or listed by Saji.my as halal or Muslim-operated ('.$muslimFriendlyCount.' places). This is not a halal certificate.'],
        'certified'       => ['Certified only', 'Only restaurants whose halal certificate we have checked. '.$certifiedCount.' verified so far, so the list may be short or empty.'],
    ];
@endphp

<section class="wizard-step mb-4" data-step="1" aria-labelledby="step1-title">
    <h2 id="step1-title" tabindex="-1" class="h5">What do you like to eat?</h2>
    <p class="text-muted">Pick up to {{ $maxCuisines }} cuisines. <span id="cuisine-count" aria-live="polite"></span></p>
    <div class="choice-grid">
        @foreach ($cuisines as $cuisine)
            @php $id = 'cuisine-'.\Illuminate\Support\Str::slug($cuisine); @endphp
            <div>
                <input type="checkbox" class="btn-check" name="cuisines[]" id="{{ $id }}" value="{{ $cuisine }}"
                       autocomplete="off" @checked(in_array($cuisine, $selectedCuisines, true))>
                <label class="choice-tile" for="{{ $id }}">
                    <span class="choice-tile__icon" aria-hidden="true">{!! $emoji[$cuisine] ?? '&#x1F37D;&#xFE0F;' !!}</span>
                    <span>{{ $cuisine }}</span>
                </label>
            </div>
        @endforeach
    </div>
</section>

<section class="wizard-step mb-4" data-step="2" aria-labelledby="step2-title">
    <h2 id="step2-title" tabindex="-1" class="h5">Any dietary needs?</h2>

    <fieldset class="mb-3">
        <legend class="fs-6 fw-semibold">Halal</legend>
        @foreach ($halalOptions as $value => $option)
            <div class="mb-2">
                <input type="radio" class="btn-check" name="halal_level" id="halal-{{ $value }}" value="{{ $value }}"
                       autocomplete="off" @checked($level === $value)>
                <label class="choice-card" for="halal-{{ $value }}">
                    <span class="choice-card__title">{{ $option[0] }}</span>
                    <span class="choice-card__text">{{ $option[1] }}</span>
                </label>
            </div>
        @endforeach
    </fieldset>

    <div class="form-check form-switch mb-2">
        <input class="form-check-input" type="checkbox" role="switch" id="vegetarian" name="vegetarian" value="1"
               aria-describedby="vegHelp" @checked($veg)>
        <label class="form-check-label fw-semibold" for="vegetarian">Vegetarian only</label>
        <div id="vegHelp" class="form-text">
            Uses Saji.my's vegetarian label ({{ $vegetarianCount }} restaurants), so the list is small.
            Vegan and gluten-free are not offered because our data has nothing behind them.
        </div>
    </div>
    <div id="diet-warning" class="alert alert-warning py-2" role="alert" hidden>
        Vegetarian restaurants are not labelled halal in our data, so choosing both will show very few or no results. Pick one.
    </div>
</section>

<section class="wizard-step mb-4" data-step="3" aria-labelledby="step3-title">
    <h2 id="step3-title" tabindex="-1" class="h5">Budget and place</h2>

    <fieldset class="mb-4">
        <legend class="fs-6 fw-semibold">Most you want to spend per person</legend>
        <div class="d-flex flex-wrap gap-2">
            @foreach ($budgets as $amount)
                <div>
                    <input type="radio" class="btn-check" name="budget_max" id="budget-{{ $amount }}" value="{{ $amount }}"
                           autocomplete="off" @checked($budget === $amount)>
                    <label class="choice-chip" for="budget-{{ $amount }}">Up to RM{{ $amount }}</label>
                </div>
            @endforeach
        </div>
    </fieldset>

    <label for="preferred_state" class="form-label fw-semibold">Where will you be eating?</label>
    <select id="preferred_state" name="preferred_state" class="form-select">
        <option value="">Anywhere in Malaysia</option>
        @foreach ($states as $stateName)
            <option value="{{ $stateName }}" @selected($state === $stateName)>{{ $stateName }}</option>
        @endforeach
    </select>
</section>

<section class="wizard-step mb-2" data-step="4" aria-labelledby="step4-title">
    <h2 id="step4-title" tabindex="-1" class="h5">A couple of extras</h2>

    <div class="form-check form-switch mb-3">
        <input class="form-check-input" type="checkbox" role="switch" id="prefer_michelin" name="prefer_michelin" value="1"
               aria-describedby="michelinHelp" @checked($michelin)>
        <label class="form-check-label fw-semibold" for="prefer_michelin">Include MICHELIN-recognised places</label>
        <div id="michelinHelp" class="form-text">They get a small boost in your list. Many are not budget-friendly.</div>
    </div>

    <label for="spice_tolerance" class="form-label fw-semibold">Spice tolerance</label>
    <select id="spice_tolerance" name="spice_tolerance" class="form-select" aria-describedby="spiceHelp">
        @foreach ($spiceLevels as $spiceLevel)
            <option value="{{ $spiceLevel }}" @selected($spice === $spiceLevel)>{{ ucfirst($spiceLevel) }}</option>
        @endforeach
    </select>
    <div id="spiceHelp" class="form-text">Saved for the future. The restaurant data has no spice levels yet, so this does not change your list.</div>
</section>