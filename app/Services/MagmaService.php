<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\VolcanoProximityAlert;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class MagmaService
{
    private const TOKEN_CACHE_KEY = 'magma_api_bearer_token';

    private const LOGIN_COOLDOWN_KEY = 'magma_api_login_cooldown';

    private const LOGIN_LOCK_KEY = 'magma_api_login_lock';

    /**
     * @var array{by_code: array<string, array<string, mixed>>, by_name: array<string, array<string, mixed>>}|null
     */
    private ?array $volcanoMetaIndex = null;

    public function __construct(private readonly WindWeatherService $windWeatherService) {}

    public function hasCredentials(): bool
    {
        $appId = config('magma.app_id');
        $secret = config('magma.secret_key');

        return is_string($appId) && $appId !== '' && is_string($secret) && $secret !== '';
    }

    /**
     * Authenticate against official MAGMA Open API v2 from backend only and persist bearer token.
     * Official endpoint: POST {{url}}/api/login/stakeholder?app_id=...&secret_key=...
     * Rate limit: max 1 successful login per hour per app_id. Token remains valid until expired_at.
     */
    public function getAccessToken(): ?string
    {
        if (! $this->hasCredentials()) {
            return null;
        }

        /** @var mixed $cachedToken */
        $cachedToken = Cache::get(self::TOKEN_CACHE_KEY);
        if (is_string($cachedToken) && $cachedToken !== '') {
            return $cachedToken;
        }

        $persistedToken = $this->readPersistedToken();
        if ($persistedToken !== null) {
            Cache::put(self::TOKEN_CACHE_KEY, $persistedToken['token'], $persistedToken['expires_at']);

            return $persistedToken['token'];
        }

        if (Cache::has(self::LOGIN_COOLDOWN_KEY)) {
            return null;
        }

        $lock = Cache::lock(self::LOGIN_LOCK_KEY, 15);
        if (! $lock->get()) {
            /** @var mixed $tokenAfterWait */
            $tokenAfterWait = Cache::get(self::TOKEN_CACHE_KEY);

            return is_string($tokenAfterWait) && $tokenAfterWait !== '' ? $tokenAfterWait : null;
        }

        try {
            /** @var mixed $recheckedToken */
            $recheckedToken = Cache::get(self::TOKEN_CACHE_KEY);
            if (is_string($recheckedToken) && $recheckedToken !== '') {
                return $recheckedToken;
            }

            $baseUrl = $this->baseUrl();
            $query = http_build_query([
                'app_id' => (string) config('magma.app_id'),
                'secret_key' => (string) config('magma.secret_key'),
            ]);

            $response = Http::timeout(10)
                ->acceptJson()
                ->post("{$baseUrl}/api/login/stakeholder?{$query}");

            if ($response->status() === 429) {
                $retryAfterHeader = $response->header('Retry-After');
                $retryAfter = is_numeric($retryAfterHeader) ? max(60, (int) $retryAfterHeader) : 3600;
                Cache::put(self::LOGIN_COOLDOWN_KEY, true, now()->addSeconds($retryAfter));

                return null;
            }

            if (! $response->successful()) {
                Cache::put(self::LOGIN_COOLDOWN_KEY, true, now()->addMinutes(5));

                return null;
            }

            /** @var mixed $token */
            $token = $response->json('token')
                ?? $response->json('access_token')
                ?? $response->json('data.token');

            if (! is_string($token) || $token === '') {
                Cache::put(self::LOGIN_COOLDOWN_KEY, true, now()->addMinutes(5));

                return null;
            }

            $expiresAt = $this->resolveTokenExpiry($response->json('expired_at'));

            Cache::put(self::TOKEN_CACHE_KEY, $token, $expiresAt);
            Cache::put(self::LOGIN_COOLDOWN_KEY, true, now()->addMinutes(60));
            $this->persistToken($token, $expiresAt);

            return $token;
        } catch (Throwable) {
            Cache::put(self::LOGIN_COOLDOWN_KEY, true, now()->addMinutes(5));

            return null;
        } finally {
            $lock->release();
        }
    }

    /**
     * Compute nearest monitored volcanoes, PVMBG 4-level summary, ash-wind trajectory, and attribution.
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

        $officialVolcanoes = $this->fetchOfficialVolcanoes();
        $apiConnected = $officialVolcanoes !== null && $officialVolcanoes !== [];

        $sourceVolcanoes = [];
        if ($apiConnected) {
            $sourceVolcanoes = $officialVolcanoes;
        } else {
            /** @var array<int, array{slug: string, name: string, region: string, latitude: float, longitude: float, elevation_m?: int}> $fallbackVolcanoes */
            $fallbackVolcanoes = config('magma.volcano_coordinates', []);
            foreach ($fallbackVolcanoes as $volcano) {
                $sourceVolcanoes[] = [
                    'slug' => $volcano['slug'],
                    'code' => strtoupper($volcano['slug']),
                    'name' => $volcano['name'],
                    'region' => $volcano['region'],
                    'latitude' => $volcano['latitude'],
                    'longitude' => $volcano['longitude'],
                    'elevation_m' => $volcano['elevation_m'] ?? null,
                    'official_status' => null,
                    'level_number' => null,
                    'recommendation' => null,
                    'visual_summary' => null,
                    'photo_url' => null,
                    'report_date' => null,
                    'has_vona' => false,
                ];
            }
        }

        $computed = [];
        $levelCounts = [4 => 0, 3 => 0, 2 => 0, 1 => 0];

        foreach ($sourceVolcanoes as $volcano) {
            $distanceKm = round($this->haversineKm($userLat, $userLon, $volcano['latitude'], $volcano['longitude']), 1);
            $bearingToUserDeg = $this->bearingDegrees($volcano['latitude'], $volcano['longitude'], $userLat, $userLon);
            $ashAssessment = $this->assessAshWindDirection($bearingToUserDeg, $windDirDeg, $distanceKm);

            $levelNumber = $volcano['level_number'];
            if ($levelNumber !== null && isset($levelCounts[$levelNumber])) {
                $levelCounts[$levelNumber]++;
            }

            $computed[] = [
                'slug' => $volcano['slug'],
                'code' => $volcano['code'],
                'name' => $volcano['name'],
                'region' => $volcano['region'],
                'latitude' => $volcano['latitude'],
                'longitude' => $volcano['longitude'],
                'elevation_m' => $volcano['elevation_m'],
                'distance_km' => $distanceKm,
                'bearing_to_user_deg' => $bearingToUserDeg,
                'official_status' => $volcano['official_status'],
                'level_number' => $levelNumber,
                'recommendation' => $volcano['recommendation'],
                'visual_summary' => $volcano['visual_summary'],
                'photo_url' => $volcano['photo_url'],
                'report_date' => $volcano['report_date'],
                'has_vona' => $volcano['has_vona'],
                'ash_wind' => $ashAssessment,
                'hazard_zones' => $this->extractHazardZones($volcano['recommendation'], $levelNumber),
            ];
        }

        usort($computed, static fn (array $a, array $b): int => $a['distance_km'] <=> $b['distance_km']);

        $selected = $computed[0] ?? null;
        if ($focusSlug !== null && $focusSlug !== '') {
            $needle = strtolower(trim($focusSlug));
            foreach ($computed as $item) {
                if (
                    $item['slug'] === $needle
                    || strtolower($item['code']) === $needle
                    || strtolower($item['name']) === $needle
                ) {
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
            'level_summary' => [
                'level_4' => $apiConnected ? $levelCounts[4] : null,
                'level_3' => $apiConnected ? $levelCounts[3] : null,
                'level_2' => $apiConnected ? $levelCounts[2] : null,
                'level_1' => $apiConnected ? $levelCounts[1] : null,
                'total_monitored' => count($computed),
            ],
            'selected_volcano' => $selected,
            'nearby_volcanoes' => array_slice($computed, 0, 5),
            'all_volcanoes' => $computed,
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
     * Evaluate whether the user's location falls inside the danger radius of an official
     * Level III (Siaga) or Level IV (Awas) volcano, and dispatch a rate-limited email alert.
     *
     * @param  array<string, mixed>  $overview
     * @return array<string, mixed>
     */
    public function evaluateDangerZoneAlert(array $overview, ?User $user = null): array
    {
        $radiusKm = (float) config('magma.alert_radius_km', 15.0);
        $minLevel = (int) config('magma.alert_min_level', 3);
        $cooldownMinutes = (int) config('magma.alert_cooldown_minutes', 360);

        $allVolcanoes = is_array($overview['all_volcanoes'] ?? null) ? $overview['all_volcanoes'] : [];
        $threats = [];

        foreach ($allVolcanoes as $volcano) {
            if (! is_array($volcano)) {
                continue;
            }

            $level = $volcano['level_number'] ?? null;
            $distance = $volcano['distance_km'] ?? null;
            $officialStatus = $volcano['official_status'] ?? null;

            if (
                ! is_int($level)
                || $level < $minLevel
                || ! is_numeric($distance)
                || (float) $distance > $radiusKm
                || ! is_string($officialStatus)
                || $officialStatus === ''
            ) {
                continue;
            }

            $threats[] = $volcano;
        }

        if ($threats === []) {
            return [
                'in_danger_radius' => false,
                'radius_km' => $radiusKm,
                'min_level' => $minLevel,
                'volcano' => null,
                'email_notified' => false,
                'email_status' => 'not_in_radius',
            ];
        }

        usort($threats, static function (array $a, array $b): int {
            $levelDiff = ((int) $b['level_number']) <=> ((int) $a['level_number']);
            if ($levelDiff !== 0) {
                return $levelDiff;
            }

            return ((float) $a['distance_km']) <=> ((float) $b['distance_km']);
        });

        $topThreat = $threats[0];
        $code = is_string($topThreat['code'] ?? null) ? strtoupper($topThreat['code']) : strtoupper((string) ($topThreat['slug'] ?? 'GA'));
        $name = is_string($topThreat['name'] ?? null) ? $topThreat['name'] : 'Gunung Api';
        $region = is_string($topThreat['region'] ?? null) ? $topThreat['region'] : 'Indonesia';
        $distanceKm = round((float) $topThreat['distance_km'], 1);
        $officialStatus = (string) $topThreat['official_status'];
        $levelNumber = (int) $topThreat['level_number'];
        $ashWind = is_array($topThreat['ash_wind'] ?? null) ? $topThreat['ash_wind'] : [];
        $attribution = is_array($overview['attribution'] ?? null) ? $overview['attribution'] : [];
        $updatedAt = is_string($attribution['updated_at'] ?? null) ? $attribution['updated_at'] : now()->toIso8601String();

        $threatSummary = [
            'code' => $code,
            'slug' => is_string($topThreat['slug'] ?? null) ? $topThreat['slug'] : strtolower($code),
            'name' => $name,
            'region' => $region,
            'distance_km' => $distanceKm,
            'official_status' => $officialStatus,
            'level_number' => $levelNumber,
        ];

        if ($user === null || $user->email === '') {
            return [
                'in_danger_radius' => true,
                'radius_km' => $radiusKm,
                'min_level' => $minLevel,
                'volcano' => $threatSummary,
                'email_notified' => false,
                'email_status' => 'login_required',
            ];
        }

        $cooldownKey = sprintf('magma_volcano_email_alert_%d_%s', $user->id, strtolower($code));
        if (Cache::has($cooldownKey)) {
            return [
                'in_danger_radius' => true,
                'radius_km' => $radiusKm,
                'min_level' => $minLevel,
                'volcano' => $threatSummary,
                'email_notified' => false,
                'email_status' => 'cooldown',
            ];
        }

        $locationMeta = is_array($overview['location'] ?? null) ? $overview['location'] : [];
        $userLat = is_numeric($locationMeta['latitude'] ?? null) ? (float) $locationMeta['latitude'] : null;
        $userLon = is_numeric($locationMeta['longitude'] ?? null) ? (float) $locationMeta['longitude'] : null;
        $userLocationName = is_string($locationMeta['name'] ?? null) ? $locationMeta['name'] : 'Lokasi Anda';
        $volcanoLat = is_numeric($topThreat['latitude'] ?? null) ? (float) $topThreat['latitude'] : null;
        $volcanoLon = is_numeric($topThreat['longitude'] ?? null) ? (float) $topThreat['longitude'] : null;
        $bearingToUser = is_numeric($topThreat['bearing_to_user_deg'] ?? null) ? (float) $topThreat['bearing_to_user_deg'] : null;
        $hazardZones = is_array($topThreat['hazard_zones'] ?? null)
            ? $topThreat['hazard_zones']
            : $this->extractHazardZones(
                is_string($topThreat['recommendation'] ?? null) ? $topThreat['recommendation'] : null,
                $levelNumber
            );

        try {
            $user->notify(new VolcanoProximityAlert([
                'code' => $code,
                'name' => $name,
                'region' => $region,
                'distance_km' => $distanceKm,
                'official_status' => $officialStatus,
                'level_number' => $levelNumber,
                'radius_km' => $radiusKm,
                'volcano_latitude' => $volcanoLat,
                'volcano_longitude' => $volcanoLon,
                'user_latitude' => $userLat,
                'user_longitude' => $userLon,
                'user_location_name' => $userLocationName,
                'bearing_to_user_deg' => $bearingToUser,
                'hazard_zones' => $hazardZones,
                'ash_wind_label' => is_string($ashWind['label'] ?? null) ? $ashWind['label'] : null,
                'ash_wind_description' => is_string($ashWind['description'] ?? null) ? $ashWind['description'] : null,
                'recommendation' => is_string($topThreat['recommendation'] ?? null) ? $topThreat['recommendation'] : null,
                'updated_at' => $updatedAt,
            ]));

            Cache::put($cooldownKey, now()->toIso8601String(), now()->addMinutes($cooldownMinutes));

            return [
                'in_danger_radius' => true,
                'radius_km' => $radiusKm,
                'min_level' => $minLevel,
                'volcano' => $threatSummary,
                'email_notified' => true,
                'email_status' => 'sent',
            ];
        } catch (Throwable $exception) {
            Log::warning('Failed sending volcano proximity email alert.', [
                'user_id' => $user->id,
                'volcano' => $code,
                'error' => $exception->getMessage(),
            ]);

            return [
                'in_danger_radius' => true,
                'radius_km' => $radiusKm,
                'min_level' => $minLevel,
                'volcano' => $threatSummary,
                'email_notified' => false,
                'email_status' => 'failed',
            ];
        }
    }

    /**
     * Fetch detailed official info for a single volcano: latest VAR photo/visual/recommendation
     * and latest eruption record from VEN (/api/v2/volcano/ven/filter?code={CODE}).
     *
     * @return array<string, mixed>
     */
    public function getVolcanoDetail(string $code): array
    {
        $normalizedCode = strtoupper(trim($code));
        $cacheKey = 'magma_v2_volcano_detail_'.strtolower($normalizedCode);

        /** @var mixed $cached */
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $varResp = $this->fetchAuthenticatedJson(
            '/api/v2/volcano/var/'.rawurlencode($normalizedCode),
            'magma_v2_var_single_'.strtolower($normalizedCode)
        );
        $venResp = $this->fetchAuthenticatedJson(
            '/api/v2/volcano/ven/filter?code='.rawurlencode($normalizedCode),
            'magma_v2_ven_filter_'.strtolower($normalizedCode)
        );

        $photoUrl = null;
        $photoSource = null;
        $visualSummary = null;
        $recommendation = null;
        $reportDate = null;
        $officialStatus = null;
        $levelNumber = null;

        if (is_array($varResp) && is_array($varResp['data'] ?? null) && isset($varResp['data'][0]) && is_array($varResp['data'][0])) {
            $latestVar = $varResp['data'][0];
            $ga = is_array($latestVar['gunung_api'] ?? null) ? $latestVar['gunung_api'] : [];
            $lap = is_array($latestVar['laporan_terakhir'] ?? null) ? $latestVar['laporan_terakhir'] : [];
            $vis = is_array($lap['visual'] ?? null) ? $lap['visual'] : [];

            $rawStatus = $ga['status'] ?? null;
            $levelNumber = is_int($rawStatus) || is_string($rawStatus)
                ? $this->parseOfficialLevelNumber($rawStatus)
                : (is_numeric($rawStatus) ? $this->parseOfficialLevelNumber((int) $rawStatus) : null);
            $officialStatus = $this->levelNumberToOfficialLabel($levelNumber);

            if (is_string($vis['foto'] ?? null) && trim($vis['foto']) !== '') {
                $photoUrl = trim($vis['foto']);
                $photoSource = 'Foto Visual VAR PVMBG';
            }
            if (is_string($vis['deskripsi'] ?? null) && trim($vis['deskripsi']) !== '') {
                $visualSummary = trim($vis['deskripsi']);
            }
            if (is_string($lap['rekomendasi'] ?? null) && trim($lap['rekomendasi']) !== '') {
                $recommendation = trim($lap['rekomendasi']);
            }
            if (is_string($lap['tanggal'] ?? null) && trim($lap['tanggal']) !== '') {
                $reportDate = trim($lap['tanggal']);
            }
        }

        $lastEruption = null;
        if (is_array($venResp) && is_array($venResp['data'] ?? null) && isset($venResp['data'][0]) && is_array($venResp['data'][0])) {
            $ven = $venResp['data'][0];
            $desc = is_array($ven['deskripsi'] ?? null) ? $ven['deskripsi'] : [];
            $localDate = is_string($ven['local_date'] ?? null) ? trim($ven['local_date']) : '';
            $localTime = is_string($ven['local_time'] ?? null) ? trim($ven['local_time']) : '';
            $timeZone = is_string($ven['time_zone'] ?? null) ? trim($ven['time_zone']) : '';
            $isoDatetime = is_string($ven['iso_datetime'] ?? null) ? trim($ven['iso_datetime']) : null;
            $venPhoto = is_string($ven['foto'] ?? null) && trim($ven['foto']) !== '' ? trim($ven['foto']) : null;

            if ($photoUrl === null && $venPhoto !== null) {
                $photoUrl = $venPhoto;
                $photoSource = 'Foto Erupsi VEN PVMBG';
            }

            $relativeLabel = $this->formatRelativeEruptionAge($isoDatetime, $localDate);

            $lastEruption = [
                'date' => $localDate !== '' ? $localDate : null,
                'time' => $localTime !== '' ? $localTime : null,
                'time_zone' => $timeZone !== '' ? $timeZone : null,
                'display_datetime' => trim(implode(' ', array_filter([$localDate, $localTime, $timeZone]))),
                'iso_datetime' => $isoDatetime,
                'relative_label' => $relativeLabel,
                'activity_level' => is_string($ven['tingkat_aktivitas'] ?? null) ? trim($ven['tingkat_aktivitas']) : null,
                'visual_summary' => is_string($desc['visual'] ?? null) ? trim($desc['visual']) : null,
                'photo_url' => $venPhoto,
            ];
        }

        $meta = $this->resolveVolcanoMeta($normalizedCode, null);

        $resolvedRecommendation = $recommendation ?? ($meta['recommendation'] ?? null);
        $resolvedLevel = $levelNumber ?? ($meta['level_number'] ?? null);

        $result = [
            'available' => $varResp !== null || $venResp !== null || $meta !== null,
            'code' => $normalizedCode,
            'name' => $meta['name'] ?? null,
            'region' => $meta['region'] ?? null,
            'elevation_m' => $meta['elevation_m'] ?? null,
            'latitude' => $meta['latitude'] ?? null,
            'longitude' => $meta['longitude'] ?? null,
            'official_status' => $officialStatus ?? ($meta['official_status'] ?? null),
            'level_number' => $resolvedLevel,
            'photo_url' => $photoUrl ?? ($meta['photo_url'] ?? null),
            'photo_source' => $photoSource ?? (($meta['photo_url'] ?? null) !== null ? 'Foto Visual VAR PVMBG' : null),
            'visual_summary' => $visualSummary ?? ($meta['visual_summary'] ?? null),
            'recommendation' => $resolvedRecommendation,
            'hazard_zones' => $this->extractHazardZones($resolvedRecommendation, $resolvedLevel),
            'report_date' => $reportDate ?? ($meta['report_date'] ?? null),
            'last_eruption' => $lastEruption,
            'updated_at' => now()->toIso8601String(),
        ];

        if ($result['available']) {
            $ttlSeconds = max(120, (int) config('magma.cache_ttl_seconds', 120));
            Cache::put($cacheKey, $result, now()->addSeconds($ttlSeconds));
        }

        return $result;
    }

    /**
     * Extract official volcano exclusion, caution, and safe radii (in km) from PVMBG MAGMA
     * recommendation text, falling back to standard PVMBG level guidelines when no numeric
     * radius is explicitly stated.
     *
     * @return array{danger_km: float, caution_km: float, safe_beyond_km: float, source: string, source_label: string}
     */
    public function extractHazardZones(?string $recommendation, ?int $levelNumber): array
    {
        $radiiKm = [];

        if (is_string($recommendation) && trim($recommendation) !== '') {
            $text = strtolower($recommendation);

            if (preg_match_all('/(?:radius|jarak|sektoral|sejauh|hingga|sampai|dalam|zona|perluasan)[^0-9]{0,24}(\d+(?:[.,]\d+)?)(?:\s*(?:-|s\.?\/?d\.?|hingga|sampai)\s*(\d+(?:[.,]\d+)?))?\s*(km|kilometer|m\b|meter)/i', $text, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $unit = strtolower($match[3]);
                    $isMeter = $unit === 'm' || $unit === 'meter';
                    foreach ([$match[1], $match[2] ?? ''] as $rawNum) {
                        if ($rawNum === '') {
                            continue;
                        }
                        $val = (float) str_replace(',', '.', $rawNum);
                        if ($isMeter) {
                            $val /= 1000.0;
                        }
                        if ($val >= 0.3 && $val <= 30.0) {
                            $radiiKm[] = round($val, 1);
                        }
                    }
                }
            }
        }

        $radiiKm = array_values(array_unique($radiiKm));
        sort($radiiKm);

        $level = $levelNumber ?? 1;
        $bufferKm = $level >= 3 ? 3.0 : 2.0;

        if (count($radiiKm) > 0) {
            $dangerKm = $radiiKm[0];
            $maxMentioned = $radiiKm[count($radiiKm) - 1];
            $cautionKm = $maxMentioned > $dangerKm ? $maxMentioned : round($dangerKm + $bufferKm, 1);

            return [
                'danger_km' => $dangerKm,
                'caution_km' => $cautionKm,
                'safe_beyond_km' => $cautionKm,
                'source' => 'magma_rekomendasi',
                'source_label' => 'Rekomendasi Resmi MAGMA PVMBG',
            ];
        }

        $defaultDanger = match ($level) {
            4 => 7.0,
            3 => 5.0,
            2 => 2.5,
            default => 1.0,
        };
        $defaultCaution = round($defaultDanger + $bufferKm, 1);

        return [
            'danger_km' => $defaultDanger,
            'caution_km' => $defaultCaution,
            'safe_beyond_km' => $defaultCaution,
            'source' => 'standar_level_pvmbg',
            'source_label' => 'Estimasi Level Resmi PVMBG',
        ];
    }

    private function formatRelativeEruptionAge(?string $isoDatetime, string $localDate): ?string
    {
        $source = $isoDatetime !== null && $isoDatetime !== '' ? $isoDatetime : ($localDate !== '' ? $localDate : null);
        if ($source === null) {
            return null;
        }

        try {
            $eventTime = CarbonImmutable::parse($source);
            $now = CarbonImmutable::now();

            if ($eventTime->isFuture()) {
                return 'Baru saja';
            }

            $diffHours = (int) $eventTime->diffInHours($now);
            if ($diffHours < 1) {
                return 'Baru saja';
            }
            if ($diffHours < 24) {
                return "{$diffHours} jam lalu";
            }

            $diffDays = (int) $eventTime->diffInDays($now);
            if ($diffDays < 30) {
                return "{$diffDays} hari lalu";
            }

            $diffMonths = (int) $eventTime->diffInMonths($now);
            if ($diffMonths < 12) {
                return "{$diffMonths} bulan lalu";
            }

            $diffYears = (int) $eventTime->diffInYears($now);

            return "{$diffYears} tahun lalu";
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Fetch cached official data for the Gunung Api page sections.
     *
     * @return array{connected: bool, updated_at: string, items: array<int, array<string, mixed>>}
     */
    public function getVolcanoSectionData(string $section): array
    {
        $updatedAt = now()->toIso8601String();

        if ($section === 'Perubahan Tingkat Aktivitas') {
            $data = $this->fetchAuthenticatedJson('/api/v2/volcano/list/status-date', 'magma_v2_status_date');
            if (! is_array($data)) {
                return ['connected' => false, 'updated_at' => $updatedAt, 'items' => []];
            }

            /** @var array<int, mixed> $latest */
            $latest = is_array($data['latest'] ?? null) ? $data['latest'] : [];
            $items = [];
            foreach ($latest as $group) {
                if (! is_array($group)) {
                    continue;
                }
                $groupLevel = (int) ($group['level'] ?? 0);
                $groupStatus = is_string($group['status'] ?? null) ? $group['status'] : '';
                $rawVolcanoes = is_array($group['daftar_gunungapi'] ?? null) ? $group['daftar_gunungapi'] : [];
                $enrichedVolcanoes = [];

                foreach ($rawVolcanoes as $entry) {
                    $rawName = is_array($entry)
                        ? (is_string($entry['name'] ?? null) ? trim($entry['name']) : (is_string($entry['nama'] ?? null) ? trim($entry['nama']) : ''))
                        : trim((string) $entry);
                    if ($rawName === '') {
                        continue;
                    }
                    $rawCode = is_array($entry) && is_string($entry['code'] ?? null)
                        ? strtoupper(trim($entry['code']))
                        : (is_array($entry) && is_string($entry['ga_code'] ?? null) ? strtoupper(trim($entry['ga_code'])) : null);
                    $date = is_array($entry) && is_string($entry['date'] ?? null) ? trim($entry['date']) : null;
                    $meta = $this->resolveVolcanoMeta($rawCode, $rawName);

                    $enrichedVolcanoes[] = [
                        'code' => $rawCode ?? ($meta['code'] ?? ''),
                        'name' => $this->formatVolcanoName($rawName),
                        'date' => $date,
                        'status' => $groupStatus,
                        'level' => $groupLevel,
                        'region' => $meta['region'] ?? null,
                        'elevation_m' => $meta['elevation_m'] ?? null,
                        'latitude' => $meta['latitude'] ?? null,
                        'longitude' => $meta['longitude'] ?? null,
                    ];
                }

                $items[] = [
                    'level' => $groupLevel,
                    'status' => $groupStatus,
                    'count' => (int) ($group['jumlah'] ?? count($enrichedVolcanoes)),
                    'volcanoes' => $enrichedVolcanoes,
                ];
            }
            usort($items, static fn (array $a, array $b): int => $b['level'] <=> $a['level']);

            return ['connected' => true, 'updated_at' => $updatedAt, 'items' => $items];
        }

        if ($section === 'VEN (Laporan Erupsi)') {
            $data = $this->fetchAuthenticatedJson('/api/v2/volcano/ven?page=1', 'magma_v2_ven_page_1');
            if (! is_array($data)) {
                return ['connected' => false, 'updated_at' => $updatedAt, 'items' => []];
            }

            /** @var array<int, mixed> $rows */
            $rows = is_array($data['data'] ?? null) ? $data['data'] : [];
            $items = [];
            foreach (array_slice($rows, 0, 40) as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $desc = is_array($row['deskripsi'] ?? null) ? $row['deskripsi'] : [];
                $rawCode = is_string($row['code_ga'] ?? null) ? strtoupper(trim($row['code_ga'])) : '';
                $formattedName = $this->formatVolcanoName(is_string($row['nama_gunung_api'] ?? null) ? $row['nama_gunung_api'] : 'Gunung Api');
                $meta = $this->resolveVolcanoMeta($rawCode !== '' ? $rawCode : null, $formattedName);
                $items[] = [
                    'code' => $rawCode !== '' ? $rawCode : ($meta['code'] ?? ''),
                    'name' => $formattedName,
                    'region' => $meta['region'] ?? null,
                    'elevation_m' => $meta['elevation_m'] ?? null,
                    'latitude' => $meta['latitude'] ?? null,
                    'longitude' => $meta['longitude'] ?? null,
                    'status' => is_string($row['tingkat_aktivitas'] ?? null) ? $row['tingkat_aktivitas'] : '',
                    'datetime' => trim((is_string($row['local_datetime'] ?? null) ? $row['local_datetime'] : '').' '.(is_string($row['time_zone'] ?? null) ? $row['time_zone'] : '')),
                    'visual' => is_string($desc['visual'] ?? null) ? trim($desc['visual']) : '',
                    'recommendation' => is_string($row['rekomendasi'] ?? null) ? trim($row['rekomendasi']) : '',
                    'photo' => is_string($row['foto'] ?? null) ? $row['foto'] : null,
                ];
            }

            return ['connected' => true, 'updated_at' => $updatedAt, 'items' => $items];
        }

        if ($section === 'VONA (Industri Penerbangan)') {
            $data = $this->fetchAuthenticatedJson('/api/v2/volcano/vona', 'magma_v2_vona');
            if (! is_array($data)) {
                return ['connected' => false, 'updated_at' => $updatedAt, 'items' => []];
            }

            /** @var array<int, mixed> $rows */
            $rows = is_array($data['data'] ?? null) ? $data['data'] : [];
            $items = [];
            foreach (array_slice($rows, 0, 40) as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $rawCode = is_string($row['code_id'] ?? null) ? strtoupper(trim($row['code_id'])) : '';
                $formattedName = $this->formatVolcanoName(is_string($row['volcano'] ?? null) ? $row['volcano'] : 'Gunung Api');
                $meta = $this->resolveVolcanoMeta($rawCode !== '' ? $rawCode : null, $formattedName);
                $items[] = [
                    'code' => $rawCode !== '' ? $rawCode : ($meta['code'] ?? ''),
                    'name' => $formattedName,
                    'region' => $meta['region'] ?? null,
                    'elevation_m' => $meta['elevation_m'] ?? null,
                    'latitude' => $meta['latitude'] ?? null,
                    'longitude' => $meta['longitude'] ?? null,
                    'color_code' => is_string($row['cu_code'] ?? null) ? strtoupper($row['cu_code']) : 'UNKNOWN',
                    'issued' => is_string($row['issued'] ?? null) ? $row['issued'] : '',
                    'summary' => is_string($row['vas'] ?? null) ? trim($row['vas']) : '',
                    'notice_number' => is_string($row['noticenumber'] ?? null) ? $row['noticenumber'] : '',
                ];
            }

            return ['connected' => true, 'updated_at' => $updatedAt, 'items' => $items];
        }

        if ($section === 'Pengamatan Visual') {
            $data = $this->fetchAuthenticatedJson('/api/v2/volcano/visual', 'magma_v2_visual');
            if (! is_array($data)) {
                return ['connected' => false, 'updated_at' => $updatedAt, 'items' => []];
            }

            $nested = is_array($data['data'] ?? null) ? $data['data'] : [];
            /** @var array<int, mixed> $rows */
            $rows = is_array($nested['data'] ?? null) ? $nested['data'] : [];
            $items = [];
            foreach (array_slice($rows, 0, 40) as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $urls = is_array($row['urls'] ?? null) ? $row['urls'] : [];
                $firstUrl = isset($urls[0]) && is_string($urls[0]) ? $urls[0] : null;
                $formattedName = $this->formatVolcanoName(is_string($row['volcano_name'] ?? null) ? $row['volcano_name'] : 'Gunung Api');
                $meta = $this->resolveVolcanoMeta(null, $formattedName);
                $items[] = [
                    'code' => $meta['code'] ?? '',
                    'name' => $formattedName,
                    'region' => $meta['region'] ?? null,
                    'elevation_m' => $meta['elevation_m'] ?? null,
                    'latitude' => $meta['latitude'] ?? null,
                    'longitude' => $meta['longitude'] ?? null,
                    'station' => is_string($row['station'] ?? null) ? $row['station'] : '',
                    'sensor' => is_string($row['sensor'] ?? null) ? $row['sensor'] : 'CCTV',
                    'captured_at' => is_string($row['captured_at'] ?? null) ? $row['captured_at'] : '',
                    'image_url' => $firstUrl,
                ];
            }

            return ['connected' => true, 'updated_at' => $updatedAt, 'items' => $items];
        }

        if ($section === 'Live Seismograf') {
            $data = $this->fetchAuthenticatedJson('/api/v2/volcano/helicorder', 'magma_v2_helicorder');
            if (! is_array($data)) {
                return ['connected' => false, 'updated_at' => $updatedAt, 'items' => []];
            }

            $nested = is_array($data['data'] ?? null) ? $data['data'] : [];
            /** @var array<int, mixed> $rows */
            $rows = is_array($nested['data'] ?? null) ? $nested['data'] : [];
            $items = [];
            foreach (array_slice($rows, 0, 40) as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $preview = is_array($row['preview'] ?? null) ? $row['preview'] : [];
                $formattedName = $this->formatVolcanoName(is_string($row['volcano_name'] ?? null) ? $row['volcano_name'] : 'Gunung Api');
                $meta = $this->resolveVolcanoMeta(null, $formattedName);
                $items[] = [
                    'code' => $meta['code'] ?? '',
                    'name' => $formattedName,
                    'region' => $meta['region'] ?? null,
                    'elevation_m' => $meta['elevation_m'] ?? null,
                    'latitude' => $meta['latitude'] ?? null,
                    'longitude' => $meta['longitude'] ?? null,
                    'station' => is_string($row['station'] ?? null) ? $row['station'] : '',
                    'scnl' => is_string($row['scnl'] ?? null) ? $row['scnl'] : '',
                    'image_url' => is_string($preview['url'] ?? null) ? $preview['url'] : null,
                ];
            }

            return ['connected' => true, 'updated_at' => $updatedAt, 'items' => $items];
        }

        // Default / VAR (Laporan Aktivitas) & Peta KRB overview
        $vars = $this->fetchLatestVars();
        if ($vars === null) {
            return ['connected' => false, 'updated_at' => $updatedAt, 'items' => []];
        }

        $items = [];
        foreach (array_values($vars) as $var) {
            $meta = $this->resolveVolcanoMeta($var['code'], $var['name']);
            $items[] = array_merge($var, [
                'region' => $meta['region'] ?? null,
                'elevation_m' => $meta['elevation_m'] ?? null,
                'latitude' => $meta['latitude'] ?? null,
                'longitude' => $meta['longitude'] ?? null,
            ]);
        }

        return ['connected' => true, 'updated_at' => $updatedAt, 'items' => $items];
    }

    /**
     * Resolve cached volcano directory metadata by official code or volcano name.
     *
     * @return array<string, mixed>|null
     */
    private function resolveVolcanoMeta(?string $code, ?string $name): ?array
    {
        if ($this->volcanoMetaIndex === null) {
            $byCode = [];
            $byName = [];

            $volcanoes = $this->fetchOfficialVolcanoes();
            if ($volcanoes === null || $volcanoes === []) {
                /** @var array<int, array{slug: string, name: string, region: string, latitude: float, longitude: float, elevation_m?: int}> $fallback */
                $fallback = config('magma.volcano_coordinates', []);
                $volcanoes = array_map(static fn (array $v): array => [
                    'slug' => $v['slug'],
                    'code' => strtoupper($v['slug']),
                    'name' => $v['name'],
                    'region' => $v['region'],
                    'latitude' => $v['latitude'],
                    'longitude' => $v['longitude'],
                    'elevation_m' => $v['elevation_m'] ?? null,
                    'official_status' => null,
                    'level_number' => null,
                    'recommendation' => null,
                    'visual_summary' => null,
                    'photo_url' => null,
                    'report_date' => null,
                ], $fallback);
            }

            foreach ($volcanoes as $v) {
                $vCode = strtoupper(trim((string) ($v['code'] ?? '')));
                if ($vCode !== '') {
                    $byCode[$vCode] = $v;
                }
                $normName = $this->normalizeVolcanoLookupName((string) ($v['name'] ?? ''));
                if ($normName !== '') {
                    $byName[$normName] = $v;
                }
            }

            $this->volcanoMetaIndex = ['by_code' => $byCode, 'by_name' => $byName];
        }

        if ($code !== null && trim($code) !== '') {
            $upper = strtoupper(trim($code));
            if (isset($this->volcanoMetaIndex['by_code'][$upper])) {
                return $this->volcanoMetaIndex['by_code'][$upper];
            }
        }

        if ($name !== null && trim($name) !== '') {
            $norm = $this->normalizeVolcanoLookupName($name);
            if ($norm !== '' && isset($this->volcanoMetaIndex['by_name'][$norm])) {
                return $this->volcanoMetaIndex['by_name'][$norm];
            }
        }

        return null;
    }

    private function normalizeVolcanoLookupName(string $name): string
    {
        $clean = strtolower(trim($name));
        $clean = (string) preg_replace('/^(gunung\s+|g\.\s*)/i', '', $clean);

        return trim((string) preg_replace('/[^a-z0-9]+/', '', $clean));
    }

    /**
     * Fetch cached official Ground Movement (Gerakan Tanah) reports.
     *
     * @return array{connected: bool, updated_at: string, items: array<int, array<string, mixed>>}
     */
    public function getGroundMovementReports(): array
    {
        $updatedAt = now()->toIso8601String();
        $data = $this->fetchAuthenticatedJson('/api/v2/ground-movement', 'magma_v2_ground_movement');
        if (! is_array($data)) {
            return ['connected' => false, 'updated_at' => $updatedAt, 'items' => []];
        }

        /** @var array<int, mixed> $rows */
        $rows = is_array($data['data'] ?? null) ? $data['data'] : [];
        $items = [];
        foreach (array_slice($rows, 0, 40) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $province = is_string($row['provinsi'] ?? null) ? trim($row['provinsi']) : '';
            $regionParts = array_filter([
                is_string($row['kecamatan'] ?? null) ? trim($row['kecamatan']) : null,
                is_string($row['kabupaten_kota'] ?? null) ? trim($row['kabupaten_kota']) : null,
                $province !== '' ? $province : null,
            ]);
            $localDatetime = is_string($row['local_datetime'] ?? null) ? trim($row['local_datetime']) : '';
            $timeZone = is_string($row['time_zone'] ?? null) ? trim($row['time_zone']) : '';
            $items[] = [
                'title' => is_string($row['judul'] ?? null) ? trim($row['judul']) : 'Laporan Gerakan Tanah',
                'region' => implode(', ', $regionParts),
                'province' => $province,
                'datetime' => trim($localDatetime.' '.$timeZone),
                'sort_date' => is_string($row['iso_datetime'] ?? null) ? trim($row['iso_datetime']) : $localDatetime,
                'reporter' => is_string($row['pelapor'] ?? null) ? trim($row['pelapor']) : '',
                'summary' => is_string($row['deskripsi'] ?? null) ? trim(strip_tags($row['deskripsi'])) : '',
            ];
        }

        return ['connected' => true, 'updated_at' => $updatedAt, 'items' => $items];
    }

    /**
     * Fetch cached official Earthquake & Tsunami Geological Analysis reports.
     *
     * @return array{connected: bool, updated_at: string, items: array<int, array<string, mixed>>}
     */
    public function getEarthquakeReports(): array
    {
        $updatedAt = now()->toIso8601String();
        $data = $this->fetchAuthenticatedJson('/api/v2/earthquake-tsunami', 'magma_v2_earthquake_tsunami');
        if (! is_array($data)) {
            return ['connected' => false, 'updated_at' => $updatedAt, 'items' => []];
        }

        /** @var array<int, mixed> $rows */
        $rows = is_array($data['data'] ?? null) ? $data['data'] : [];
        $items = [];
        foreach (array_slice($rows, 0, 40) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $rawDesc = is_string($row['deskripsi'] ?? null) ? html_entity_decode(strip_tags($row['deskripsi']), ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
            $localDatetime = is_string($row['local_datetime'] ?? null) ? trim($row['local_datetime']) : '';
            $timeZone = is_string($row['time_zone'] ?? null) ? trim($row['time_zone']) : '';
            $fallbackDate = is_string($row['updated_at'] ?? null) ? trim($row['updated_at']) : '';
            $displayDatetime = $localDatetime !== '' ? trim($localDatetime.' '.$timeZone) : $fallbackDate;
            $sortDate = is_string($row['iso_datetime'] ?? null) && trim($row['iso_datetime']) !== ''
                ? trim($row['iso_datetime'])
                : ($localDatetime !== '' ? $localDatetime : $fallbackDate);
            $region = is_string($row['wilayah'] ?? null) && trim($row['wilayah']) !== ''
                ? trim($row['wilayah'])
                : (is_string($row['lokasi'] ?? null) ? trim($row['lokasi']) : '');
            $magnitude = is_numeric($row['magnitudo'] ?? null)
                ? (float) $row['magnitudo']
                : (is_numeric($row['magnitude'] ?? null) ? (float) $row['magnitude'] : null);
            $reporter = is_string($row['pelapor'] ?? null) && trim($row['pelapor']) !== ''
                ? trim($row['pelapor'])
                : (is_string($row['sumber'] ?? null) ? trim($row['sumber']) : '');
            $items[] = [
                'title' => is_string($row['judul'] ?? null) ? trim($row['judul']) : 'Kajian Gempa Bumi',
                'region' => $region,
                'magnitude' => $magnitude,
                'datetime' => $displayDatetime,
                'sort_date' => $sortDate,
                'reporter' => $reporter,
                'summary' => trim(preg_replace('/\s+/', ' ', $rawDesc) ?? ''),
            ];
        }

        return ['connected' => true, 'updated_at' => $updatedAt, 'items' => $items];
    }

    /**
     * Map PVMBG official integer status (1..4) to its official Indonesian label.
     */
    public function levelNumberToOfficialLabel(?int $level): ?string
    {
        return match ($level) {
            4 => 'Level IV (Awas)',
            3 => 'Level III (Siaga)',
            2 => 'Level II (Waspada)',
            1 => 'Level I (Normal)',
            default => null,
        };
    }

    /**
     * Parse official MAGMA status string or integer into PVMBG level number (1..4).
     */
    public function parseOfficialLevelNumber(string|int|null $status): ?int
    {
        if (is_int($status)) {
            return $status >= 1 && $status <= 4 ? $status : null;
        }

        if ($status === null || trim($status) === '') {
            return null;
        }

        $normalized = strtolower(trim($status));

        if (str_contains($normalized, 'level iv') || str_contains($normalized, 'awas') || $normalized === '4') {
            return 4;
        }

        if (str_contains($normalized, 'level iii') || str_contains($normalized, 'siaga') || $normalized === '3') {
            return 3;
        }

        if (str_contains($normalized, 'level ii') || str_contains($normalized, 'waspada') || $normalized === '2') {
            return 2;
        }

        if (str_contains($normalized, 'level i') || str_contains($normalized, 'normal') || $normalized === '1') {
            return 1;
        }

        return null;
    }

    /**
     * Fetch official active volcano list (/api/v2/volcano/list) enriched with latest VAR (/api/v2/volcano/var).
     *
     * @return array<int, array{
     *     slug: string,
     *     code: string,
     *     name: string,
     *     region: string,
     *     latitude: float,
     *     longitude: float,
     *     elevation_m: int|null,
     *     official_status: string|null,
     *     level_number: int|null,
     *     recommendation: string|null,
     *     visual_summary: string|null,
     *     photo_url: string|null,
     *     report_date: string|null,
     *     has_vona: bool
     * }>|null
     */
    private function fetchOfficialVolcanoes(): ?array
    {
        $rows = $this->fetchAuthenticatedJson('/api/v2/volcano/list', 'magma_v2_volcano_list');
        if (! is_array($rows)) {
            return null;
        }

        $varsByCode = $this->fetchLatestVars() ?? [];
        $volcanoes = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $code = is_string($row['ga_code'] ?? null) ? strtoupper(trim($row['ga_code'])) : '';
            $rawName = is_string($row['ga_nama_gapi'] ?? null) ? trim($row['ga_nama_gapi']) : '';
            $rawLat = $row['ga_lat_gapi'] ?? null;
            $rawLon = $row['ga_lon_gapi'] ?? null;

            if ($code === '' || $rawName === '' || ! is_numeric($rawLat) || ! is_numeric($rawLon)) {
                continue;
            }

            $lat = (float) $rawLat;
            $lon = (float) $rawLon;
            if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
                continue;
            }

            $prov = is_string($row['ga_prov_gapi'] ?? null) ? trim($row['ga_prov_gapi']) : '';
            $kab = is_string($row['ga_kab_gapi'] ?? null) ? trim($row['ga_kab_gapi']) : '';
            $region = $prov !== '' ? $prov : ($kab !== '' ? $kab : 'Indonesia');

            $elev = is_numeric($row['ga_elev_gapi'] ?? null) ? (int) round((float) $row['ga_elev_gapi']) : null;
            $rawStatus = $row['ga_status'] ?? null;
            $levelNumber = is_int($rawStatus) || is_string($rawStatus)
                ? $this->parseOfficialLevelNumber($rawStatus)
                : (is_numeric($rawStatus) ? $this->parseOfficialLevelNumber((int) $rawStatus) : null);
            $officialStatus = $this->levelNumberToOfficialLabel($levelNumber);

            $var = $varsByCode[$code] ?? null;

            $volcanoes[] = [
                'slug' => strtolower($code),
                'code' => $code,
                'name' => $this->formatVolcanoName($rawName),
                'region' => $region,
                'latitude' => $lat,
                'longitude' => $lon,
                'elevation_m' => $elev !== null && $elev > 0 ? $elev : null,
                'official_status' => $officialStatus,
                'level_number' => $levelNumber,
                'recommendation' => $var !== null && $var['recommendation'] !== '' ? $var['recommendation'] : null,
                'visual_summary' => $var !== null && $var['visual'] !== '' ? $var['visual'] : null,
                'photo_url' => $var !== null ? $var['photo'] : null,
                'report_date' => $var !== null && $var['date'] !== '' ? $var['date'] : null,
                'has_vona' => (bool) ($row['has_vona'] ?? false),
            ];
        }

        return $volcanoes;
    }

    /**
     * Fetch latest VAR per volcano (/api/v2/volcano/var), keyed by uppercase volcano code.
     *
     * @return array<string, array{
     *     code: string,
     *     name: string,
     *     status: string|null,
     *     level: int|null,
     *     date: string,
     *     visual: string,
     *     recommendation: string,
     *     photo: string|null,
     *     reporter: string
     * }>|null
     */
    private function fetchLatestVars(): ?array
    {
        $rows = $this->fetchAuthenticatedJson('/api/v2/volcano/var', 'magma_v2_volcano_var');
        if (! is_array($rows)) {
            return null;
        }

        $byCode = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $ga = is_array($row['gunung_api'] ?? null) ? $row['gunung_api'] : [];
            $lap = is_array($row['laporan_terakhir'] ?? null) ? $row['laporan_terakhir'] : [];
            $visual = is_array($lap['visual'] ?? null) ? $lap['visual'] : [];

            $code = is_string($ga['code'] ?? null) ? strtoupper(trim($ga['code'])) : '';
            if ($code === '') {
                continue;
            }

            $rawStatus = $ga['status'] ?? null;
            $level = is_int($rawStatus) || is_string($rawStatus)
                ? $this->parseOfficialLevelNumber($rawStatus)
                : (is_numeric($rawStatus) ? $this->parseOfficialLevelNumber((int) $rawStatus) : null);

            $byCode[$code] = [
                'code' => $code,
                'name' => $this->formatVolcanoName(is_string($ga['nama'] ?? null) ? $ga['nama'] : $code),
                'status' => $this->levelNumberToOfficialLabel($level),
                'level' => $level,
                'date' => is_string($lap['tanggal'] ?? null) ? $lap['tanggal'] : '',
                'visual' => is_string($visual['deskripsi'] ?? null) ? trim($visual['deskripsi']) : '',
                'recommendation' => is_string($lap['rekomendasi'] ?? null) ? trim($lap['rekomendasi']) : '',
                'photo' => is_string($visual['foto'] ?? null) && $visual['foto'] !== '' ? $visual['foto'] : null,
                'reporter' => is_string($lap['dibuat_oleh'] ?? null) ? trim($lap['dibuat_oleh']) : '',
            ];
        }

        return $byCode;
    }

    /**
     * Perform a cached authenticated GET request against MAGMA Open API v2.
     *
     * @return array<mixed>|null
     */
    private function fetchAuthenticatedJson(string $path, string $cacheKey): ?array
    {
        $token = $this->getAccessToken();
        if ($token === null) {
            return null;
        }

        $ttlSeconds = (int) config('magma.cache_ttl_seconds', 120);

        /** @var mixed $cached */
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = Http::timeout(10)
                ->withToken($token)
                ->acceptJson()
                ->get($this->baseUrl().$path);

            if (! $response->successful()) {
                return null;
            }

            /** @var mixed $decoded */
            $decoded = $response->json();
            if (! is_array($decoded)) {
                return null;
            }

            Cache::put($cacheKey, $decoded, now()->addSeconds($ttlSeconds));

            return $decoded;
        } catch (Throwable) {
            return null;
        }
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('magma.base_url', 'https://vsi.esdm.go.id/data'), '/');
    }

    private function formatVolcanoName(string $name): string
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            return 'Gunung Api';
        }
        if (str_starts_with(strtolower($trimmed), 'gunung ') || str_starts_with(strtolower($trimmed), 'g. ')) {
            return $trimmed;
        }

        return "Gunung {$trimmed}";
    }

    private function resolveTokenExpiry(mixed $expiredAt): CarbonImmutable
    {
        if (is_string($expiredAt) && trim($expiredAt) !== '') {
            try {
                $parsed = CarbonImmutable::parse($expiredAt, 'UTC')->endOfDay();
                if ($parsed->isFuture()) {
                    return $parsed;
                }
            } catch (Throwable) {
                // Fall back to configured TTL
            }
        }

        $ttlMinutes = (int) config('magma.token_ttl_minutes', 1440);

        return CarbonImmutable::now()->addMinutes($ttlMinutes);
    }

    /**
     * Persist token to gitignored server storage outside tests so cache clears never trigger re-login.
     */
    private function persistToken(string $token, CarbonImmutable $expiresAt): void
    {
        if (app()->environment('testing')) {
            return;
        }

        try {
            $path = storage_path('app/magma-token.json');
            $payload = json_encode([
                'token' => $token,
                'expires_at' => $expiresAt->toIso8601String(),
                'saved_at' => now()->toIso8601String(),
            ], JSON_THROW_ON_ERROR);
            file_put_contents($path, $payload, LOCK_EX);
        } catch (Throwable) {
            // Non-fatal; token remains cached in Laravel Cache
        }
    }

    /**
     * @return array{token: string, expires_at: CarbonImmutable}|null
     */
    private function readPersistedToken(): ?array
    {
        if (app()->environment('testing')) {
            return null;
        }

        $path = storage_path('app/magma-token.json');
        if (! is_file($path)) {
            return null;
        }

        try {
            $raw = file_get_contents($path);
            if (! is_string($raw) || $raw === '') {
                return null;
            }
            /** @var mixed $data */
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($data) || ! is_string($data['token'] ?? null) || $data['token'] === '') {
                return null;
            }
            $expiresAt = is_string($data['expires_at'] ?? null)
                ? CarbonImmutable::parse($data['expires_at'])
                : CarbonImmutable::now()->addHours(12);

            if ($expiresAt->isPast()) {
                return null;
            }

            return [
                'token' => $data['token'],
                'expires_at' => $expiresAt,
            ];
        } catch (Throwable) {
            return null;
        }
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
     * Calculate initial bearing in degrees (0-359) from point A to point B.
     */
    public function bearingDegrees(float $fromLat, float $fromLon, float $toLat, float $toLon): int
    {
        $lat1 = deg2rad($fromLat);
        $lat2 = deg2rad($toLat);
        $dLon = deg2rad($toLon - $fromLon);

        $y = sin($dLon) * cos($lat2);
        $x = cos($lat1) * sin($lat2) - sin($lat1) * cos($lat2) * cos($dLon);
        $bearing = rad2deg(atan2($y, $x));

        return (int) round(fmod($bearing + 360.0, 360.0)) % 360;
    }

    /**
     * Assess whether wind blowing from a volcano pushes ash toward the user's location.
     *
     * Note: Open-Meteo wind_direction_10m is meteorological "coming FROM" degrees (0=N, 90=E).
     * Ash travels TOWARD (windDirectionFrom + 180) % 360.
     *
     * @return array{downwind: bool, status: string, label: string, description: string, ash_travel_deg: int|null}
     */
    public function assessAshWindDirection(int $volcanoToUserBearing, ?int $windFromDeg, float $distanceKm): array
    {
        if ($windFromDeg === null) {
            return [
                'downwind' => false,
                'status' => 'unknown',
                'label' => 'Data Angin Belum Tersedia',
                'description' => 'Aktifkan lokasi untuk menghitung estimasi arah angin terhadap gunung api terdekat.',
                'ash_travel_deg' => null,
            ];
        }

        $ashTravelDeg = ($windFromDeg + 180) % 360;
        $diff = abs($volcanoToUserBearing - $ashTravelDeg);
        $angularDiff = min($diff, 360 - $diff);

        $isDownwind = $angularDiff <= 45;

        if ($isDownwind && $distanceKm <= 60.0) {
            return [
                'downwind' => true,
                'status' => 'downwind',
                'label' => 'Searah Angin Abu',
                'description' => 'Arah angin saat ini bertiup dari arah kawah menuju lokasi Anda. Siapkan masker & pantau info resmi PVMBG jika terjadi erupsi.',
                'ash_travel_deg' => $ashTravelDeg,
            ];
        }

        if ($isDownwind) {
            return [
                'downwind' => true,
                'status' => 'downwind_far',
                'label' => 'Searah Angin (Jarak Jauh)',
                'description' => 'Angin bergerak searah menuju wilayah Anda, namun jarak kawah cukup jauh (> 60 km).',
                'ash_travel_deg' => $ashTravelDeg,
            ];
        }

        return [
            'downwind' => false,
            'status' => 'crosswind',
            'label' => 'Tidak Searah Angin',
            'description' => 'Angin saat ini tidak bertiup langsung dari kawah menuju lokasi Anda.',
            'ash_travel_deg' => $ashTravelDeg,
        ];
    }
}
