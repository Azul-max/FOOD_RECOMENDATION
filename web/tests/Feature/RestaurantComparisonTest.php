<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RestaurantComparisonTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_can_compare_two_active_restaurants(): void
    {
        $firstRestaurantId = $this->createRestaurant('Kampung Table', 'Malay', 'Kuala Lumpur', 28, 'halal_certified');
        $secondRestaurantId = $this->createRestaurant('Noodle House', 'Chinese', 'Petaling Jaya', 35, 'unknown');

        $response = $this->get(route('restaurants.compare', [
            'restaurants' => [$firstRestaurantId, $secondRestaurantId],
        ]));

        $response->assertOk();
        $response->assertSee('Kampung Table');
        $response->assertSee('Noodle House');
        $response->assertSee('Verified halal-certified');
        $response->assertSee('RM28');
        $response->assertSee('Share comparison');
    }

    public function test_signed_in_users_see_a_transparent_preference_match(): void
    {
        $firstRestaurantId = $this->createRestaurant('Kampung Table', 'Malay', 'Kuala Lumpur', 28, 'halal_certified');
        $secondRestaurantId = $this->createRestaurant('Noodle House', 'Chinese', 'Petaling Jaya', 60, 'unknown');
        $userId = DB::table('users')->insertGetId([
            'name' => 'Aina Visitor',
            'username' => 'aina-visitor',
            'email' => 'aina@example.test',
            'password' => bcrypt('temporary-password'),
            'created_at' => now(),
            'updated_at' => now(),
            'onboarded_at' => now(),
        ]);
        DB::table('user_preferences')->insert([
            'user_id' => $userId,
            'cuisine_types' => json_encode(['Malay']),
            'dietary_requirements' => json_encode(['halal_certified']),
            'budget_min' => 0,
            'budget_max' => 30,
            'spice_tolerance' => 'mild',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('favourites')->insert([
            'user_id' => $userId,
            'restaurant_id' => $firstRestaurantId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user = User::query()->findOrFail($userId);

        $response = $this->actingAs($user)->get(route('restaurants.compare', [
            'restaurants' => [$firstRestaurantId, $secondRestaurantId],
        ]));

        $response->assertOk();
        $response->assertSee('Preference fit');
        $response->assertSee('100%');
        $response->assertSee('Best fit');
        $response->assertSee('Cuisine you like');
        $response->assertSee('Saved');
    }

    public function test_search_keeps_comparison_selection_when_the_results_are_reloaded(): void
    {
        $firstRestaurantId = $this->createRestaurant('Kampung Table', 'Malay', 'Kuala Lumpur', 28, 'halal_certified');
        $secondRestaurantId = $this->createRestaurant('Noodle House', 'Chinese', 'Petaling Jaya', 35, 'unknown');

        $response = $this->get(route('search', [
            'restaurants' => [$firstRestaurantId, $secondRestaurantId],
            'sort' => 'name',
        ]));

        $response->assertOk();
        $response->assertSee('Compare selected');
        $checkboxes = collect(explode('<input', $response->getContent()))
            ->filter(fn (string $input): bool => str_contains($input, 'name="restaurants[]"'));
        $this->assertCount(2, $checkboxes);
        $this->assertStringContainsString('checked', $checkboxes->first());
        $this->assertStringContainsString('checked', $checkboxes->last());
    }

    public function test_comparison_rejects_more_than_three_restaurants(): void
    {
        $restaurantIds = [
            $this->createRestaurant('One', 'Malay', 'Kuala Lumpur', 20, 'unknown'),
            $this->createRestaurant('Two', 'Malay', 'Kuala Lumpur', 20, 'unknown'),
            $this->createRestaurant('Three', 'Malay', 'Kuala Lumpur', 20, 'unknown'),
            $this->createRestaurant('Four', 'Malay', 'Kuala Lumpur', 20, 'unknown'),
        ];

        $response = $this->from(route('search'))->get(route('restaurants.compare', ['restaurants' => $restaurantIds]));

        $response->assertRedirect(route('search'));
        $response->assertSessionHasErrors([
            'restaurants' => 'You can compare up to three restaurants at a time.',
        ]);
    }

    public function test_comparison_rejects_an_inactive_restaurant(): void
    {
        $activeRestaurantId = $this->createRestaurant('Active Place', 'Malay', 'Kuala Lumpur', 20, 'unknown');
        $inactiveRestaurantId = $this->createRestaurant('Closed Place', 'Malay', 'Kuala Lumpur', 20, 'unknown', false);

        $response = $this->from(route('search'))->get(route('restaurants.compare', [
            'restaurants' => [$activeRestaurantId, $inactiveRestaurantId],
        ]));

        $response->assertRedirect(route('search'));
        $response->assertSessionHasErrors([
            'restaurants.1' => 'One of those restaurants is no longer available. Choose active restaurants from Explore.',
        ]);
    }

    private function createRestaurant(
        string $name,
        string $cuisine,
        string $city,
        float $averagePrice,
        string $halalStatus,
        bool $isActive = true
    ): int {
        DB::table('food_categories')->insertOrIgnore([
            'name' => $cuisine,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $categoryId = DB::table('food_categories')->where('name', $cuisine)->value('id');
        $locationId = DB::table('locations')->insertGetId([
            'name' => $city,
            'city' => $city,
            'state' => $city,
            'country' => 'Malaysia',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('restaurants')->insertGetId([
            'name' => $name,
            'cuisine_type' => $cuisine,
            'category_id' => $categoryId,
            'location_id' => $locationId,
            'address' => '1 Example Street',
            'price_range' => 'moderate',
            'halal_status' => $halalStatus,
            'avg_price' => $averagePrice,
            'average_rating' => 4.5,
            'total_ratings' => 12,
            'is_24h' => false,
            'is_active' => $isActive,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
