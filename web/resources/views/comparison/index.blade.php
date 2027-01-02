@extends('layouts.app')

@section('title', 'Compare restaurants')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <p class="page-kicker">Make the call with confidence</p>
        <h1 class="h3 mb-1">Compare restaurants</h1>
        <p class="text-muted mb-0">See the details that matter before you decide where to eat.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="{{ route('search') }}">Back to Explore</a>
        <button class="btn btn-outline-primary" type="button" data-share-comparison>
            <i class="bi bi-share me-1" aria-hidden="true"></i>Share comparison
        </button>
    </div>
</div>

@if ($hasPreferenceFit)
    <div class="alert alert-success comparison-note" role="status">
        <i class="bi bi-stars me-1" aria-hidden="true"></i>
        <strong>Preference fit</strong> uses your saved cuisine, budget, location, and dietary choices. It is a helpful match score, not a probability.
    </div>
@endif

<div class="comparison-table-wrap">
    <table class="table comparison-table align-middle mb-0">
        <thead>
            <tr>
                <th scope="col" class="comparison-label">At a glance</th>
                @foreach ($restaurants as $restaurant)
                    <th scope="col" class="comparison-place">
                        <div class="comparison-place__name">{{ $restaurant->name }}</div>
                        <div class="small text-muted fw-normal">{{ $restaurant->city }}</div>
                        @if ($restaurant->id === $bestMatchId)
                            <span class="badge text-bg-success mt-2"><i class="bi bi-stars me-1" aria-hidden="true"></i>Best fit</span>
                        @endif
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @if ($hasPreferenceFit)
                <tr>
                    <th scope="row" class="comparison-label">Preference fit</th>
                    @foreach ($restaurants as $restaurant)
                        <td>
                            @if ($restaurant->fit_score !== null)
                                <strong class="comparison-score">{{ $restaurant->fit_score }}%</strong>
                                @if ($restaurant->fit_reasons)
                                    <ul class="small text-muted comparison-reasons mb-0">
                                        @foreach ($restaurant->fit_reasons as $reason)
                                            <li>{{ $reason }}</li>
                                        @endforeach
                                    </ul>
                                @else
                                    <div class="small text-muted">Does not match the selected preferences</div>
                                @endif
                            @else
                                <span class="text-muted">Not enough saved preferences</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endif
            <tr>
                <th scope="row" class="comparison-label">Location</th>
                @foreach ($restaurants as $restaurant)
                    <td>{{ $restaurant->city }}{{ $restaurant->state ? ', '.$restaurant->state : '' }}</td>
                @endforeach
            </tr>
            <tr>
                <th scope="row" class="comparison-label">Cuisine</th>
                @foreach ($restaurants as $restaurant)
                    <td>{{ $restaurant->cuisine_type }}</td>
                @endforeach
            </tr>
            <tr>
                <th scope="row" class="comparison-label">Average spend</th>
                @foreach ($restaurants as $restaurant)
                    <td>
                        @if ($restaurant->avg_price !== null)
                            <strong>RM{{ number_format($restaurant->avg_price, 0) }}</strong> per person
                            <div class="small text-muted">{{ ucfirst($restaurant->price_range) }} range</div>
                        @else
                            <span class="text-muted">Price not listed</span>
                        @endif
                    </td>
                @endforeach
            </tr>
            <tr>
                <th scope="row" class="comparison-label">Community rating</th>
                @foreach ($restaurants as $restaurant)
                    <td>
                        @if ($restaurant->total_ratings > 0)
                            <strong><span class="text-warning" aria-hidden="true">&#9733;</span> {{ number_format($restaurant->average_rating, 1) }} / 5</strong>
                            <div class="small text-muted">{{ $restaurant->total_ratings }} {{ $restaurant->total_ratings === 1 ? 'rating' : 'ratings' }}</div>
                        @else
                            <span class="text-muted">No ratings yet</span>
                        @endif
                    </td>
                @endforeach
            </tr>
            <tr>
                <th scope="row" class="comparison-label">Halal information</th>
                @foreach ($restaurants as $restaurant)
                    <td>
                        @if ($restaurant->halal_status === 'halal_certified')
                            <span class="badge badge-halal">Verified halal-certified</span>
                            @if ($restaurant->halal_source)
                                <div class="small text-muted mt-1">Source: {{ $restaurant->halal_source }}</div>
                            @endif
                        @elseif ($restaurant->halal_status === 'not_halal')
                            <span class="badge text-bg-light border">Not halal</span>
                        @elseif ($restaurant->saji_halal_label === 'halal')
                            <span>Listed as halal by Saji.my</span>
                            <div class="small text-muted">Not independently verified as certified</div>
                        @elseif ($restaurant->saji_halal_label === 'pengusaha-muslim')
                            <span>Muslim-operated (Saji.my)</span>
                            <div class="small text-muted">This is not a halal certificate</div>
                        @else
                            <span class="text-muted">Not verified</span>
                        @endif
                    </td>
                @endforeach
            </tr>
            <tr>
                <th scope="row" class="comparison-label">Recognition</th>
                @foreach ($restaurants as $restaurant)
                    <td>{{ $restaurant->michelin ?: 'No MICHELIN recognition listed' }}</td>
                @endforeach
            </tr>
            <tr>
                <th scope="row" class="comparison-label">Opening hours</th>
                @foreach ($restaurants as $restaurant)
                    <td>
                        @if ($restaurant->is_24h)
                            Open 24 hours
                        @elseif ($restaurant->operating_hours)
                            {{ $restaurant->operating_hours }}
                        @else
                            <span class="text-muted">Hours not listed</span>
                        @endif
                    </td>
                @endforeach
            </tr>
            <tr>
                <th scope="row" class="comparison-label">Menu examples</th>
                @foreach ($restaurants as $restaurant)
                    @php $dishes = $menuItems->get($restaurant->id, collect())->take(3); @endphp
                    <td>
                        @forelse ($dishes as $dish)
                            <div class="comparison-dish"><span>{{ $dish->food_name }}</span><span class="text-muted">RM{{ number_format($dish->food_price, 2) }}</span></div>
                        @empty
                            <span class="text-muted">Menu details not available</span>
                        @endforelse
                    </td>
                @endforeach
            </tr>
            <tr>
                <th scope="row" class="comparison-label">Quick actions</th>
                @foreach ($restaurants as $restaurant)
                    <td>
                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-outline-primary btn-sm" href="{{ route('restaurants.show', $restaurant->id) }}">View details</a>
                            @auth
                                <form method="POST" action="{{ route('favourite.toggle', $restaurant->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-warning btn-sm">
                                        @if (in_array((int) $restaurant->id, $savedRestaurantIds, true))
                                            <i class="bi bi-heart-fill me-1" aria-hidden="true"></i>Saved
                                        @else
                                            <i class="bi bi-heart me-1" aria-hidden="true"></i>Save
                                        @endif
                                    </button>
                                </form>
                            @endauth
                        </div>
                    </td>
                @endforeach
            </tr>
        </tbody>
    </table>
</div>

<p class="small text-muted mt-3 mb-0">Restaurant details and halal information come from the sources shown on each listing. Some ratings are simulated in this prototype. Confirm opening hours before you travel.</p>
@endsection

@push('scripts')
<script>
    document.querySelector('[data-share-comparison]')?.addEventListener('click', async function () {
        const shareData = { title: document.title, url: window.location.href };

        if (navigator.share) {
            try {
                await navigator.share(shareData);
            } catch (error) {
                if (error.name !== 'AbortError') {
                    window.FoodieFind?.toast('Could not open the share menu.', 'danger');
                }
            }

            return;
        }

        try {
            await navigator.clipboard.writeText(window.location.href);
            window.FoodieFind?.toast('Comparison link copied.', 'success');
        } catch (error) {
            window.prompt('Copy this comparison link:', window.location.href);
        }
    });
</script>
@endpush
