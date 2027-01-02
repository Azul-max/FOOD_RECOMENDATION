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
        <div class="restaurant-rail" data-carousel>
            <button class="restaurant-rail__arrow restaurant-rail__arrow--previous" type="button" data-carousel-previous aria-label="Scroll top picks left" hidden>
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            <div class="h-scroll" data-carousel-track tabindex="0" aria-label="Top picks for you">
            @foreach ($topPicks as $r)
                @include('partials.restaurant-mini', ['r' => $r, 'showReason' => false, 'compact' => true])
            @endforeach
            </div>
            <button class="restaurant-rail__arrow restaurant-rail__arrow--next" type="button" data-carousel-next aria-label="Scroll top picks right" hidden>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
        </div>
    </section>
@endif

@if (count($popular))
    <section class="mb-4" aria-labelledby="popular-title">
        <h2 id="popular-title" class="h5 mb-2">Popular right now</h2>
        <div class="restaurant-rail" data-carousel>
            <button class="restaurant-rail__arrow restaurant-rail__arrow--previous" type="button" data-carousel-previous aria-label="Scroll popular restaurants left" hidden>
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            <div class="h-scroll" data-carousel-track tabindex="0" aria-label="Popular right now">
            @foreach ($popular as $r)
                @include('partials.restaurant-mini', ['r' => $r, 'showReason' => false, 'compact' => true])
            @endforeach
            </div>
            <button class="restaurant-rail__arrow restaurant-rail__arrow--next" type="button" data-carousel-next aria-label="Scroll popular restaurants right" hidden>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
        </div>
    </section>
@endif
