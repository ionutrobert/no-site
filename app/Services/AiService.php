<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class AiService
{
    protected ?string $apiKey;

    public function __construct()
    {
        $this->apiKey = config('services.groq.key');
    }

    public function checkWebsite(string $name, string $city): array
    {
        if (empty($this->apiKey)) {
            return ['has_website' => 'unknown'];
        }

        $prompt = "At current date February 15, 2026, search for website of firm {$name} in {$city}, Romania. Return only a JSON object with: has_website (yes/no), url (if found), estimated_age_years (if found).";

        $response = Http::withToken($this->apiKey)
            ->post('https://api.groq.com/openai/v1/chat/completions', [
                'model' => 'llama3-70b-8192',
                'messages' => [
                    ['role' => 'user', 'content' => $prompt],
                ],
                'response_format' => ['type' => 'json_object'],
            ]);

        if ($response->failed()) {
            return ['has_website' => 'unknown'];
        }

        $content = json_decode($response->json()['choices'][0]['message']['content'], true);
        return $content ?? ['has_website' => 'unknown'];
    }
}
