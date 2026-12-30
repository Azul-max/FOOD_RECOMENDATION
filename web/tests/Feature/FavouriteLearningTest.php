<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FavouriteLearningTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_saving_a_favourite_refreshes_the_recommendation_engine(): void
    {
        Http::fake([
            '127.0.0.1:5001/*' => Http::response(['status' => 'rebuilt'], 200),
        ]);

        $user = User::factory()->create([
            'username' => 'favourite-learner',
            'onboarded_at' => now(),
            'is_active' => true,
            'role' => 'tourist',
        ]);
        $categoryId = DB::table('food_categories')->insertGetId([
            'name' => 'Malay',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $locationId = DB::table('locations')->insertGetId([
            'name' => 'Kuala Lumpur',
            'city' => 'Kuala Lumpur',
            'state' => 'Kuala Lumpur',
            'country' => 'Malaysia',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $restaurantId = DB::table('restaurants')->insertGetId([
            'name' => 'Campus Lunch',
            'cuisine_type' => 'Malay',
            'category_id' => $categoryId,
            'location_id' => $locationId,
            'address' => '1 Campus Road',
            'price_range' => 'budget',
            'halal_status' => 'unknown',
            'avg_price' => 12,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->from('/')
            ->post(route('favourite.toggle', $restaurantId))
            ->assertRedirect('/')
            ->assertSessionHas('status', 'Saved to your favourites.');

        $this->assertDatabaseHas('favourites', [
            'user_id' => $user->id,
            'restaurant_id' => $restaurantId,
        ]);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'http://127.0.0.1:5001/refresh');
    }
}
