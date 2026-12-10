<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class MagmaService
{
    public function __construct(private readonly WindWeatherService $windWeatherService) {}

    public function hasCredentials(): bool
    {
        $appId = config('magma.app_id');
        $secret = config('magma.secret_key');

        return is_string($appId) && $appId !== '' && is_string($secret) && $secret !== '';
    }

    /**
     * Authenticate against MAGMA API from backend only and cache bearer token (max 1x/hour).
     */
    public function getAccessToken(): ?string
    {
        if (! $this->hasCredentials()) {
            return null;
        }

        $ttlMinutes = (int) config('magma.token_ttl_minutes', 55);

        /** @var string|null $token */
        $token = Cache::remember('magma_api_bearer_token', now()->addMinutes($ttlMinutes), function (): ?string {
            $baseUrl = (string) config('magma.base_url', 'https://magma.esdm.go.id/api');

            try {
                $response = Http::timeout(6)->acceptJson()->post("{$baseUrl}/login", [
                    'app_id' => (string) config('magma.app_id'),
                    'secret_key' => (string) config('magma.secret_key'),
                ]);

                if (! $response->successful()) {
                    return null;
                }

                /** @var mixed $token */
                $token = $response->json('token') ?? $response->json('access_token') ?? $response->json('data.token');

                return is_string($token) && $token !== '' ? $token : null;
            } catch (Throwable) {
                return null;
            }
        });

        return $token;
    }

    /**
     * Compute nearest monitored volcanoes, ash-wind trajectory relative to user, and attribution metadata.
     *
     * @return array<string, mixed>
     */
    public function getNearbyMitigationOverview(
        ?float $latitude,
        ?float $longitude,
        ?string $clientIp = null,
        ?string $focusSlug = null
    ): array {
        $windPayload = $this->windWeatherService->getWindStatus(
            latitude: $latitude,
            longitude: $longitude,
            clientIp: $clientIp,
        );

        $userLat = $latitude;
        $userLon = $longitude;
        $locationName = 'Lokasi Anda';

        if (($windPayload['available'] ?? false) === true && is_array($windPayload['location'] ?? null)) {
            /** @var array<string, mixed> $loc */
            $loc = $windPayload['location'];
            $userLat ??= isset($loc['latitude']) ? (float) $loc['latitude'] : null;
            $userLon ??= isset($loc['longitude']) ? (float) $loc['longitude'] : null;
            if (is_string($loc['name'] ?? null) && $loc['name'] !== '') {
                $locationName = $loc['name'];
            }
        }

        $userLat ??= -6.2088;
        $userLon ??= 106.8456;

        $windDirDeg = null;
        $windDirLabel = null;
        $windSpeedKmh = null;
        if (($windPayload['available'] ?? false) === true && is_array($windPayload['wind'] ?? null)) {
            /** @var array<string, mixed> $wind */
            $wind = $windPayload['wind'];
            $windDirDeg = isset($wind['direction_deg']) ? (int) $wind['direction_deg'] : null;
            $windDirLabel = is_string($wind['direction_label'] ?? null) ? $wind['direction_label'] : null;
            $windSpeedKmh = isset($wind['speed_kmh']) ? (float) $wind['speed_kmh'] : null;
        }

        $officialLevels = $this->fetchOfficialVolcanoLevels();
        $apiConnected = $officialLevels !== null;

        /** @var array<int, array{slug: string, name: string, region: string, latitude: float, longitude: float}> $volcanoes */
        $volcanoes = config('magma.volcano_coordinates', []);
        $computed = [];

        foreach ($volcanoes as $volcano) {
            $distanceKm = round($this->haversineKm($userLat, $userLon, $volcano['latitude'], $volcano['longitude']), 1);
            $bearingToUserDeg = $this->bearingDegrees($volcano['latitude'], $volcano['longitude'], $userLat, $userLon);
            $ashAssessment = $this->assessAshWindDirection($bearingToUserDeg, $windDirDeg, $distanceKm);

            $officialStatus = $officialLevels[$volcano['slug']] ?? null;

            $computed[] = [
                'slug' => $volcano['slug'],
                'name' => $volcano['name'],
                'region' => $volcano['region'],
                'latitude' => $volcano['latitude'],
                'longitude' => $volcano['longitude'],
                'distance_km' => $distanceKm,
                'bearing_to_user_deg' => $bearingToUserDeg,
                'official_status' => $officialStatus,
                'ash_wind' => $ashAssessment,
            ];
        }

        usort($computed, static fn (array $a, array $b): int => $a['distance_km'] <=> $b['distance_km']);

        $selected = $computed[0] ?? null;
        if ($focusSlug !== null && $focusSlug !== '') {
            foreach ($computed as $item) {
                if ($item['slug'] === $focusSlug) {
                    $selected = $item;
                    break;
                }
            }
        }

        /** @var array{source: string, official_url: string, disclaimer: string} $attribution */
        $attribution = config('magma.attribution');

        return [
            'available' => true,
            'api_connected' => $apiConnected,
            'location' => [
                'name' => $locationName,
                'latitude' => round($userLat, 4),
                'longitude' => round($userLon, 4),
            ],
            'wind' => [
                'speed_kmh' => $windSpeedKmh,
                'direction_deg' => $windDirDeg,
                'direction_label' => $windDirLabel,
            ],
            'selected_volcano' => $selected,
            'nearby_volcanoes' => array_slice($computed, 0, 5),
            'all_volcanoes' => array_map(
                static fn (array $v): array => [
                    'slug' => $v['slug'],
                    'name' => $v['name'],
                    'region' => $v['region'],
                    'distance_km' => $v['distance_km'],
                ],
                $computed
            ),
            'attribution' => [
                'source' => $attribution['source'],
                'official_url' => $attribution['official_url'],
                'disclaimer' => $attribution['disclaimer'],
                'updated_at' => now()->toIso8601String(),
                'is_cached' => false,
            ],
        ];
    }

    /**
     * Fetch official MAGMA volcano statuses when API credentials are configured.
     *
     * @return array<string, string>|null
     */
    private function fetchOfficialVolcanoLevels(): ?array
    {
        $token = $this->getAccessToken();
        if ($token === null) {
            return null;
        }

        $ttlSeconds = (int) config('magma.cache_ttl_seconds', 120);

        /** @var array<string, string>|null $levels */
        $levels = Cache::remember('magma_official_volcano_levels', now()->addSeconds($ttlSeconds), function () use ($token): ?array {
            $baseUrl = (string) config('magma.base_url', 'https://magma.esdm.go.id/api');

            try {
                $response = Http::timeout(6)
                    ->withToken($token)
                    ->acceptJson()
                    ->get("{$baseUrl}/v1/var/gunung-api");

                if (! $response->successful()) {
                    return null;
                }

                /** @var mixed $rows */
                $rows = $response->json('data') ?? $response->json();
                if (! is_array($rows)) {
                    return null;
                }

                $map = [];
                foreach ($rows as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $slug = $row['slug'] ?? $row['ga_code'] ?? null;
                    $level = $row['status'] ?? $row['level'] ?? null;
                    if (is_string($slug) && is_string($level)) {
                        $map[strtolower($slug)] = $level;
                    }
                }

                return $map;
            } catch (Throwable) {
                return null;
            }
        });

        return $levels;
    }

    /**
     * Calculate Haversine distance in kilometers between two coordinates.
     */
    public function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($dLon / 2) ** 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusKm * $c;
    }

    /**
     * Calculate initial bearing in degrees (0-359) from origin point to target point.
     */
    public function bearingDegrees(float $fromLat, float $fromLon, float $toLat, float $toLon): int
    {
        $phi1 = deg2rad($fromLat);
        $phi2 = deg2rad($toLat);
        $dLambda = deg2rad($toLon - $fromLon);

        $y = sin($dLambda) * cos($phi2);
        $x = cos($phi1) * sin($phi2) - sin($phi1) * cos($phi2) * cos($dLambda);

        $bearing = (int) round(rad2deg(atan2($y, $x)));

        return ($bearing % 360 + 360) % 360;
    }

    /**
     * Compare meteorological wind direction (blowing FROM windDirDeg, so moving TOWARD windDirDeg + 180)
     * with the bearing from volcano to user.
     *
     * @return array{status: string, downwind: bool, label: string, description: string}
     */
    private function assessAshWindDirection(int $bearingToUserDeg, ?int $windFromDeg, float $distanceKm): array
    {
        if ($windFromDeg === null) {
            return [
                'status' => 'unknown',
                'downwind' => false,
                'label' => 'Menunggu Data Angin',
                'description' => 'Arah sebaran abu belum dapat dihitung karena data angin belum tersedia.',
            ];
        }

        // Meteorological wind direction is where wind comes FROM; particles travel +180 degrees.
        $windTowardDeg = ($windFromDeg + 180) % 360;
        $diff = abs($windTowardDeg - $bearingToUserDeg);
        $angularDelta = min($diff, 360 - $diff);

        $downwind = $angularDelta <= 45;

        if ($downwind && $distanceKm <= 80.0) {
            return [
                'status' => 'downwind',
                'downwind' => true,
                'label' => 'Searah Angin dari Kawah',
                'description' => 'Arah angin saat ini bertiup menuju wilayah Anda. Siapkan masker & tutup sumber air bila terjadi hujan abu.',
            ];
        }

        if ($downwind) {
            return [
                'status' => 'downwind_far',
                'downwind' => true,
                'label' => 'Searah Angin (Jarak Jauh)',
                'description' => 'Angin mengarah ke wilayah Anda namun jarak cukup jauh (>80 km). Tetap pantau informasi abu vulkanik.',
            ];
        }

        return [
            'status' => 'crosswind',
            'downwind' => false,
            'label' => 'Tidak Searah Angin',
            'description' => 'Angin saat ini tidak bertiup langsung dari kawah menuju lokasi Anda.',
        ];
    }
}
