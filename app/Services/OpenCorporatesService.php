<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class OpenCorporatesService
{
    protected string $apiKey;

    public function __construct()
    {
        $this->apiKey = config('services.opencorporates.key');
    }

    public function search(string $term, int $limit = 20): array
    {
        $response = Http::get('https://api.opencorporates.com/companies/search', [
            'q' => $term,
            'jurisdiction_code' => 'ro',
            'per_page' => $limit,
            'api_token' => $this->apiKey,
        ]);

        if ($response->failed()) {
            return [];
        }

        return $response->json()['results']['companies'] ?? [];
    }
}
