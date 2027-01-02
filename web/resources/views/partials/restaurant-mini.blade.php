{{-- A compact, tappable restaurant card. $r is an array from the engine or from the database. --}}
@php
    $rid   = $r['id'] ?? $r['restaurant_id'];
    $kind  = $r['cuisine'] ?? $r['cuisine_type'];
    $halal = $r['halal_status'] ?? 'unknown';
@endphp
<article class="mini-card {{ ($compact ?? false) ? 'mini-card--compact' : '' }}" data-rise>
    @include('partials.restaurant-image', ['r' => $r, 'compact' => $compact ?? false, 'imageHref' => route('restaurants.show', $rid)])
    <a class="mini-card__link" href="{{ route('restaurants.show', $rid) }}">
        <span class="mini-card__title">{{ $r['name'] }}</span>
        <span class="mini-card__place">{{ $r['city'] }}, {{ $r['state'] }}</span>
        <span class="mini-card__badges">
            <span class="badge text-bg-secondary">{{ $kind }}</span>
            <span class="badge text-bg-light border">About RM{{ number_format($r['avg_price'], 0) }}</span>
            @if ((int) ($r['total_ratings'] ?? 0) > 0)
                <span class="badge text-bg-light border" aria-label="Rated {{ number_format((float) $r['average_rating'], 1) }} out of 5 from {{ $r['total_ratings'] }} ratings">
                    <i class="bi bi-star-fill text-warning" aria-hidden="true"></i>
                    {{ number_format((float) $r['average_rating'], 1) }}
                </span>
            @endif
            @if ($halal === 'halal_certified')
                <span class="badge badge-halal">Halal-certified</span>
            @endif
        </span>
        @if (($showReason ?? true) && ! empty($r['reason']))
            <span class="mini-card__reason">{{ \Illuminate\Support\Str::limit($r['reason'], 90) }}</span>
        @endif
    </a>
</article>
