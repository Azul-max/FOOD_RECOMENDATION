<?php

namespace App\Console\Commands;

use App\Jobs\RetrieveRestaurantImage;
use App\Services\RestaurantImageService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

#[Signature('restaurants:retrieve-images {--limit= : Maximum restaurants to process} {--ids= : Comma-separated restaurant IDs to process} {--batch=50 : Number of records to read at once} {--retry-failed : Retry unavailable and failed records} {--queue : Queue retrieval jobs instead of processing inline} {--delay=1500 : Milliseconds between inline restaurants}')]
#[Description('Retrieve relevant Commons photos for restaurants that do not already have an image')]
class RetrieveRestaurantImages extends Command
{
    public function handle(RestaurantImageService $images): int
    {
        $batchSize = max(1, (int) $this->option('batch'));
        $limit = $this->option('limit') !== null ? max(1, (int) $this->option('limit')) : null;
        $retryFailed = (bool) $this->option('retry-failed');
        $restaurantIds = array_values(array_filter(array_map('intval', explode(',', (string) $this->option('ids')))));

        $query = DB::table('restaurants')
            ->join('locations', 'locations.id', '=', 'restaurants.location_id')
            ->where(function (Builder $query) use ($retryFailed): void {
                $missingImage = function (Builder $query): void {
                    $query->where(function (Builder $query): void {
                        $query->whereNull('restaurants.image_url')->orWhere('restaurants.image_url', '');
                    });
                };

                $query->where(function (Builder $query) use ($missingImage, $retryFailed): void {
                    $query->where(function (Builder $query) use ($missingImage): void {
                        $missingImage($query);
                        $query->where(function (Builder $query): void {
                            $query->whereNull('restaurants.image_status')->orWhere('restaurants.image_status', 'pending');
                        });
                    });

                    if ($retryFailed) {
                        $query->orWhere(function (Builder $query) use ($missingImage): void {
                            $missingImage($query);
                            $query->whereIn('restaurants.image_status', ['unavailable', 'failed']);
                        });
                    }
                });
            })
            ->when($restaurantIds !== [], fn (Builder $query): Builder => $query->whereIn('restaurants.id', $restaurantIds))
            ->select('restaurants.id', 'restaurants.name', 'restaurants.cuisine_type', 'locations.city', 'locations.state')
            ->orderBy('restaurants.id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        $processed = 0;
        $queued = (bool) $this->option('queue');
        $delay = max(0, (int) $this->option('delay'));

        $query->chunkById($batchSize, function ($restaurants) use ($images, $queued, $delay, &$processed): void {
            foreach ($restaurants as $restaurant) {
                if ($queued) {
                    RetrieveRestaurantImage::dispatch((int) $restaurant->id)->afterCommit();
                    $this->line('Queued restaurant '.$restaurant->id.': '.$restaurant->name);
                } else {
                    $status = $images->retrieve((int) $restaurant->id);
                    $this->line('Restaurant '.$restaurant->id.': '.$status);

                    if ($delay > 0) {
                        usleep($delay * 1000);
                    }
                }

                $processed++;
            }
        }, 'restaurants.id', 'id');

        $this->info(($queued ? 'Queued ' : 'Processed ').$processed.' restaurant image record(s).');

        return self::SUCCESS;
    }
}
