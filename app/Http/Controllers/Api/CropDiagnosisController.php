<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCropDiagnosisRequest;
use App\Services\CropHealthService;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class CropDiagnosisController extends Controller
{
    public function __construct(protected CropHealthService $cropHealthService) {}

    /**
     * Diagnose a crop photo uploaded by the mobile app.
     *
     * POST /api/crop-diagnosis
     * multipart/form-data: image (file, required), latitude/longitude (optional)
     *
     * Proxies to Plant.id v3's health assessment endpoint using a server-side
     * API key so the third-party secret is never exposed to the client app.
     */
    public function store(StoreCropDiagnosisRequest $request)
    {
        if (! $this->cropHealthService->isConfigured()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Crop diagnosis is not configured on the server yet.',
            ], 503);
        }

        try {
            $result = $this->cropHealthService->diagnose(
                $request->file('image'),
                $request->has('latitude') ? $request->float('latitude') : null,
                $request->has('longitude') ? $request->float('longitude') : null,
            );
        } catch (RuntimeException $e) {
            Log::error('Crop diagnosis failed', ['error' => $e->getMessage()]);

            $status = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 502;

            $message = $status >= 400 && $status < 500
                ? $e->getMessage()
                : 'Could not complete crop diagnosis. Please try again.';

            return response()->json([
                'status' => 'error',
                'message' => $message,
            ], $status);
        }

        return response()->json($result, 200);
    }
}
