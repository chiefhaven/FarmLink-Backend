<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Thin wrapper around the Plant.id v3 API
 * (https://plant.id/api/v3/identification). The API key is read from
 * config/services.php (env: CROP_HEALTH_API_KEY) and never leaves the server.
 */
class CropHealthService
{
    protected const HEALTH_ASSESSMENT_PATH = '/health_assessment';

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
     * Send a crop photo to Plant.id's health assessment endpoint and return
     * the raw decoded JSON response.
     *
     * @throws RuntimeException when the API key is missing or the request fails.
     */
    public function diagnose(UploadedFile $image, ?float $latitude = null, ?float $longitude = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Plant.id API key is not configured.');
        }

        $base64Image = 'data:'.$image->getMimeType().';base64,'.base64_encode(
            file_get_contents($image->getRealPath())
        );

        $payload = [
            'images' => [$base64Image],
            'health' => 'all',
        ];

        if ($latitude !== null) {
            $payload['latitude'] = $latitude;
        }

        if ($longitude !== null) {
            $payload['longitude'] = $longitude;
        }

        $response = Http::acceptJson()
            ->withHeader('Api-Key', $this->apiKey)
            ->timeout(30)
            ->post($this->baseUrl.self::HEALTH_ASSESSMENT_PATH, $payload);

        if ($response->failed()) {
            $message = $this->errorMessage($response->json());

            throw new RuntimeException($message, $response->status());
        }

        return $response->json();
    }

    private function errorMessage(mixed $response): string
    {
        if (! is_array($response)) {
            return 'Plant.id API request failed.';
        }

        $message = data_get($response, 'message') ?? data_get($response, 'error.message');

        return is_string($message) && $message !== ''
            ? $message
            : 'Plant.id API request failed.';
    }
}
