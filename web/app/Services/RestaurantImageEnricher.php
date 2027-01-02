<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RestaurantImageEnricher
{
    /** @param array<int, int|string> $restaurantIds */
    public function forIds(array $restaurantIds): Collection
    {
        if ($restaurantIds === []) {
            return collect();
        }

        return DB::table('restaurants')
            ->whereIn('id', array_unique(array_map('intval', $restaurantIds)))
            ->get([
                'id', 'image_url', 'image_source', 'image_creator', 'image_license',
                'image_attribution', 'image_source_url', 'image_type', 'image_status',
            ])
            ->keyBy('id');
    }

    /** @param array<int, array<string, mixed>> $restaurants
     * @return array<int, array<string, mixed>>
     */
    public function attach(array $restaurants, string $idKey = 'restaurant_id'): array
    {
        $images = $this->forIds(array_column($restaurants, $idKey));

        return array_map(function (array $restaurant) use ($images, $idKey): array {
            $image = $images->get((int) ($restaurant[$idKey] ?? $restaurant['id'] ?? 0));

            foreach (['image_url', 'image_source', 'image_creator', 'image_license', 'image_attribution', 'image_source_url', 'image_type', 'image_status'] as $field) {
                $restaurant[$field] = $image?->{$field};
            }

            return $restaurant;
        }, $restaurants);
    }
}
