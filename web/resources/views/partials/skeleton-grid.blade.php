{{-- Grey placeholder cards shown while the recommendation list loads --}}
<div class="row g-3" aria-hidden="true">
    @for ($i = 0; $i < $count; $i++)
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="skeleton mb-2" style="height: 22px; width: 70%;"></div>
                    <div class="skeleton mb-3" style="height: 14px; width: 40%;"></div>
                    <div class="skeleton mb-2" style="height: 20px; width: 55%;"></div>
                    <div class="skeleton" style="height: 14px; width: 90%;"></div>
                </div>
            </div>
        </div>
    @endfor
</div>
<span class="visually-hidden" role="status">Loading your recommendations</span>