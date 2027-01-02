@php
    $restaurantImageUrl = is_array($r) ? ($r['image_url'] ?? null) : ($r->image_url ?? null);
    $restaurantImageType = is_array($r) ? ($r['image_type'] ?? null) : ($r->image_type ?? null);
    $restaurantImageAttribution = is_array($r) ? ($r['image_attribution'] ?? null) : ($r->image_attribution ?? null);
    $restaurantImageSource = is_array($r) ? ($r['image_source_url'] ?? null) : ($r->image_source_url ?? null);
    $restaurantImageCreator = is_array($r) ? ($r['image_creator'] ?? null) : ($r->image_creator ?? null);
    $restaurantImageLicense = is_array($r) ? ($r['image_license'] ?? null) : ($r->image_license ?? null);
    $restaurantName = is_array($r) ? ($r['name'] ?? 'Restaurant') : ($r->name ?? 'Restaurant');
@endphp

<figure class="restaurant-image {{ ($compact ?? false) ? 'restaurant-image--compact' : '' }}">
    @if (! empty($imageHref))
        <a class="restaurant-image__click" href="{{ $imageHref }}" aria-label="View {{ $restaurantName }} details">
    @endif
        @if ($restaurantImageUrl)
            <img src="{{ $restaurantImageUrl }}" alt="{{ $restaurantImageType === 'generic' ? 'Generic cuisine photo for ' : 'Photo of ' }}{{ $restaurantName }}"
                 loading="lazy" decoding="async" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
        @endif
        <div class="restaurant-image__placeholder" @if ($restaurantImageUrl) hidden @endif aria-hidden="true">
            <i class="bi bi-image"></i>
        </div>
        @if ($restaurantImageType === 'generic')
            <span class="restaurant-image__label">Generic cuisine photo</span>
        @elseif ($restaurantImageType === 'restaurant')
            <span class="restaurant-image__label">Restaurant photo</span>
        @endif
    @if (! empty($imageHref))
        </a>
    @endif
    @if ($restaurantImageAttribution || $restaurantImageCreator)
        <figcaption class="restaurant-image__credit">
            @if ($restaurantImageSource)
                <a href="{{ $restaurantImageSource }}" target="_blank" rel="noopener noreferrer">
                    {{ $restaurantImageAttribution ?: 'Photo by '.$restaurantImageCreator }}
                </a>
            @else
                {{ $restaurantImageAttribution ?: 'Photo by '.$restaurantImageCreator }}
            @endif
            @if ($restaurantImageLicense)
                <span> · {{ $restaurantImageLicense }}</span>
            @endif
        </figcaption>
    @endif
</figure>
