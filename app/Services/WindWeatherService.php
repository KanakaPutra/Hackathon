<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class WindWeatherService
{
    /**
     * Resolve user coordinates from client IP address using ip-api.com.
     *
     * @return array{latitude: float, longitude: float, location_name: string}|null
     */
    public function resolveCoordinatesFromIp(?string $ip): ?array
    {
        $isLocal = $ip === null || $ip === '' || ! filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        $cacheKey = 'wind_ip_geo_'.($isLocal ? 'self' : md5((string) $ip));

        /** @var array{latitude: float, longitude: float, location_name: string}|null $resolved */
        $resolved = Cache::remember($cacheKey, now()->addMinutes(15), function () use ($ip, $isLocal): ?array {
            $endpoint = $isLocal
                ? 'http://ip-api.com/json/?fields=status,country,city,regionName,lat,lon'
                : "http://ip-api.com/json/{$ip}?fields=status,country,city,regionName,lat,lon";

            try {
                $response = Http::timeout(4)->acceptJson()->get($endpoint);
                if (! $response->successful()) {
                    return null;
                }

                /** @var mixed $data */
                $data = $response->json();
                if (! is_array($data) || ($data['status'] ?? null) !== 'success') {
                    return null;
                }

                $lat = $data['lat'] ?? null;
                $lon = $data['lon'] ?? null;
                if (! is_numeric($lat) || ! is_numeric($lon)) {
                    return null;
                }

                $parts = array_values(array_filter([
                    is_string($data['city'] ?? null) ? trim($data['city']) : null,
                    is_string($data['regionName'] ?? null) ? trim($data['regionName']) : null,
                    is_string($data['country'] ?? null) ? trim($data['country']) : null,
                ], static fn (?string $part): bool => $part !== null && $part !== ''));

                return [
                    'latitude' => (float) $lat,
                    'longitude' => (float) $lon,
                    'location_name' => $parts !== [] ? implode(', ', array_slice($parts, 0, 2)) : 'Lokasi Terdeteksi',
                ];
            } catch (Throwable) {
                return null;
            }
        });

        return $resolved;
    }

    /**
     * Reverse geocode latitude/longitude to a human-readable city/region name.
     */
    public function reverseGeocode(float $latitude, float $longitude): string
    {
        $latKey = number_format($latitude, 2, '.', '');
        $lonKey = number_format($longitude, 2, '.', '');

        /** @var string $name */
        $name = Cache::remember("wind_revgeo_{$latKey}_{$lonKey}", now()->addHours(6), function () use ($latitude, $longitude): string {
            try {
                $response = Http::timeout(4)->acceptJson()->get('https://api.bigdatacloud.net/data/reverse-geocode-client', [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'localityLanguage' => 'id',
                ]);

                if (! $response->successful()) {
                    return $this->formatCoordinateLabel($latitude, $longitude);
                }

                /** @var mixed $data */
                $data = $response->json();
                if (! is_array($data)) {
                    return $this->formatCoordinateLabel($latitude, $longitude);
                }

                $locality = is_string($data['locality'] ?? null) ? trim($data['locality']) : '';
                $city = is_string($data['city'] ?? null) ? trim($data['city']) : '';
                $region = is_string($data['principalSubdivision'] ?? null) ? trim($data['principalSubdivision']) : '';
                $country = is_string($data['countryName'] ?? null) ? trim($data['countryName']) : '';

                $primary = $city !== '' ? $city : $locality;
                $secondary = $region !== '' && $region !== $primary ? $region : $country;

                $parts = array_values(array_filter([$primary, $secondary], static fn (string $v): bool => $v !== ''));

                return $parts !== [] ? implode(', ', $parts) : $this->formatCoordinateLabel($latitude, $longitude);
            } catch (Throwable) {
                return $this->formatCoordinateLabel($latitude, $longitude);
            }
        });

        return $name;
    }

    /**
     * Search locations via Open-Meteo Geocoding API.
     *
     * @return list<array{name: string, label: string, latitude: float, longitude: float}>
     */
    public function searchLocations(string $query): array
    {
        $trimmed = trim($query);
        if ($trimmed === '') {
            return [];
        }

        try {
            $response = Http::timeout(5)->acceptJson()->get('https://geocoding-api.open-meteo.com/v1/search', [
                'name' => $trimmed,
                'count' => 5,
                'language' => 'id',
                'format' => 'json',
            ]);

            if (! $response->successful()) {
                return [];
            }

            /** @var mixed $results */
            $results = $response->json('results');
            if (! is_array($results)) {
                return [];
            }

            $locations = [];
            foreach ($results as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $name = $item['name'] ?? null;
                $lat = $item['latitude'] ?? null;
                $lon = $item['longitude'] ?? null;
                if (! is_string($name) || ! is_numeric($lat) || ! is_numeric($lon)) {
                    continue;
                }

                $admin1 = is_string($item['admin1'] ?? null) ? trim($item['admin1']) : '';
                $country = is_string($item['country'] ?? null) ? trim($item['country']) : '';
                $labelParts = array_values(array_filter([$name, $admin1, $country], static fn (string $v): bool => $v !== ''));

                $locations[] = [
                    'name' => $name,
                    'label' => implode(', ', array_unique($labelParts)),
                    'latitude' => (float) $lat,
                    'longitude' => (float) $lon,
                ];
            }

            return $locations;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Fetch live wind status for the given coordinates or fallback IP location.
     *
     * @return array<string, mixed>
     */
    public function getWindStatus(
        ?float $latitude,
        ?float $longitude,
        ?string $clientIp = null,
        ?string $customLocationName = null
    ): array {
        $source = 'gps';
        $locationName = $customLocationName !== null && trim($customLocationName) !== ''
            ? trim($customLocationName)
            : null;

        if ($latitude === null || $longitude === null) {
            $source = 'ip';
            $ipGeo = $this->resolveCoordinatesFromIp($clientIp);
            if ($ipGeo === null) {
                return [
                    'available' => false,
                    'message' => 'Lokasi belum tersedia. Izinkan akses GPS atau pilih kota secara manual.',
                ];
            }

            $latitude = $ipGeo['latitude'];
            $longitude = $ipGeo['longitude'];
            $locationName ??= $ipGeo['location_name'];
        } elseif ($customLocationName !== null && trim($customLocationName) !== '') {
            $source = 'manual';
        }

        $locationName ??= $this->reverseGeocode($latitude, $longitude);

        $latKey = number_format($latitude, 2, '.', '');
        $lonKey = number_format($longitude, 2, '.', '');

        /** @var array<string, mixed>|null $forecast */
        $forecast = Cache::remember("wind_forecast_{$latKey}_{$lonKey}", now()->addMinutes(5), function () use ($latitude, $longitude): ?array {
            try {
                $response = Http::timeout(6)->acceptJson()->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => 'wind_speed_10m,wind_direction_10m,wind_gusts_10m',
                    'hourly' => 'wind_speed_10m',
                    'wind_speed_unit' => 'kmh',
                    'timezone' => 'auto',
                    'past_hours' => 2,
                    'forecast_hours' => 1,
                ]);

                if (! $response->successful()) {
                    return null;
                }

                /** @var mixed $json */
                $json = $response->json();

                return is_array($json) ? $json : null;
            } catch (Throwable) {
                return null;
            }
        });

        if ($forecast === null || ! is_array($forecast['current'] ?? null)) {
            return [
                'available' => false,
                'message' => 'Gagal mengambil data angin real-time. Periksa koneksi internet Anda.',
            ];
        }

        /** @var array<string, mixed> $current */
        $current = $forecast['current'];
        $speedKmh = round((float) ($current['wind_speed_10m'] ?? 0), 1);
        $gustsKmh = round((float) ($current['wind_gusts_10m'] ?? $speedKmh), 1);
        $directionDeg = ((int) round((float) ($current['wind_direction_10m'] ?? 0)) % 360 + 360) % 360;
        $speedMs = round($speedKmh / 3.6, 1);

        $previousHourKmh = $this->resolvePreviousHourSpeed($forecast, (string) ($current['time'] ?? ''));
        $changePercent = $this->calculateChangePercent($speedKmh, $previousHourKmh);

        return [
            'available' => true,
            'source' => $source,
            'location' => [
                'name' => $locationName,
                'latitude' => round($latitude, 4),
                'longitude' => round($longitude, 4),
            ],
            'wind' => [
                'speed_kmh' => $speedKmh,
                'speed_ms' => $speedMs,
                'gusts_kmh' => $gustsKmh,
                'direction_deg' => $directionDeg,
                'direction_label' => $this->degreesToCardinal($directionDeg),
                'previous_hour_kmh' => $previousHourKmh,
                'change_percent' => $changePercent,
            ],
            'mitigation' => $this->assessMitigation($speedKmh, $gustsKmh),
            'updated_at' => (string) ($current['time'] ?? now()->toIso8601String()),
            'timezone' => (string) ($forecast['timezone'] ?? 'UTC'),
        ];
    }

    /**
     * Extract the wind speed from the previous hour in the hourly series.
     *
     * @param  array<string, mixed>  $forecast
     */
    private function resolvePreviousHourSpeed(array $forecast, string $currentTime): ?float
    {
        if (! is_array($forecast['hourly'] ?? null)) {
            return null;
        }

        /** @var array<string, mixed> $hourly */
        $hourly = $forecast['hourly'];
        $times = $hourly['time'] ?? null;
        $speeds = $hourly['wind_speed_10m'] ?? null;

        if (! is_array($times) || ! is_array($speeds) || $speeds === []) {
            return null;
        }

        $currentHourPrefix = strlen($currentTime) >= 13 ? substr($currentTime, 0, 13) : '';
        $matchedIndex = null;

        if ($currentHourPrefix !== '') {
            foreach ($times as $idx => $time) {
                if (is_string($time) && str_starts_with($time, $currentHourPrefix)) {
                    $matchedIndex = (int) $idx;
                    break;
                }
            }
        }

        if ($matchedIndex !== null && $matchedIndex > 0 && is_numeric($speeds[$matchedIndex - 1] ?? null)) {
            return round((float) $speeds[$matchedIndex - 1], 1);
        }

        if (count($speeds) >= 2 && is_numeric($speeds[count($speeds) - 2] ?? null)) {
            return round((float) $speeds[count($speeds) - 2], 1);
        }

        return null;
    }

    private function calculateChangePercent(float $current, ?float $previous): int
    {
        if ($previous === null) {
            return 0;
        }

        if ($previous <= 0.0) {
            return $current > 0.0 ? 100 : 0;
        }

        return (int) round((($current - $previous) / $previous) * 100);
    }

    private function degreesToCardinal(int $degrees): string
    {
        $directions = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'];
        $index = (int) round($degrees / 45) % 8;

        return $directions[$index];
    }

    /**
     * Evaluate disaster mitigation wind alert level based on wind speed and gusts.
     *
     * @return array{level: string, title: string, message: string}
     */
    private function assessMitigation(float $speedKmh, float $gustsKmh): array
    {
        $effectiveSpeed = max($speedKmh, $gustsKmh * 0.8);

        if ($effectiveSpeed >= 50.0 || $gustsKmh >= 65.0) {
            return [
                'level' => 'danger',
                'title' => 'Siaga Bahaya Angin',
                'message' => 'Siaga Bahaya! Angin kencang ekstrem berpotensi merusak, segera berlindung di tempat aman.',
            ];
        }

        if ($effectiveSpeed >= 30.0 || $gustsKmh >= 40.0) {
            return [
                'level' => 'warning',
                'title' => 'Waspada Angin Kencang',
                'message' => 'Waspada Angin Kencang! Amankan barang di luar ruangan dan hindari area pohon rapuh.',
            ];
        }

        if ($effectiveSpeed >= 15.0) {
            return [
                'level' => 'moderate',
                'title' => 'Angin Sedang',
                'message' => 'Angin Sedang. Pantau perubahan cuaca bila beraktivitas di area terbuka atau perairan.',
            ];
        }

        return [
            'level' => 'safe',
            'title' => 'Kondisi Aman',
            'message' => 'Kondisi Aman! Angin stabil & membantu sirkulasi udara di sekitar Anda.',
        ];
    }

    private function formatCoordinateLabel(float $latitude, float $longitude): string
    {
        return number_format($latitude, 2, '.', '').', '.number_format($longitude, 2, '.', '');
    }
}
