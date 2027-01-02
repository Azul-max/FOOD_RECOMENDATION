<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\ConnectionException;

class RestaurantImageFinder
{
    /** @return array<string, string>|null */
    public function find(object $restaurant): ?array
    {
        $commonsPhoto = $this->findCommonsPhoto($restaurant);

        if ($commonsPhoto !== null) {
            return $commonsPhoto;
        }

        if (! config('services.restaurant_images.unsplash_enabled')
            || ! config('services.restaurant_images.unsplash_access_key')) {
            return null;
        }

        return $this->findUnsplashFoodPhoto($restaurant);
    }

    /** @return array<string, string>|null */
    private function findCommonsPhoto(object $restaurant): ?array
    {
        $queries = [
            '"'.$restaurant->name.'" "'.$restaurant->city.'" "'.$restaurant->state.'"',
            '"'.$restaurant->name.'" "'.$restaurant->city.'"',
            '"'.$restaurant->name.'"',
        ];

        foreach ($queries as $index => $query) {
            if ($index > 0) {
                $this->waitBetweenCommonsRequests();
            }

            $response = $this->requestCommons($query);

            $pages = $response->throw()->json('query.pages', []);

            foreach ($pages as $page) {
                $candidate = $this->commonsCandidate($page, $restaurant);

                if ($candidate !== null) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    private function requestCommons(string $query): Response
    {
        $attempt = 0;

        do {
            $response = Http::baseUrl('https://commons.wikimedia.org/w/api.php')
                ->connectTimeout(3)
                ->timeout(10)
                ->withHeaders([
                    'User-Agent' => config('services.restaurant_images.commons_user_agent'),
                ])
                ->get('', [
                    'action' => 'query',
                    'format' => 'json',
                    'generator' => 'search',
                    'gsrnamespace' => 6,
                    'gsrlimit' => 20,
                    'gsrsearch' => $query,
                    'prop' => 'imageinfo',
                    'iiprop' => 'url|extmetadata',
                    'iiurlwidth' => 1200,
                ]);

            if ($response->status() !== 429 || $attempt >= 1) {
                return $response;
            }

            $retryAfter = $this->retryAfterSeconds($response);
            if ($retryAfter === null) {
                return $response;
            }

            sleep($retryAfter);
            $attempt++;
        } while (true);
    }

    private function retryAfterSeconds(Response $response): ?int
    {
        $retryAfter = trim((string) $response->header('Retry-After'));
        if ($retryAfter === '') {
            return null;
        }

        if (ctype_digit($retryAfter)) {
            return min(120, (int) $retryAfter);
        }

        $timestamp = strtotime($retryAfter);

        return $timestamp === false ? null : min(120, max(0, $timestamp - time()));
    }

    private function waitBetweenCommonsRequests(): void
    {
        $delay = max(0, (int) config('services.restaurant_images.commons_request_delay_ms', 1500));
        if ($delay > 0) {
            usleep($delay * 1000);
        }
    }

    /** @return array<string, string>|null */
    private function commonsCandidate(array $page, object $restaurant): ?array
    {
        $image = $page['imageinfo'][0] ?? null;
        $title = $this->normalized($page['title'] ?? '');
        $name = $this->normalized($restaurant->name);
        if (! $image || ! str_contains($title, $name)) {
            return null;
        }

        $url = $image['thumburl'] ?? $image['url'] ?? null;
        if (! $this->isAllowedImageUrl($url, ['upload.wikimedia.org'])) {
            return null;
        }

        $metadata = $image['extmetadata'] ?? [];
        $creator = $this->metadataText($metadata, 'Artist');
        $license = $this->metadataText($metadata, 'LicenseShortName');
        $licenseUrl = $this->metadataText($metadata, 'LicenseUrl');
        $attribution = $this->metadataText($metadata, 'Attribution') ?: $creator;
        if ($license === '' || $creator === '') {
            return null;
        }

        $descriptionUrl = $image['descriptionurl'] ?? '';

        return [
            'url' => $url,
            'source' => 'wikimedia_commons',
            'creator' => $creator,
            'license' => $license.($licenseUrl !== '' ? ' ('.$licenseUrl.')' : ''),
            'attribution' => $attribution !== '' ? $attribution : $creator,
            'source_url' => $descriptionUrl,
            'type' => 'restaurant',
            'identifier' => 'commons:'.($page['pageid'] ?? sha1($url)),
        ];
    }

    /** @return array<string, string>|null */
    
/** @return array<string, string>|null */

/** @return array<string, string>|null */
private function findUnsplashFoodPhoto(object $restaurant): ?array
{
    $cuisine = trim((string) ($restaurant->cuisine_type ?? ''));

    $queries = array_values(array_unique(array_filter([
        $cuisine !== '' ? $cuisine.' food' : null,
        $cuisine !== '' ? 'Malaysian '.$cuisine.' dishes' : null,
        'Malaysian food dishes',
        'Asian food dishes',
    ])));

    foreach ($queries as $query) {
        try {
            $response = Http::baseUrl('https://api.unsplash.com')
                ->connectTimeout(5)
                ->timeout(15)
                ->retry(1, 500)
                ->withHeaders([
                    'Authorization' => 'Client-ID '.(string) config(
                        'services.restaurant_images.unsplash_access_key'
                    ),
                ])
                ->get('/search/photos', [
                    'query' => $query,
                    'per_page' => 30,
                    'orientation' => 'landscape',
                    'content_filter' => 'high',
                ]);

            if (! $response->successful()) {
                Log::warning('Unsplash image search returned an unsuccessful response.', [
                    'restaurant_id' => $restaurant->id,
                    'query' => $query,
                    'status' => $response->status(),
                ]);

                continue;
            }

            $photos = $response->json('results', []);

            foreach ($photos as $photo) {
                if (! is_array($photo)) {
                    continue;
                }

                $photoId = trim((string) ($photo['id'] ?? ''));

                if ($photoId === '') {
                    continue;
                }

                $identifier = 'unsplash:'.$photoId;

                $duplicate = DB::table('restaurants')
                    ->where('image_source_identifier', $identifier)
                    ->where('id', '<>', (int) $restaurant->id)
                    ->exists();

                if ($duplicate) {
                    continue;
                }

                $url = $photo['urls']['small'] ?? null;

                if (! $this->isAllowedImageUrl($url, ['images.unsplash.com'])) {
                    continue;
                }

                $creator = trim((string) ($photo['user']['name'] ?? ''));
                $sourceUrl = $photo['links']['html'] ?? '';
                $creatorUrl = $photo['user']['links']['html'] ?? '';

                if ($creator === '') {
                    continue;
                }

                return [
                    'url' => $url,
                    'source' => 'unsplash',
                    'creator' => $creator,
                    'license' => 'Unsplash License',
                    'attribution' => 'Photo by '.$creator.' on Unsplash',
                    'source_url' => $sourceUrl !== '' ? $sourceUrl : $creatorUrl,
                    'type' => 'generic',
                    'identifier' => $identifier,
                ];
            }

        } catch (ConnectionException $exception) {
            Log::warning('Unsplash connection failed during restaurant image retrieval.', [
                'restaurant_id' => $restaurant->id,
                'query' => $query,
                'exception' => $exception->getMessage(),
            ]);

            // Stop trying Unsplash queries when its connection is unavailable.
            return null;

        } catch (\Throwable $exception) {
            Log::warning('Unsplash image retrieval encountered an error.', [
                'restaurant_id' => $restaurant->id,
                'query' => $query,
                'exception' => $exception->getMessage(),
            ]);

            continue;
        }
    }

    return null;
}



    private function metadataText(array $metadata, string $key): string
    {
        $value = $metadata[$key]['value'] ?? '';

        return trim(html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5));
    }

    private function normalized(string $value): string
    {
        return Str::of($value)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->squish()->value();
    }

    private function isAllowedImageUrl(?string $url, array $allowedHosts): bool
    {
        return is_string($url)
            && str_starts_with($url, 'https://')
            && in_array(parse_url($url, PHP_URL_HOST), $allowedHosts, true);
    }
}
