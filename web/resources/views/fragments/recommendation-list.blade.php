@php $personalised = count($prefs['cuisines']) > 0 || $prefs['preferred_state']; @endphp

@if ($engineDown)
    <div class="alert alert-warning" role="alert">
        The recommendation service is not running right now. Start it in a separate terminal with
        <code>python engine\api.py</code>, then reload this page.
    </div>
@elseif (count($results) === 0)
    <div class="empty-state">
        <div class="empty-state__icon"><i class="bi bi-emoji-neutral" aria-hidden="true"></i></div>
        <h2 class="h5">Nothing to suggest yet</h2>
        <p class="text-muted">{{ $note ?: 'No restaurants match your current settings. Try changing your preferences or the price limit.' }}</p>
        <a class="btn btn-brand" href="{{ route('preferences.edit') }}">Change preferences</a>
    </div>
@else
    <div class="row g-3">
        @foreach ($results as $r)
            <div class="col-md-6" data-rise>
                <div class="card h-100 shadow-sm">
                    @include('partials.restaurant-image', ['r' => $r])
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <h2 class="h5 mb-1">
                                {{ $r['rank'] }}.
                                <a class="text-decoration-none" href="{{ route('restaurants.show', ['id' => $r['restaurant_id'], 'rec' => $r['recommendation_id']]) }}">{{ $r['name'] }}</a>
                            </h2>
                            @if ($personalised)
                                <span class="badge text-bg-primary" title="How well this matches your preferences">
                                    {{ min(100, (int) round($r['score'] * 100)) }}% match
                                </span>
                            @else
                                <span class="badge text-bg-secondary" title="Suggested because it is well rated">Popular</span>
                            @endif
                        </div>
                        <p class="text-muted mb-2">{{ $r['city'] }}, {{ $r['state'] }}</p>

                        <div class="mb-2">
                            <span class="badge text-bg-secondary">{{ $r['cuisine'] }}</span>
                           <span class="badge text-bg-light border">@if ($r['avg_price']) {{ ucfirst($r['price_range']) }} &middot; about RM{{ number_format($r['avg_price'], 0) }} @else Price not available @endif</span>
@if ($r['halal_status'] === 'halal_certified')
                                <span class="badge badge-halal">Halal-certified</span>
                            @elseif ($r['halal_status'] === 'not_halal')
                                <span class="badge text-bg-light border">Not halal</span>
                            @else
                                <span class="badge text-bg-light border text-muted">Halal status not verified</span>
                            @endif
                        </div>

                        <p class="mb-3"><strong>Why:</strong> {{ $r['reason'] }}</p>

                        <div class="d-flex flex-wrap gap-2 mt-auto">
                            <a class="btn btn-outline-primary btn-sm"
                               href="{{ route('restaurants.show', ['id' => $r['restaurant_id'], 'rec' => $r['recommendation_id']]) }}">View details</a>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-offline-save
                                    data-offline-id="{{ $r['restaurant_id'] }}" data-offline-name="{{ $r['name'] }}"
                                    data-offline-cuisine="{{ $r['cuisine'] }}" data-offline-city="{{ $r['city'] }}"
                                    data-offline-state="{{ $r['state'] }}" data-offline-price-range="{{ $r['price_range'] }}"
                                    data-offline-avg-price="{{ $r['avg_price'] }}" data-offline-halal="{{ $r['halal_status'] }}"
                                    data-offline-reason="{{ $r['reason'] }}"
                                    data-offline-url="{{ route('restaurants.show', $r['restaurant_id']) }}" aria-pressed="false">
                                <i class="bi bi-download me-1" aria-hidden="true"></i>Save offline
                            </button>

                            <form method="POST" action="{{ route('feedback.store', $r['recommendation_id']) }}">
                                @csrf
                                <input type="hidden" name="feedback_type" value="like">
                                <button type="submit" class="btn btn-outline-success btn-sm">Helpful</button>
                            </form>

                            <form method="POST" action="{{ route('feedback.store', $r['recommendation_id']) }}">
                                @csrf
                                <input type="hidden" name="feedback_type" value="dislike">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Not for me</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <p class="text-muted small mt-3">
        Restaurant details come from Saji.my. In this prototype, other users' ratings are simulated for development.
        The match percentage compares restaurants for you; it is not a probability.
    </p>
@endif
