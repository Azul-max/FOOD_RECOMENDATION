{{-- Grey placeholder cards shown while a row of restaurants loads --}}
<section aria-hidden="true" class="mb-4">
    <div class="skeleton mb-3" style="height: 22px; width: 190px;"></div>
    <div class="h-scroll">
        @for ($i = 0; $i < $count; $i++)
            <div class="mini-card is-skeleton">
                <span class="skeleton" style="height: 18px; width: 75%;"></span>
                <span class="skeleton" style="height: 13px; width: 45%;"></span>
                <span class="skeleton" style="height: 20px; width: 60%;"></span>
                <span class="skeleton mt-auto" style="height: 13px; width: 90%;"></span>
            </div>
        @endfor
    </div>
</section>
<span class="visually-hidden" role="status">Loading recommendations</span>