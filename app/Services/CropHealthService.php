<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Thin wrapper around the Kindwise Crop.health API
 * (https://docs.kindwise.com). The API key is read from config/services.php
 * (env: CROP_HEALTH_API_KEY) and never leaves the server.
 */
class CropHealthService
{
    protected const DETAILS = 'description,treatment,symptoms,severity,common_names';

    protected string $apiKey;
    protected string $baseUrl;

    public function __construct()
    {
        $this->apiKey = (string) config('services.crop_health.api_key');
        $this->baseUrl = rtrim((string) config('services.crop_health.base_url'), '/');
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '';
    }

    /**
     * Send a crop photo to Kindwise and return the raw decoded JSON response.
     *
     * @throws RuntimeException when the API key is missing or the request fails.
     */
    public function diagnose(UploadedFile $image, ?float $latitude = null, ?float $longitude = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Crop.health API key is not configured.');
        }

        $base64Image = 'data:' . $image->getMimeType() . ';base64,' . base64_encode(
            file_get_contents($image->getRealPath())
        );

        $payload = [
            'images' => [$base64Image],
            'similar_images' => false,
        ];

        if ($latitude !== null) {
            $payload['latitude'] = $latitude;
        }

        if ($longitude !== null) {
            $payload['longitude'] = $longitude;
        }

        $response = Http::withHeaders([
                'Api-Key' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])
            ->timeout(30)
            ->post($this->baseUrl . '/identification?' . http_build_query([
                'details' => self::DETAILS,
                'language' => 'en',
            ]), $payload);

        if ($response->failed()) {
            throw new RuntimeException(
                'Crop.health API request failed with status ' . $response->status(),
                $response->status()
            );
        }

        return $response->json();
    }
}
