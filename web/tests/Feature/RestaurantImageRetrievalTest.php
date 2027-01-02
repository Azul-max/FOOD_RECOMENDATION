<?php

namespace Tests\Feature;

use App\Jobs\RetrieveRestaurantImage;
use App\Models\User;
use App\Services\RestaurantImageEnricher;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RestaurantImageRetrievalTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.restaurant_images.commons_request_delay_ms' => 0]);
    }

    public function test_bulk_retrieval_saves_commons_attribution_and_skips_duplicate_photos(): void
    {
        $firstId = $this->createRestaurant('Nasi Lemak House', 'Kuala Lumpur');
        $secondId = $this->createRestaurant('Nasi Lemak House', 'Petaling Jaya');
        $commonsPage = [
            'pageid' => 777,
            'title' => 'File:Nasi Lemak House restaurant exterior.jpg',
            'imageinfo' => [[
                'url' => 'https://upload.wikimedia.org/wikipedia/commons/test/nasi-lemak.jpg',
                'thumburl' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/test/nasi-lemak.jpg',
                'descriptionurl' => 'https://commons.wikimedia.org/wiki/File:Nasi_Lemak_House_restaurant_exterior.jpg',
                'extmetadata' => [
                    'Artist' => ['value' => 'Aina Photographer'],
                    'LicenseShortName' => ['value' => 'CC BY-SA 4.0'],
                    'LicenseUrl' => ['value' => 'https://creativecommons.org/licenses/by-sa/4.0/'],
                    'Attribution' => ['value' => 'Aina Photographer / Wikimedia Commons'],
                ],
            ]],
        ];
        Http::preventStrayRequests();
        Http::fake(['commons.wikimedia.org/w/api.php*' => Http::response(['query' => ['pages' => [$commonsPage]]])]);

        $this->artisan('restaurants:retrieve-images', ['--batch' => 1, '--delay' => 0])->assertSuccessful();

        $first = DB::table('restaurants')->where('id', $firstId)->first();
        $second = DB::table('restaurants')->where('id', $secondId)->first();
        $this->assertSame('https://upload.wikimedia.org/wikipedia/commons/thumb/test/nasi-lemak.jpg', $first->image_url);
        $this->assertSame('wikimedia_commons', $first->image_source);
        $this->assertSame('Aina Photographer', $first->image_creator);
        $this->assertSame('CC BY-SA 4.0 (https://creativecommons.org/licenses/by-sa/4.0/)', $first->image_license);
        $this->assertSame('actual', $first->image_status);
        $this->assertSame('unavailable', $second->image_status);
        $this->assertSame(1, DB::table('restaurants')->whereNotNull('image_source_identifier')->count());

        $request = Http::recorded()->first()[0];
        $this->assertStringContainsString('Nasi Lemak House', urldecode($request->url()));
        $this->assertStringContainsString('Kuala Lumpur', urldecode($request->url()));
    }

    public function test_command_skips_existing_urls_and_does_not_repeat_unavailable_searches(): void
    {
        $existingId = $this->createRestaurant('Existing Image Cafe', 'Kuala Lumpur', 'https://example.test/existing.jpg');
        $unavailableId = $this->createRestaurant('Unknown Restaurant', 'Ipoh');
        Http::preventStrayRequests();
        Http::fake(['commons.wikimedia.org/w/api.php*' => Http::response(['query' => ['pages' => []]])]);

        $this->artisan('restaurants:retrieve-images', ['--delay' => 0])->assertSuccessful();
        $this->artisan('restaurants:retrieve-images', ['--delay' => 0])->assertSuccessful();

        $this->assertSame('https://example.test/existing.jpg', DB::table('restaurants')->where('id', $existingId)->value('image_url'));
        $this->assertSame('unavailable', DB::table('restaurants')->where('id', $unavailableId)->value('image_status'));
        Http::assertSentCount(3);
    }

    public function test_http_failures_are_recorded_without_breaking_the_bulk_command(): void
    {
        $restaurantId = $this->createRestaurant('Network Error Cafe', 'Kuala Lumpur');
        Http::preventStrayRequests();
        Http::fake(['commons.wikimedia.org/w/api.php*' => Http::failedConnection()]);

        $this->artisan('restaurants:retrieve-images', ['--limit' => 1, '--delay' => 0])->assertSuccessful();

        $restaurant = DB::table('restaurants')->where('id', $restaurantId)->first();
        $this->assertSame('failed', $restaurant->image_status);
        $this->assertNull($restaurant->image_url);
    }

    public function test_commons_rate_limit_waits_for_retry_after_before_retrying(): void
    {
        config(['services.restaurant_images.commons_request_delay_ms' => 0]);
        $restaurantId = $this->createRestaurant('Rate Limited Cafe', 'Kuala Lumpur');
        Http::preventStrayRequests();
        Http::fakeSequence()
            ->push(['error' => ['code' => 'ratelimited']], 429, ['Retry-After' => '0'])
            ->push(['query' => ['pages' => []]])
            ->push(['query' => ['pages' => []]])
            ->push(['query' => ['pages' => []]]);

        $this->artisan('restaurants:retrieve-images', ['--limit' => 1, '--delay' => 0])->assertSuccessful();

        $this->assertSame('unavailable', DB::table('restaurants')->where('id', $restaurantId)->value('image_status'));
        Http::assertSentCount(4);
    }

    public function test_unsplash_fallback_is_optional_and_marked_as_generic_food(): void
    {
        $restaurantId = $this->createRestaurant('Optional Curry Cafe', 'Kuala Lumpur');
        config([
            'services.restaurant_images.unsplash_enabled' => true,
            'services.restaurant_images.unsplash_access_key' => 'test-access-key',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'commons.wikimedia.org/w/api.php*' => Http::response(['query' => ['pages' => []]]),
            'api.unsplash.com/search/photos*' => Http::response(['results' => [[
                'id' => 'food-photo-1',
                'urls' => ['small' => 'https://images.unsplash.com/photo-123?fit=crop&w=800'],
                'links' => ['html' => 'https://unsplash.com/photos/food-photo-1'],
                'user' => [
                    'name' => 'Food Photographer',
                    'links' => ['html' => 'https://unsplash.com/@foodphotographer'],
                ],
            ]]]),
        ]);

        $this->artisan('restaurants:retrieve-images', ['--limit' => 1, '--delay' => 0])->assertSuccessful();

        $restaurant = DB::table('restaurants')->where('id', $restaurantId)->first();
        $this->assertSame('generic', $restaurant->image_status);
        $this->assertSame('generic', $restaurant->image_type);
        $this->assertSame('Food Photographer', $restaurant->image_creator);
        $this->assertSame('Unsplash License', $restaurant->image_license);
        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'api.unsplash.com/search/photos'));
    }

    public function test_adding_a_restaurant_queues_image_retrieval_without_waiting_for_the_api(): void
    {
        $this->createRestaurant('Existing Malay Cafe', 'Kuala Lumpur');
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Image Admin',
            'username' => 'image-admin',
            'email' => 'image-admin@example.test',
            'password' => bcrypt('temporary-password'),
            'role' => 'admin',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Queue::fake();
        Http::preventStrayRequests();
        Http::fake(['*/refresh' => Http::response(['status' => 'ok'])]);

$response = $this->actingAs(User::query()->findOrFail($adminId))->post(route('admin.restaurants.store'), [
    'name' => 'New Malay Cafe',
    'description' => 'A newly added restaurant',
    'cuisine_type' => 'Malay',
    'city' => 'Kuala Lumpur',
    'state' => 'Kuala Lumpur',
    'address' => '2 Example Street',
    'avg_price' => 25,
    'halal_status' => 'unknown',
]);


        $response->assertRedirect(route('admin.restaurants.index'));
        $restaurantId = (int) DB::table('restaurants')->where('name', 'New Malay Cafe')->value('id');
        Queue::assertPushed(RetrieveRestaurantImage::class, fn (RetrieveRestaurantImage $job): bool => $job->restaurantId === $restaurantId);
    }

    public function test_image_enrichment_uses_ids_without_changing_recommendation_fields(): void
    {
        $restaurantId = $this->createRestaurant('Garden Cafe', 'Kuala Lumpur', 'https://upload.wikimedia.org/garden.jpg');
        DB::table('restaurants')->where('id', $restaurantId)->update([
            'image_source' => 'wikimedia_commons',
            'image_type' => 'restaurant',
        ]);
        $recommendation = [
            'restaurant_id' => $restaurantId,
            'rank' => 1,
            'score' => 0.92,
            'name' => 'Garden Cafe',
        ];

        $enriched = app(RestaurantImageEnricher::class)->attach([$recommendation]);

        $this->assertSame(1, $enriched[0]['rank']);
        $this->assertSame(0.92, $enriched[0]['score']);
        $this->assertSame('https://upload.wikimedia.org/garden.jpg', $enriched[0]['image_url']);
        $this->assertSame('restaurant', $enriched[0]['image_type']);
    }

    public function test_search_home_and_recommendation_cards_render_restaurant_images(): void
    {
        $restaurantId = $this->createRestaurant('Visual Test Cafe', 'Kuala Lumpur');
        DB::table('restaurants')->where('id', $restaurantId)->update([
            'image_url' => 'https://upload.wikimedia.org/visual-test.jpg',
            'image_source' => 'wikimedia_commons',
            'image_creator' => 'Test Photographer',
            'image_license' => 'CC BY-SA 4.0',
            'image_attribution' => 'Test Photographer / Wikimedia Commons',
            'image_source_url' => 'https://commons.wikimedia.org/wiki/File:Visual_Test.jpg',
            'image_type' => 'restaurant',
            'image_status' => 'actual',
        ]);
        $engineRestaurant = [
            'restaurant_id' => $restaurantId,
            'name' => 'Visual Test Cafe',
            'city' => 'Kuala Lumpur',
            'state' => 'Kuala Lumpur',
            'cuisine' => 'Malay',
            'avg_price' => 20,
            'price_range' => 'moderate',
            'halal_status' => 'unknown',
            'rank' => 1,
            'score' => 0.9,
            'recommendation_type' => 'hybrid',
            'reason' => 'Matches your preferences',
        ];
        Http::preventStrayRequests();
        Http::fake(['*/recommend' => Http::response(['results' => [$engineRestaurant]])]);

        $searchResponse = $this->get(route('search'));
        $homeResponse = $this->get(route('fragments.home'));
        $userId = DB::table('users')->insertGetId([
            'name' => 'Image Test User',
            'username' => 'image-test-user',
            'email' => 'image-test@example.test',
            'password' => bcrypt('temporary-password'),
            'role' => 'tourist',
            'is_active' => true,
            'onboarded_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $recommendationResponse = $this->actingAs(User::query()->findOrFail($userId))->get(route('fragments.recommendations'));

        $searchResponse->assertOk();
        $searchResponse->assertSee('https://upload.wikimedia.org/visual-test.jpg');
        $homeResponse->assertOk();
        $homeResponse->assertSee('https://upload.wikimedia.org/visual-test.jpg');
        $homeResponse->assertSee('Popular right now');
        $homeResponse->assertSee('data-carousel-track', false);
        $homeResponse->assertSee('data-carousel-next', false);
        $recommendationResponse->assertOk();
        $recommendationResponse->assertSee('https://upload.wikimedia.org/visual-test.jpg');
        $recommendationResponse->assertSee('Test Photographer / Wikimedia Commons');
    }

    public function test_restaurant_detail_contains_a_broken_image_fallback_and_image_credit(): void
    {
        $restaurantId = $this->createRestaurant('Broken Photo Cafe', 'Kuala Lumpur', 'https://upload.wikimedia.org/broken.jpg');
        DB::table('restaurants')->where('id', $restaurantId)->update([
            'image_source' => 'wikimedia_commons',
            'image_creator' => 'Aina Photographer',
            'image_license' => 'CC BY-SA 4.0',
            'image_attribution' => 'Aina Photographer / Wikimedia Commons',
            'image_source_url' => 'https://commons.wikimedia.org/wiki/File:Broken.jpg',
            'image_type' => 'restaurant',
        ]);
        Http::fake(['*/similar' => Http::response(['results' => []])]);

        $response = $this->get(route('restaurants.show', $restaurantId));

        $response->assertOk();
        $response->assertSee('onerror="this.hidden=true;this.nextElementSibling.hidden=false"', false);
        $response->assertSee('Aina Photographer / Wikimedia Commons');
        $response->assertSee('CC BY-SA 4.0');
    }

    public function test_missing_image_placeholder_has_no_visible_unavailable_text(): void
    {
        $this->createRestaurant('Pending Image Cafe', 'Kuala Lumpur');

        $response = $this->get(route('search'));

        $response->assertOk();
        $response->assertSee('restaurant-image__placeholder');
        $response->assertSee('bi-image');
        $response->assertDontSee('Photo unavailable');
    }

    private function createRestaurant(string $name, string $city, ?string $imageUrl = null): int
    {
        DB::table('food_categories')->insertOrIgnore([
            'name' => 'Malay',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $categoryId = DB::table('food_categories')->where('name', 'Malay')->value('id');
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
            'cuisine_type' => 'Malay',
            'category_id' => $categoryId,
            'location_id' => $locationId,
            'address' => '1 Example Street',
            'price_range' => 'moderate',
            'halal_status' => 'unknown',
            'avg_price' => 20,
            'image_url' => $imageUrl,
            'average_rating' => 0,
            'total_ratings' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
