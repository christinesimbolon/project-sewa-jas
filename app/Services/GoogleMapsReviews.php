<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GoogleMapsReviews
{
    /**
     * Ambil ulasan Google Maps dengan rating minimal 4 bintang.
     */
    public function reviews(int $limit = 6): Collection
    {
        $apiKey = config('sewajas.google_places_api_key');

        if (blank($apiKey)) {
            return collect();
        }

        $source = config('sewajas.google_place_id') ?: config('sewajas.google_place_query');
        $cacheKey = 'google-maps-reviews:'.md5((string) $source);

        $reviews = Cache::remember($cacheKey, now()->addHours(6), function () use ($apiKey) {
            try {
                $placeId = config('sewajas.google_place_id') ?: $this->findPlaceId($apiKey);

                if (blank($placeId)) {
                    return [];
                }

                return $this->downloadReviews($apiKey, $placeId);
            } catch (Throwable $e) {
                Log::warning('Gagal mengambil ulasan Google Maps: '.$e->getMessage());

                return [];
            }
        });

        return collect($reviews)->take($limit)->values();
    }

    /**
     * Cari Place ID dari query alamat bila Place ID belum diisi.
     */
    private function findPlaceId(string $apiKey): ?string
    {
        $query = config('sewajas.google_place_query');

        if (blank($query)) {
            return null;
        }

        $response = Http::timeout(10)
            ->withHeaders([
                'X-Goog-Api-Key' => $apiKey,
                'X-Goog-FieldMask' => 'places.id',
            ])
            ->post('https://places.googleapis.com/v1/places:searchText', [
                'textQuery' => $query,
                'languageCode' => 'id',
                'maxResultCount' => 1,
            ]);

        if ($response->failed()) {
            Log::warning('Pencarian Place ID Google Maps gagal ('.$response->status().').');

            return null;
        }

        return $response->json('places.0.id');
    }

    /**
     * Unduh ulasan dari Place Details lalu saring rating 4 ke atas.
     */
    private function downloadReviews(string $apiKey, string $placeId): array
    {
        $response = Http::timeout(10)
            ->withHeaders([
                'X-Goog-Api-Key' => $apiKey,
                'X-Goog-FieldMask' => 'reviews',
            ])
            ->get('https://places.googleapis.com/v1/places/'.urlencode($placeId), [
                'languageCode' => 'id',
            ]);

        if ($response->failed()) {
            Log::warning('Pengambilan ulasan Google Maps gagal ('.$response->status().').');

            return [];
        }

        return collect($response->json('reviews', []))
            ->map(function (array $review) {
                $text = $review['text']['text']
                    ?? $review['originalText']['text']
                    ?? '';

                $published = $review['publishTime'] ?? null;

                return [
                    'nama' => $review['authorAttribution']['displayName'] ?? 'Pelanggan',
                    'jas' => null,
                    'rating' => (int) round($review['rating'] ?? 0),
                    'komentar' => trim($text),
                    'tanggal' => $published ? Carbon::parse($published) : null,
                    'sumber' => 'Google Maps',
                ];
            })
            ->filter(fn (array $item) => $item['rating'] >= 4 && $item['komentar'] !== '')
            ->values()
            ->all();
    }
}
