<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SearchControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_explore_offers_saved_preferences_as_a_one_click_filter(): void
    {
        $preferredRestaurantId = $this->createRestaurant('Kampung Table', 'Malay', 'Kuala Lumpur', 28, 'halal_certified');
        $this->createRestaurant('Noodle House', 'Chinese', 'Petaling Jaya', 45, 'unknown');
        $user = $this->createUser();
        $preferredLocationId = DB::table('restaurants')->where('id', $preferredRestaurantId)->value('location_id');
        DB::table('user_preferences')->insert([
            'user_id' => $user->id,
            'cuisine_types' => json_encode(['Malay']),
            'dietary_requirements' => json_encode(['halal_certified']),
            'budget_min' => 0,
            'budget_max' => 30,
            'preferred_location_id' => $preferredLocationId,
            'spice_tolerance' => 'mild',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('search'));

        $response->assertOk();
        $response->assertSee('Use my food preferences');

        $savedFilters = [
            'cuisine' => ['Malay'],
            'state' => 'Kuala Lumpur',
            'max_price' => '30',
            'halal' => 'certified',
        ];
        $response->assertSee(e(route('search', $savedFilters)), false);

        $filteredResponse = $this->actingAs($user)->get(route('search', $savedFilters));

        $filteredResponse->assertOk();
        $filteredResponse->assertSee('Kampung Table');
        $filteredResponse->assertDontSee('Noodle House');
    }

    public function test_recent_searches_save_filter_only_searches_and_repeat_them_without_duplicates(): void
    {
        $this->createRestaurant('Kampung Table', 'Malay', 'Kuala Lumpur', 28, 'halal_certified');
        $this->createRestaurant('Noodle House', 'Chinese', 'Petaling Jaya', 45, 'unknown');
        $user = $this->createUser();
        $filters = [
            'cuisine' => ['Malay'],
            'state' => 'Kuala Lumpur',
            'max_price' => '30',
            'halal' => 'certified',
        ];

        $response = $this->actingAs($user)->get(route('search', $filters));

        $response->assertOk();
        $response->assertSee('Recent searches');
        $response->assertSee('Malay · Kuala Lumpur · Up to RM30 · Halal-certified only');
        $response->assertSee(e(route('search', $filters)), false);

        $this->actingAs($user)->get(route('search', $filters))->assertOk();

        $savedSearches = DB::table('search_history')->where('user_id', $user->id)->get();
        $this->assertCount(1, $savedSearches);
        $this->assertNull($savedSearches->first()->query);
        $this->assertSame($filters, json_decode($savedSearches->first()->filters, true));
    }

    public function test_recent_searches_preserve_different_filters_for_the_same_keyword(): void
    {
        $this->createRestaurant('Kampung Table', 'Malay', 'Kuala Lumpur', 28, 'halal_certified');
        $this->createRestaurant('Noodle House', 'Chinese', 'Petaling Jaya', 45, 'unknown');
        $user = $this->createUser();

        $this->actingAs($user)->get(route('search', ['q' => 'Table', 'cuisine' => ['Malay']]))->assertOk();
        $this->actingAs($user)->get(route('search', ['q' => 'Table', 'cuisine' => ['Chinese']]))->assertOk();

        $savedSearches = DB::table('search_history')->where('user_id', $user->id)->get();
        $this->assertCount(2, $savedSearches);
    }

    private function createUser(): User
    {
        $userId = DB::table('users')->insertGetId([
            'name' => 'Aina Visitor',
            'username' => 'aina-visitor',
            'email' => 'aina@example.test',
            'password' => bcrypt('temporary-password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->findOrFail($userId);
    }

    private function createRestaurant(string $name, string $cuisine, string $city, float $averagePrice, string $halalStatus): int
    {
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
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
