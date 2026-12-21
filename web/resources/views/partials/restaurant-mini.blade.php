{{-- A compact, tappable restaurant card. $r is an array from the engine or from the database. --}}
@php
    $rid   = $r['id'] ?? $r['restaurant_id'];
    $kind  = $r['cuisine'] ?? $r['cuisine_type'];
    $halal = $r['halal_status'] ?? 'unknown';
@endphp
<a class="mini-card" data-rise href="{{ route('restaurants.show', $rid) }}">
    <span class="mini-card__title">{{ $r['name'] }}</span>
    <span class="mini-card__place">{{ $r['city'] }}, {{ $r['state'] }}</span>
    <span class="mini-card__badges">
        <span class="badge text-bg-secondary">{{ $kind }}</span>
        <span class="badge text-bg-light border">About RM{{ number_format($r['avg_price'], 0) }}</span>
        @if ($halal === 'halal_certified')
            <span class="badge badge-halal">Halal-certified</span>
        @endif
    </span>
    @if (! empty($r['reason']))
        <span class="mini-card__reason">{{ \Illuminate\Support\Str::limit($r['reason'], 90) }}</span>
    @endif
</a>