<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Symfony\Component\DomCrawler\Crawler;
use Illuminate\Support\Facades\Log;

class MfinanteService
{
    public function getDetails(string $cui): array
    {
        $cui = preg_replace('/[^0-9]/', '', $cui);
        if (empty($cui)) return [];

        try {
            // Step 1: Session Initialization (Get initial cookies)
            $session = Http::withoutVerifying()->get('https://mfinante.gov.ro/apps/agenticod.html?pagina=domenii');
            $cookies = $session->cookies();

            // Step 2: The actual POST request
            $response = Http::withoutVerifying()
                ->withCookies($cookies->toArray(), 'mfinante.gov.ro')
                ->asForm()
                ->withHeaders([
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
                    'Accept-Language' => 'ro-RO,ro;q=0.9,en-US;q=0.8,en;q=0.7',
                    'Cache-Control' => 'no-cache',
                    'Origin' => 'https://mfinante.gov.ro',
                    'Referer' => 'https://mfinante.gov.ro/apps/agenticod.html?pagina=domenii',
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                ])->post('https://mfinante.gov.ro/apps/infocodfiscal.html', [
                    'pagina' => 'domenii',
                    'cod' => $cui,
                    'B1' => 'VIZUALIZARE',
                ]);

            if ($response->failed()) {
                Log::error("Mfinante POST failed for $cui: " . $response->status());
                return [];
            }

            $crawler = new Crawler($response->body());
            $details = [];

            // Romanian government sites often use nested tables. Let's find any cell with useful info.
            $crawler->filter('td')->each(function (Crawler $cell) use (&$details) {
                $text = trim($cell->text());
                $lowerText = mb_strtolower($text);

                // Look for the header/label in one cell and the value in the next
                if (str_contains($lowerText, 'telefon')) {
                    $nextValue = trim($cell->nextAll()->filter('td')->first()->text(''));
                    if (!empty($nextValue) && $nextValue !== '-') {
                        $details['phone'] = $nextValue;
                    }
                }

                if (str_contains($lowerText, 'denumire platitor')) {
                    $details['name'] = trim($cell->nextAll()->filter('td')->first()->text(''));
                }

                if (str_contains($lowerText, 'adresa')) {
                    $details['address'] = trim($cell->nextAll()->filter('td')->first()->text(''));
                }

                if (str_contains($lowerText, 'numar de inmatriculare')) {
                    $details['reg_com'] = trim($cell->nextAll()->filter('td')->first()->text(''));
                }
            });

            // Second pass: Specific table structure check
            $crawler->filter('table tr')->each(function (Crawler $row) use (&$details) {
                $cells = $row->filter('td');
                if ($cells->count() >= 2) {
                    $label = mb_strtolower(trim($cells->eq(0)->text()));
                    $value = trim($cells->eq(1)->text());

                    if (str_contains($label, 'telefon') && empty($details['phone'])) {
                        $details['phone'] = $value !== '-' ? $value : null;
                    }
                }
            });

            return array_filter($details);
        } catch (\Exception $e) {
            Log::error("Mfinante Exception for $cui: " . $e->getMessage());
            return [];
        }
    }
}
