<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class RestaurantImageService
{
    public function __construct(private RestaurantImageFinder $finder) {}

    public function retrieve(int $restaurantId): string
    {
        $restaurant = DB::table('restaurants')
            ->join('locations', 'locations.id', '=', 'restaurants.location_id')
            ->where('restaurants.id', $restaurantId)
            ->first([
                'restaurants.id', 'restaurants.name', 'restaurants.cuisine_type',
                'restaurants.image_url', 'restaurants.image_status', 'locations.city', 'locations.state',
            ]);

        if (! $restaurant) {
            return 'missing';
        }

        if (is_string($restaurant->image_url) && trim($restaurant->image_url) !== '') {
            return 'existing';
        }

        DB::table('restaurants')->where('id', $restaurantId)->update(['image_status' => 'processing']);

        try {
            $image = $this->finder->find($restaurant);
        } catch (Throwable $exception) {
            report($exception);
            Log::warning('Restaurant image retrieval failed.', [
                'restaurant_id' => $restaurantId,
                'exception' => $exception->getMessage(),
            ]);

            DB::table('restaurants')->where('id', $restaurantId)->where(function ($query): void {
                $query->whereNull('image_url')->orWhere('image_url', '');
            })->update([
                'image_status' => 'failed',
                'image_retrieved_at' => now(),
                'updated_at' => now(),
            ]);

            return 'failed';
        }

        if ($image === null) {
            DB::table('restaurants')->where('id', $restaurantId)->where(function ($query): void {
                $query->whereNull('image_url')->orWhere('image_url', '');
            })->update([
                'image_status' => 'unavailable',
                'image_retrieved_at' => now(),
                'updated_at' => now(),
            ]);

            return 'unavailable';
        }

        $duplicate = DB::table('restaurants')
            ->where('image_source_identifier', $image['identifier'])
            ->where('id', '<>', $restaurantId)
            ->exists();

        if ($duplicate) {
            DB::table('restaurants')->where('id', $restaurantId)->where(function ($query): void {
                $query->whereNull('image_url')->orWhere('image_url', '');
            })->update([
                'image_status' => 'unavailable',
                'image_retrieved_at' => now(),
                'updated_at' => now(),
            ]);

            return 'duplicate_skipped';
        }

        $updated = DB::table('restaurants')->where('id', $restaurantId)
            ->where(function ($query): void {
                $query->whereNull('image_url')->orWhere('image_url', '');
            })
            ->update([
                'image_url' => $image['url'],
                'image_source' => $image['source'],
                'image_creator' => $image['creator'],
                'image_license' => $image['license'],
                'image_attribution' => $image['attribution'],
                'image_source_url' => $image['source_url'],
                'image_type' => $image['type'],
                'image_source_identifier' => $image['identifier'],
                'image_status' => $image['type'] === 'generic' ? 'generic' : 'actual',
                'image_retrieved_at' => now(),
                'updated_at' => now(),
            ]);

        return $updated > 0 ? ($image['type'] === 'generic' ? 'generic' : 'actual') : 'existing';
    }
}
