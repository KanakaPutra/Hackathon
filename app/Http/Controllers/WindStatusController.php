<?php

namespace App\Http\Controllers;

use App\Services\WindWeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WindStatusController extends Controller
{
    public function __construct(private readonly WindWeatherService $windWeatherService) {}

    /**
     * Return live wind speed, direction, hourly trend, and disaster mitigation status.
     */
    public function show(Request $request): JsonResponse
    {
        /** @var array{lat?: float|int|string|null, lon?: float|int|string|null, label?: string|null} $validated */
        $validated = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lon'],
            'lon' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'label' => ['nullable', 'string', 'max:120'],
        ]);

        $latitude = isset($validated['lat']) ? (float) $validated['lat'] : null;
        $longitude = isset($validated['lon']) ? (float) $validated['lon'] : null;
        $label = isset($validated['label']) ? (string) $validated['label'] : null;

        $payload = $this->windWeatherService->getWindStatus(
            latitude: $latitude,
            longitude: $longitude,
            clientIp: $request->ip(),
            customLocationName: $label,
        );

        if (($payload['available'] ?? false) !== true) {
            return response()->json($payload, 503);
        }

        return response()
            ->json($payload, 200, [
                'Cache-Control' => 'public, max-age=120',
            ]);
    }

    /**
     * Search cities/regions for manual disaster monitoring lookup.
     */
    public function search(Request $request): JsonResponse
    {
        /** @var array{q: string} $validated */
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:80'],
        ]);

        return response()->json([
            'results' => $this->windWeatherService->searchLocations($validated['q']),
        ]);
    }
}
