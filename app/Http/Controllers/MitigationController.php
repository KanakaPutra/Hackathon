<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\MagmaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MitigationController extends Controller
{
    public function __construct(private readonly MagmaService $magmaService) {}

    public function gunungApi(Request $request): View
    {
        $activeSection = $request->string('bagian')->toString() ?: 'Perubahan Tingkat Aktivitas';
        $data = $this->magmaService->getVolcanoSectionData($activeSection);

        return view('gunung-api', [
            'activeSection' => $activeSection,
            'magmaData' => $data,
        ]);
    }

    public function gerakanTanah(Request $request): View
    {
        $activeSection = $request->string('bagian')->toString() ?: 'Prakiraan Gerakan Tanah';
        $data = $this->magmaService->getGroundMovementReports();

        return view('gerakan-tanah', [
            'activeSection' => $activeSection,
            'magmaData' => $data,
        ]);
    }

    public function gempaBumiTsunami(Request $request): View
    {
        $activeSection = $request->string('bagian')->toString() ?: 'Gempabumi Terkini';
        $data = $this->magmaService->getEarthquakeReports();

        return view('gempa-bumi-tsunami', [
            'activeSection' => $activeSection,
            'magmaData' => $data,
        ]);
    }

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

        $user = $request->user();
        $payload['danger_zone_alert'] = $this->magmaService->evaluateDangerZoneAlert(
            $payload,
            $user instanceof User ? $user : null,
        );

        $cacheControl = $user !== null ? 'private, no-store' : 'public, max-age=120';

        return response()->json($payload, 200, [
            'Cache-Control' => $cacheControl,
        ]);
    }

    /**
     * Return official MAGMA photo, visual observation, recommendation, and last eruption (VEN) for a volcano.
     */
    public function volcanoDetail(string $code): JsonResponse
    {
        if (! preg_match('/^[A-Za-z0-9_-]{2,40}$/', $code)) {
            return response()->json(['available' => false, 'message' => 'Invalid volcano code.'], 422);
        }

        $payload = $this->magmaService->getVolcanoDetail($code);

        return response()->json($payload, 200, [
            'Cache-Control' => 'public, max-age=120',
        ]);
    }
}
