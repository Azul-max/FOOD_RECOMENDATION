<?php

namespace App\Jobs;

use App\Services\RestaurantImageService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class RetrieveRestaurantImage implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 1800;

    public function __construct(public int $restaurantId) {}

    public function uniqueId(): string
    {
        return (string) $this->restaurantId;
    }

    public function middleware(): array
    {
        return [new WithoutOverlapping('restaurant-image:'.$this->restaurantId)];
    }

    public function handle(RestaurantImageService $images): void
    {
        $images->retrieve($this->restaurantId);
    }
}
