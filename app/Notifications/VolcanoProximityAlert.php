<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class VolcanoProximityAlert extends Notification
{
    use Queueable;

    /**
     * @param  array{
     *     code: string,
     *     name: string,
     *     region: string,
     *     distance_km: float,
     *     official_status: string,
     *     level_number: int,
     *     radius_km: float,
     *     volcano_latitude?: float|null,
     *     volcano_longitude?: float|null,
     *     user_latitude?: float|null,
     *     user_longitude?: float|null,
     *     user_location_name?: string|null,
     *     bearing_to_user_deg?: float|null,
     *     hazard_zones?: array<string, mixed>|null,
     *     ash_wind_label: string|null,
     *     ash_wind_description: string|null,
     *     recommendation: string|null,
     *     updated_at: string
     * }  $alert
     */
    public function __construct(public readonly array $alert) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $recipientName = $notifiable instanceof User ? $notifiable->name : 'Pengguna KALDERA';
        $volcanoName = $this->alert['name'];
        $code = $this->alert['code'];
        $status = $this->alert['official_status'];
        $levelNumber = (int) $this->alert['level_number'];
        $distanceKm = (float) $this->alert['distance_km'];
        $distance = number_format($distanceKm, 1, '.', '');
        $radius = number_format((float) $this->alert['radius_km'], 0, '.', '');
        $region = $this->alert['region'];

        $zones = is_array($this->alert['hazard_zones'] ?? null) ? $this->alert['hazard_zones'] : [];
        $dangerKm = is_numeric($zones['danger_km'] ?? null) ? (float) $zones['danger_km'] : ($levelNumber >= 4 ? 7.0 : 5.0);
        $cautionKm = is_numeric($zones['caution_km'] ?? null) ? (float) $zones['caution_km'] : ($dangerKm + 3.0);
        $safeBeyondKm = is_numeric($zones['safe_beyond_km'] ?? null) ? (float) $zones['safe_beyond_km'] : $cautionKm;
        $zoneSourceLabel = is_string($zones['source_label'] ?? null) ? $zones['source_label'] : 'Rekomendasi Resmi MAGMA PVMBG';

        $vLat = is_numeric($this->alert['volcano_latitude'] ?? null) ? (float) $this->alert['volcano_latitude'] : null;
        $vLon = is_numeric($this->alert['volcano_longitude'] ?? null) ? (float) $this->alert['volcano_longitude'] : null;
        $uLat = is_numeric($this->alert['user_latitude'] ?? null) ? (float) $this->alert['user_latitude'] : null;
        $uLon = is_numeric($this->alert['user_longitude'] ?? null) ? (float) $this->alert['user_longitude'] : null;
        $evacBearing = is_numeric($this->alert['bearing_to_user_deg'] ?? null) ? (float) $this->alert['bearing_to_user_deg'] : 135.0;
        $evacCompass = $this->bearingToIndonesianCompass($evacBearing);

        // Compute a recommended safe point outside the caution/safe boundary moving away from the crater
        $safeTargetRadiusKm = max($safeBeyondKm + 3.0, $distanceKm + 2.5);
        $moveDistanceKm = max(1.5, round($safeTargetRadiusKm - $distanceKm, 1));
        $safePoint = ($vLat !== null && $vLon !== null)
            ? $this->destinationPoint($vLat, $vLon, $evacBearing, $safeTargetRadiusKm)
            : null;

        $kalderaMapQuery = array_filter([
            'gunung' => $code,
            'nama' => $volcanoName,
            'lat' => $vLat !== null ? number_format($vLat, 5, '.', '') : null,
            'lon' => $vLon !== null ? number_format($vLon, 5, '.', '') : null,
        ], static fn ($v): bool => $v !== null && $v !== '');

        $kalderaMapUrl = url('/').($kalderaMapQuery !== [] ? '?'.http_build_query($kalderaMapQuery) : '');

        $googleMapsRouteUrl = null;
        $googleMapsShelterUrl = null;
        $staticMapUrl = null;

        if ($safePoint !== null) {
            $safeLatStr = number_format($safePoint['lat'], 5, '.', '');
            $safeLonStr = number_format($safePoint['lon'], 5, '.', '');

            if ($uLat !== null && $uLon !== null) {
                $uLatStr = number_format($uLat, 5, '.', '');
                $uLonStr = number_format($uLon, 5, '.', '');
                $googleMapsRouteUrl = "https://www.google.com/maps/dir/?api=1&origin={$uLatStr},{$uLonStr}&destination={$safeLatStr},{$safeLonStr}&travelmode=driving";
            } else {
                $googleMapsRouteUrl = "https://www.google.com/maps/search/?api=1&query={$safeLatStr},{$safeLonStr}";
            }

            $googleMapsShelterUrl = "https://www.google.com/maps/search/posko+pengungsian+OR+rumah+sakit/@{$safeLatStr},{$safeLonStr},13z";

            // Center static map between volcano and safe point with clear color markers
            $centerLat = ($vLat + $safePoint['lat']) / 2.0;
            $centerLon = ($vLon + $safePoint['lon']) / 2.0;
            $markers = [
                number_format($vLat, 5, '.', '').','.number_format($vLon, 5, '.', '').',red-pushpin',
                "{$safeLatStr},{$safeLonStr},ol-marker-green",
            ];
            if ($uLat !== null && $uLon !== null) {
                $markers[] = number_format($uLat, 5, '.', '').','.number_format($uLon, 5, '.', '').',ol-marker-blue';
            }

            $staticMapUrl = 'https://staticmap.openstreetmap.de/staticmap.php?'
                .'center='.number_format($centerLat, 5, '.', '').','.number_format($centerLon, 5, '.', '')
                .'&zoom=11&size=600x280&maptype=mapnik&markers='.rawurlencode(implode('|', $markers));
        }

        $recommendation = ! empty($this->alert['recommendation'])
            ? Str::limit(preg_replace('/\s+/', ' ', (string) $this->alert['recommendation']) ?? (string) $this->alert['recommendation'], 520)
            : null;

        return (new MailMessage)
            ->subject("⚠️ [BAHAYA {$status}] Anda berada {$distance} km dari {$volcanoName}")
            ->view('emails.volcano-proximity-alert', [
                'recipientName' => $recipientName,
                'volcanoName' => $volcanoName,
                'code' => $code,
                'region' => $region,
                'status' => $status,
                'levelNumber' => $levelNumber,
                'distance' => $distance,
                'radius' => $radius,
                'dangerKm' => $this->formatKm($dangerKm),
                'cautionKm' => $this->formatKm($cautionKm),
                'safeBeyondKm' => $this->formatKm($safeBeyondKm),
                'moveDistanceKm' => $this->formatKm($moveDistanceKm),
                'zoneSourceLabel' => $zoneSourceLabel,
                'evacCompass' => $evacCompass,
                'evacBearing' => (int) round($evacBearing),
                'userLocationName' => $this->alert['user_location_name'] ?? 'Lokasi Anda',
                'safePoint' => $safePoint,
                'staticMapUrl' => $staticMapUrl,
                'googleMapsRouteUrl' => $googleMapsRouteUrl,
                'googleMapsShelterUrl' => $googleMapsShelterUrl,
                'kalderaMapUrl' => $kalderaMapUrl,
                'ashWindLabel' => $this->alert['ash_wind_label'] ?? null,
                'ashWindDescription' => $this->alert['ash_wind_description'] ?? null,
                'recommendation' => $recommendation,
                'updatedAt' => $this->alert['updated_at'],
            ]);
    }

    /**
     * Compute destination coordinates given start lat/lon, bearing (deg), and distance (km).
     *
     * @return array{lat: float, lon: float}
     */
    private function destinationPoint(float $latDeg, float $lonDeg, float $bearingDeg, float $distanceKm): array
    {
        $earthRadiusKm = 6371.0;
        $angularDist = $distanceKm / $earthRadiusKm;
        $bearing = deg2rad($bearingDeg);
        $lat1 = deg2rad($latDeg);
        $lon1 = deg2rad($lonDeg);

        $lat2 = asin(
            sin($lat1) * cos($angularDist)
            + cos($lat1) * sin($angularDist) * cos($bearing)
        );

        $lon2 = $lon1 + atan2(
            sin($bearing) * sin($angularDist) * cos($lat1),
            cos($angularDist) - sin($lat1) * sin($lat2)
        );

        return [
            'lat' => round(rad2deg($lat2), 5),
            'lon' => round(rad2deg($lon2), 5),
        ];
    }

    private function bearingToIndonesianCompass(float $bearingDeg): string
    {
        $directions = [
            'Utara',
            'Timur Laut',
            'Timur',
            'Tenggara',
            'Selatan',
            'Barat Daya',
            'Barat',
            'Barat Laut',
        ];

        $normalized = fmod(($bearingDeg + 360.0), 360.0);
        $index = (int) round($normalized / 45.0) % 8;

        return $directions[$index];
    }

    private function formatKm(float $value): string
    {
        return fmod($value, 1.0) === 0.0
            ? number_format($value, 0, ',', '.')
            : number_format($value, 1, ',', '.');
    }
}
