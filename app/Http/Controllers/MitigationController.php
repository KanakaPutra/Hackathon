<?php

namespace App\Http\Controllers;

use App\Services\MagmaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MitigationController extends Controller
{
    public function __construct(private readonly MagmaService $magmaService) {}

    /**
     * Return nearest volcano distance, ash-wind direction assessment, and MAGMA attribution.
     */
    public function nearby(Request $request): JsonResponse
    {
        /** @var array{lat?: float|int|string|null, lon?: float|int|string|null, volcano?: string|null} $validated */
        $validated = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lon'],
            'lon' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'volcano' => ['nullable', 'string', 'max:60'],
        ]);

        $latitude = isset($validated['lat']) ? (float) $validated['lat'] : null;
        $longitude = isset($validated['lon']) ? (float) $validated['lon'] : null;
        $volcanoSlug = isset($validated['volcano']) ? (string) $validated['volcano'] : null;

        $payload = $this->magmaService->getNearbyMitigationOverview(
            latitude: $latitude,
            longitude: $longitude,
            clientIp: $request->ip(),
            focusSlug: $volcanoSlug,
        );

        return response()->json($payload, 200, [
            'Cache-Control' => 'public, max-age=120',
        ]);
    }
}
