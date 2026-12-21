@if ($engineDown)
    <div class="alert alert-info" role="status">
        Recommendations are taking a short break. You can still
        <a href="{{ route('search') }}">explore restaurants</a>.
    </div>
@endif

@if (count($topPicks))
    <section class="mb-4" aria-labelledby="picks-title">
        <div class="d-flex justify-content-between align-items-baseline mb-2">
            <h2 id="picks-title" class="h5 mb-0">Top picks for you</h2>
            <a href="{{ route('recommendations') }}">See all</a>
        </div>
        <div class="h-scroll">
            @foreach ($topPicks as $r)
                @include('partials.restaurant-mini', ['r' => $r])
            @endforeach
        </div>
    </section>
@endif

@if (count($popular))
    <section class="mb-4" aria-labelledby="popular-title">
        <h2 id="popular-title" class="h5 mb-1">Popular right now</h2>
        <p class="text-muted small mb-2">Well rated by other users. In this prototype many ratings are simulated for development.</p>
        <div class="h-scroll">
            @foreach ($popular as $r)
                @include('partials.restaurant-mini', ['r' => $r])
            @endforeach
        </div>
    </section>
@endif